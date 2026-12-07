<?php

namespace App\Services\Mcp;

use App\Models\ChartOfAccount;
use App\Models\LedgerEntry;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\Stock;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Purchase Order list, draft creation, and Goods Receipt (GRN) MCP tools.
 */
class McpPurchaseOrderTools
{
    public function __construct(protected McpSupport $support)
    {
    }

    /**
     * List Purchase Orders with vendor, warehouse, status, and line-item receiving progress.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleGetPurchaseOrders(array $args, User $user): array
    {
        $validated = $this->support->validateArgs($args, [
            'status' => 'nullable|in:all,pending,partial,completed,cancelled',
            'party_id' => 'nullable|integer|exists:parties,id',
            'vendor_name' => 'nullable|string|max:120',
            'po_number' => 'nullable|string|max:60',
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date',
            'limit' => 'nullable|integer|min:1|max:50',
        ]);

        $limit = (int) ($validated['limit'] ?? 20);
        $query = PurchaseOrder::with(['party', 'warehouse', 'items.product']);

        if ($user->warehouse_id) {
            $query->where('warehouse_id', $user->warehouse_id);
        } elseif (!empty($validated['warehouse_id'])) {
            $query->where('warehouse_id', $validated['warehouse_id']);
        }

        if (!empty($validated['status']) && $validated['status'] !== 'all') {
            $query->where('status', $validated['status']);
        }
        if (!empty($validated['party_id'])) {
            $query->where('party_id', $validated['party_id']);
        } elseif (!empty($validated['vendor_name'])) {
            $vn = trim((string) $validated['vendor_name']);
            $query->whereHas('party', fn ($q) => $q->where('name', 'like', "%{$vn}%"));
        }
        if (!empty($validated['po_number'])) {
            $poNum = trim((string) $validated['po_number']);
            $query->where('po_number', 'like', "%{$poNum}%");
        }
        if (!empty($validated['date_from'])) {
            $query->whereDate('order_date', '>=', $validated['date_from']);
        }
        if (!empty($validated['date_to'])) {
            $query->whereDate('order_date', '<=', $validated['date_to']);
        }

        $orders = $query->orderByDesc('order_date')->orderByDesc('id')->limit($limit)->get()->map(function (PurchaseOrder $po) {
            return [
                'id' => $po->id,
                'po_number' => $po->po_number,
                'vendor_id' => $po->party_id,
                'vendor_name' => $po->party?->name,
                'warehouse_id' => $po->warehouse_id,
                'warehouse_name' => $po->warehouse?->name,
                'order_date' => $po->order_date?->toDateString(),
                'expected_delivery_date' => $po->expected_delivery_date?->toDateString(),
                'status' => $po->status,
                'currency' => $po->currency,
                'exchange_rate' => (float) $po->exchange_rate,
                'total_amount' => (float) $po->total_amount,
                'total_ordered_qty' => $po->getTotalOrderedQty(),
                'total_received_qty' => $po->getTotalReceivedQty(),
                'pending_qty' => $po->getPendingQty(),
                'note' => $po->note,
                'items' => $po->items->map(fn ($item) => [
                    'po_item_id' => $item->id,
                    'product_id' => $item->product_id,
                    'product_name' => $item->product?->name,
                    'sku' => $item->product?->sku,
                    'ordered_qty' => (float) $item->ordered_qty,
                    'received_qty' => (float) $item->received_qty,
                    'remaining_qty' => $item->getRemainingQty(),
                    'unit_price' => (float) $item->unit_price,
                    'total_price' => (float) $item->total_price,
                ])->values(),
            ];
        })->values();

        return [
            'currency' => $this->support->currency(),
            'warehouse_scope_id' => $user->warehouse_id,
            'count' => $orders->count(),
            'purchase_orders' => $orders,
        ];
    }

    /**
     * Create a pending Purchase Order with strict validation, preview, and audit trail.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleCreatePurchaseOrderDraft(array $args, User $user): array
    {
        $this->support->validateArgs($args, [
            'party_id' => 'nullable|integer|exists:parties,id',
            'vendor_name' => 'nullable|string|max:255',
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'order_date' => 'nullable|date|after_or_equal:2020-01-01|before_or_equal:today',
            'expected_delivery_date' => 'nullable|date',
            'currency' => 'nullable|in:PKR,RMB',
            'exchange_rate' => 'nullable|numeric|min:0.01',
            'note' => 'nullable|string|max:500',
            'confirm' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.sku' => 'nullable|string|max:255',
            'items.*.barcode' => 'nullable|string|max:255',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.price' => 'nullable|numeric|min:0',
        ]);

        $vendor = $this->support->resolveParty($args, ['vendor', 'both'], 'vendor_name');
        $warehouseId = $this->support->resolveWarehouseId(isset($args['warehouse_id']) ? (int) $args['warehouse_id'] : null, $user);
        $warehouseName = Warehouse::find($warehouseId)?->name ?? "#{$warehouseId}";
        $orderDate = !empty($args['order_date']) ? Carbon::parse($args['order_date'])->toDateString() : now()->toDateString();
        $expectedDate = !empty($args['expected_delivery_date']) ? Carbon::parse($args['expected_delivery_date'])->toDateString() : null;
        $currency = ($args['currency'] ?? 'PKR') === 'RMB' ? 'RMB' : 'PKR';
        $exchangeRate = max(0.01, (float) ($args['exchange_rate'] ?? 1));
        $confirm = (bool) ($args['confirm'] ?? false);

        $resolvedItems = [];
        $totalAmount = 0.0;
        foreach ($args['items'] as $raw) {
            $product = $this->support->resolveProductItem($raw);
            $qty = (float) $raw['qty'];
            $defaultCost = (float) ($product->stocks()->where('warehouse_id', $warehouseId)->value('avg_cost')
                ?? $product->stocks()->avg('avg_cost')
                ?? $product->wholesale_price
                ?? $product->sale_price);
            $price = (isset($raw['price']) && is_numeric($raw['price']) && (float) $raw['price'] >= 0)
                ? (float) $raw['price']
                : $defaultCost;
            $lineTotal = round($qty * $price, 2);
            $totalAmount += $lineTotal;

            $resolvedItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'qty' => $qty,
                'unit_price' => $price,
                'total_price' => $lineTotal,
            ];
        }
        $totalAmount = round($totalAmount, 2);

        if (!$confirm) {
            return $this->support->previewResponse(
                'create_purchase_order_draft',
                "Create pending PO for vendor '{$vendor->name}' in '{$warehouseName}' ({$currency} {$totalAmount}, " . count($resolvedItems) . ' item(s))',
                [
                    'vendor' => ['id' => $vendor->id, 'name' => $vendor->name],
                    'warehouse_id' => $warehouseId,
                    'warehouse_name' => $warehouseName,
                    'order_date' => $orderDate,
                    'expected_delivery_date' => $expectedDate,
                    'currency' => $currency,
                    'exchange_rate' => $exchangeRate,
                    'items' => $resolvedItems,
                    'total_amount' => $totalAmount,
                    'stock_and_ledger_note' => 'PO starts as pending; stock and Accounts Payable are updated only when goods are received.',
                ]
            );
        }

        $po = DB::transaction(function () use ($vendor, $warehouseId, $orderDate, $expectedDate, $currency, $exchangeRate, $totalAmount, $args, $resolvedItems, $user) {
            $nextId = (PurchaseOrder::max('id') ?? 0) + 1;
            $poNumber = 'PO-' . date('Y') . '-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT) . '-AI';
            while (PurchaseOrder::where('po_number', $poNumber)->exists()) {
                $nextId++;
                $poNumber = 'PO-' . date('Y') . '-' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT) . '-AI';
            }

            $order = PurchaseOrder::create([
                'po_number' => $poNumber,
                'party_id' => $vendor->id,
                'warehouse_id' => $warehouseId,
                'order_date' => $orderDate,
                'expected_delivery_date' => $expectedDate,
                'status' => 'pending',
                'currency' => $currency,
                'exchange_rate' => $exchangeRate,
                'total_amount' => $totalAmount,
                'note' => trim((string) ($args['note'] ?? '') . ' [Created via MCP]'),
                'created_by' => $user->id,
            ]);

            foreach ($resolvedItems as $item) {
                PurchaseOrderItem::create([
                    'purchase_order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'ordered_qty' => $item['qty'],
                    'received_qty' => 0,
                    'unit_price' => $item['unit_price'],
                    'total_price' => $item['total_price'],
                ]);
            }

            return $order;
        });

        $this->support->recordDomainActivity($user, 'Created Purchase Order (MCP)', 'Purchase Orders', $po->id, null, $po->toArray());

        $whatDone = [
            "Created Purchase Order #{$po->id} ({$po->po_number}) with status 'pending'",
            "Vendor: '{$vendor->name}' (#{$vendor->id}) | Warehouse: '{$warehouseName}' (#{$warehouseId})",
            'Added ' . count($resolvedItems) . " line item(s) totaling {$currency} {$totalAmount} (Order Date: {$orderDate})",
            'No stock or accounting ledger entries were changed yet (pending goods receipt).',
            'Recorded audit log entry in Purchase Orders module.',
        ];

        return $this->support->committedResponse(
            "Purchase Order {$po->po_number} created for vendor {$vendor->name}.",
            $whatDone,
            [
                'purchase_order_id' => $po->id,
                'po_number' => $po->po_number,
                'status_label' => $po->status,
                'total_amount' => (float) $po->total_amount,
                'items' => $resolvedItems,
                'view_url' => route('purchase-orders.show', $po),
            ]
        );
    }

    /**
     * Receive partial or full goods (GRN) against a pending/partial Purchase Order,
     * updating Stock weighted avg_cost, PO status, and double-entry Inventory/AP ledger.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleReceivePurchaseOrderGoods(array $args, User $user): array
    {
        $this->support->validateArgs($args, [
            'purchase_order_id' => 'nullable|integer|exists:purchase_orders,id',
            'po_number' => 'nullable|string|max:60',
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'receiving_date' => 'nullable|date|after_or_equal:2020-01-01|before_or_equal:today',
            'receive_all' => 'nullable|boolean',
            'note' => 'nullable|string|max:500',
            'confirm' => 'nullable|boolean',
            'items' => 'nullable|array|min:1',
            'items.*.po_item_id' => 'nullable|integer|exists:purchase_order_items,id',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.sku' => 'nullable|string|max:255',
            'items.*.receive_qty' => 'required_with:items|numeric|min:0.01',
        ]);

        $po = $this->resolvePurchaseOrder($args);

        if ($po->status === 'completed') {
            throw new \InvalidArgumentException("Purchase Order {$po->po_number} is already completed (100% received).");
        }
        if ($po->status === 'cancelled') {
            throw new \InvalidArgumentException("Cannot receive goods for cancelled Purchase Order {$po->po_number}.");
        }

        $targetWh = isset($args['warehouse_id']) ? (int) $args['warehouse_id'] : (int) $po->warehouse_id;
        $warehouseId = $this->support->resolveWarehouseId($targetWh, $user);
        $warehouseName = Warehouse::find($warehouseId)?->name ?? "#{$warehouseId}";
        $receivingDate = !empty($args['receiving_date'])
            ? Carbon::parse($args['receiving_date'])->toDateString()
            : now()->toDateString();
        $receiveAll = (bool) ($args['receive_all'] ?? false);
        $confirm = (bool) ($args['confirm'] ?? false);

        $plan = $this->buildReceivingPlan($po, $args['items'] ?? [], $receiveAll, $warehouseId);
        if (empty($plan['lines'])) {
            throw new \InvalidArgumentException('No remaining items to receive on this Purchase Order.');
        }

        $projectedRemaining = max(0, $po->getPendingQty() - $plan['total_qty']);
        $projectedStatus = $projectedRemaining <= 0.001 ? 'completed' : 'partial';

        if (!$confirm) {
            return $this->support->previewResponse(
                'receive_purchase_order_goods',
                "Receive GRN against PO {$po->po_number} into '{$warehouseName}' ({$plan['total_qty']} units, {$po->currency} {$plan['total_amount']})",
                [
                    'purchase_order_id' => $po->id,
                    'po_number' => $po->po_number,
                    'vendor' => ['id' => $po->party_id, 'name' => $po->party?->name],
                    'warehouse' => ['id' => $warehouseId, 'name' => $warehouseName],
                    'receiving_date' => $receivingDate,
                    'po_status_before' => $po->status,
                    'projected_po_status_after' => $projectedStatus,
                    'lines' => $plan['lines'],
                    'total_received_amount' => $plan['total_amount'],
                    'ledger_effect' => "Debit Inventory +{$plan['total_amount']} | Credit Accounts Payable ({$po->party?->name}) +{$plan['total_amount']}",
                ]
            );
        }

        $result = DB::transaction(function () use ($po, $plan, $warehouseId, $receivingDate, $args) {
            $lockedPo = PurchaseOrder::with('party')->lockForUpdate()->findOrFail($po->id);
            if ($lockedPo->status === 'completed' || $lockedPo->status === 'cancelled') {
                throw new \InvalidArgumentException("Purchase Order {$lockedPo->po_number} status ({$lockedPo->status}) cannot accept goods.");
            }

            $verifiedLines = [];
            $totalReceivedAmount = 0.0;

            foreach ($plan['lines'] as $line) {
                $poItem = PurchaseOrderItem::where('id', $line['po_item_id'])
                    ->where('purchase_order_id', $lockedPo->id)
                    ->with('product')
                    ->lockForUpdate()
                    ->firstOrFail();

                $remaining = $poItem->getRemainingQty();
                $qty = (float) $line['receive_qty'];
                if ($qty > $remaining + 0.001) {
                    throw new \InvalidArgumentException(
                        "Receiving qty ({$qty}) exceeds remaining qty ({$remaining}) for {$poItem->product?->name}."
                    );
                }

                $lineTotal = round($qty * (float) $poItem->unit_price, 2);
                $totalReceivedAmount += $lineTotal;

                $verifiedLines[] = [
                    'po_item' => $poItem,
                    'qty' => $qty,
                    'unit_price' => (float) $poItem->unit_price,
                    'line_total' => $lineTotal,
                ];
            }

            $totalReceivedAmount = round($totalReceivedAmount, 2);
            $note = 'Received against ' . $lockedPo->po_number . (!empty($args['note']) ? ' — ' . trim((string) $args['note']) : '') . ' [GRN via MCP]';

            $purchase = Purchase::create([
                'party_id' => $lockedPo->party_id,
                'warehouse_id' => $warehouseId,
                'purchase_order_id' => $lockedPo->id,
                'date' => $receivingDate,
                'currency' => $lockedPo->currency,
                'exchange_rate' => $lockedPo->exchange_rate,
                'total_amount' => $totalReceivedAmount,
                'discount_amount' => 0,
                'paid_amount' => 0,
                'note' => $note,
            ]);

            $stockChanges = [];
            foreach ($verifiedLines as $vl) {
                /** @var PurchaseOrderItem $poItem */
                $poItem = $vl['po_item'];
                $pricePkr = ($lockedPo->currency === 'RMB')
                    ? round($vl['unit_price'] * (float) $lockedPo->exchange_rate, 2)
                    : $vl['unit_price'];

                PurchaseItem::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $poItem->product_id,
                    'qty' => $vl['qty'],
                    'price_rmb' => ($lockedPo->currency === 'RMB') ? $vl['unit_price'] : 0,
                    'price_pkr' => $pricePkr,
                    'total' => $vl['line_total'],
                    'cargo_amount' => 0,
                ]);

                $stock = Stock::where('product_id', $poItem->product_id)
                    ->where('warehouse_id', $warehouseId)
                    ->lockForUpdate()
                    ->first();

                $beforeQty = (float) ($stock?->qty ?? 0);
                $beforeAvg = (float) ($stock?->avg_cost ?? 0);
                $newQty = $beforeQty + $vl['qty'];
                $newAvgCost = $newQty > 0
                    ? (($beforeQty * $beforeAvg) + ($vl['qty'] * $vl['unit_price'])) / $newQty
                    : $vl['unit_price'];
                $newAvgCost = round($newAvgCost, 2);

                if ($stock) {
                    $stock->update(['qty' => $newQty, 'avg_cost' => $newAvgCost]);
                } else {
                    Stock::create([
                        'product_id' => $poItem->product_id,
                        'warehouse_id' => $warehouseId,
                        'qty' => $newQty,
                        'avg_cost' => $newAvgCost,
                    ]);
                }

                $poItem->increment('received_qty', $vl['qty']);

                $stockChanges[] = [
                    'product_id' => $poItem->product_id,
                    'product_name' => $poItem->product?->name,
                    'received_qty' => $vl['qty'],
                    'stock_before' => $beforeQty,
                    'stock_after' => $newQty,
                    'avg_cost_before' => $beforeAvg,
                    'avg_cost_after' => $newAvgCost,
                ];
            }

            $inventoryAcc = ChartOfAccount::firstOrCreate(
                ['name' => 'Inventory'],
                ['type' => 'Asset', 'opening_balance' => 0, 'balance_type' => 'debit', 'status' => true]
            );
            $payableAcc = ChartOfAccount::firstOrCreate(
                ['name' => 'Accounts Payable'],
                ['type' => 'Liability', 'opening_balance' => 0, 'balance_type' => 'credit', 'status' => true]
            );

            LedgerEntry::create([
                'account_id' => $inventoryAcc->id,
                'party_id' => null,
                'warehouse_id' => $warehouseId,
                'debit' => $totalReceivedAmount,
                'credit' => 0,
                'date' => $receivingDate,
                'reference_type' => 'purchase',
                'reference_id' => $purchase->id,
                'note' => 'Goods Receipt from PO ' . $lockedPo->po_number,
            ]);

            LedgerEntry::create([
                'account_id' => $payableAcc->id,
                'party_id' => $lockedPo->party_id,
                'warehouse_id' => $warehouseId,
                'debit' => 0,
                'credit' => $totalReceivedAmount,
                'date' => $receivingDate,
                'reference_type' => 'purchase',
                'reference_id' => $purchase->id,
                'note' => 'Goods Received against PO ' . $lockedPo->po_number,
            ]);

            $statusBefore = $lockedPo->status;
            $lockedPo->refresh();
            $lockedPo->updateReceivingStatus();
            $lockedPo->refresh();

            return [
                'purchase' => $purchase,
                'po' => $lockedPo,
                'status_before' => $statusBefore,
                'total_amount' => $totalReceivedAmount,
                'stock_changes' => $stockChanges,
            ];
        });

        /** @var Purchase $purchase */
        $purchase = $result['purchase'];
        /** @var PurchaseOrder $updatedPo */
        $updatedPo = $result['po'];

        $this->support->recordDomainActivity($user, 'Received Goods (GRN / MCP)', 'Purchase Orders', $updatedPo->id, ['status' => $result['status_before']], [
            'purchase_id' => $purchase->id,
            'received_amount' => $result['total_amount'],
            'new_status' => $updatedPo->status,
            'stock_changes' => $result['stock_changes'],
        ]);

        $whatDone = [
            "Created GRN Purchase Bill #{$purchase->id} against PO {$updatedPo->po_number} (Amount: {$updatedPo->currency} {$result['total_amount']})",
            "Updated PO {$updatedPo->po_number} status: '{$result['status_before']}' -> '{$updatedPo->status}'",
        ];
        foreach ($result['stock_changes'] as $sc) {
            $whatDone[] = "Stock updated for '{$sc['product_name']}' in '{$warehouseName}': {$sc['stock_before']} -> {$sc['stock_after']} (+{$sc['received_qty']}), Avg Cost: {$sc['avg_cost_before']} -> {$sc['avg_cost_after']}";
        }
        $whatDone[] = "Posted double-entry ledger: Debit Inventory +{$result['total_amount']} | Credit Accounts Payable ({$updatedPo->party?->name}) +{$result['total_amount']}";
        $whatDone[] = 'Recorded audit log entry in Purchase Orders module.';

        return $this->support->committedResponse(
            "Goods received against PO {$updatedPo->po_number} (GRN Purchase #{$purchase->id}).",
            $whatDone,
            [
                'purchase_id' => $purchase->id,
                'purchase_order_id' => $updatedPo->id,
                'po_number' => $updatedPo->po_number,
                'po_status_before' => $result['status_before'],
                'po_status_after' => $updatedPo->status,
                'total_received_amount' => $result['total_amount'],
                'stock_changes' => $result['stock_changes'],
                'view_url' => route('purchase-orders.show', $updatedPo),
            ]
        );
    }

    protected function resolvePurchaseOrder(array $args): PurchaseOrder
    {
        if (!empty($args['purchase_order_id'])) {
            return PurchaseOrder::with(['party', 'warehouse', 'items.product'])->findOrFail((int) $args['purchase_order_id']);
        }
        $poNum = trim((string) ($args['po_number'] ?? ''));
        if ($poNum === '') {
            throw new \InvalidArgumentException('Either purchase_order_id or po_number is required.');
        }
        $po = PurchaseOrder::with(['party', 'warehouse', 'items.product'])
            ->where('po_number', $poNum)
            ->first();
        if (!$po) {
            throw new \InvalidArgumentException("Purchase Order '{$poNum}' not found.");
        }
        return $po;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array{lines: array<int, array<string, mixed>>, total_qty: float, total_amount: float}
     */
    protected function buildReceivingPlan(PurchaseOrder $po, array $rawItems, bool $receiveAll, int $warehouseId): array
    {
        $lines = [];
        $totalQty = 0.0;
        $totalAmount = 0.0;

        if ($receiveAll && empty($rawItems)) {
            foreach ($po->items as $poItem) {
                $rem = $poItem->getRemainingQty();
                if ($rem <= 0) {
                    continue;
                }
                $lines[] = $this->formatReceivingLine($poItem, $rem, $warehouseId);
                $totalQty += $rem;
                $totalAmount += round($rem * (float) $poItem->unit_price, 2);
            }
            return [
                'lines' => $lines,
                'total_qty' => round($totalQty, 2),
                'total_amount' => round($totalAmount, 2),
            ];
        }

        if (empty($rawItems)) {
            throw new \InvalidArgumentException('Either pass items array or set receive_all=true.');
        }

        foreach ($rawItems as $raw) {
            $poItem = null;
            if (!empty($raw['po_item_id'])) {
                $poItem = $po->items->firstWhere('id', (int) $raw['po_item_id']);
            } elseif (!empty($raw['product_id'])) {
                $poItem = $po->items->firstWhere('product_id', (int) $raw['product_id']);
            } elseif (!empty($raw['sku'])) {
                $sku = trim((string) $raw['sku']);
                $poItem = $po->items->first(fn ($i) => $i->product && strcasecmp($i->product->sku, $sku) === 0);
            }

            if (!$poItem) {
                throw new \InvalidArgumentException("Requested item does not belong to Purchase Order {$po->po_number}.");
            }

            $qty = (float) ($raw['receive_qty'] ?? 0);
            $rem = $poItem->getRemainingQty();
            if ($qty <= 0) {
                throw new \InvalidArgumentException("receive_qty must be > 0 for {$poItem->product?->name}.");
            }
            if ($qty > $rem + 0.001) {
                throw new \InvalidArgumentException(
                    "Receiving qty ({$qty}) exceeds remaining ordered qty ({$rem}) for {$poItem->product?->name}."
                );
            }

            $lines[] = $this->formatReceivingLine($poItem, $qty, $warehouseId);
            $totalQty += $qty;
            $totalAmount += round($qty * (float) $poItem->unit_price, 2);
        }

        return [
            'lines' => $lines,
            'total_qty' => round($totalQty, 2),
            'total_amount' => round($totalAmount, 2),
        ];
    }

    protected function formatReceivingLine(PurchaseOrderItem $poItem, float $qty, int $warehouseId): array
    {
        $beforeStock = (float) (Stock::where('product_id', $poItem->product_id)
            ->where('warehouse_id', $warehouseId)
            ->value('qty') ?? 0);

        return [
            'po_item_id' => $poItem->id,
            'product_id' => $poItem->product_id,
            'product_name' => $poItem->product?->name,
            'sku' => $poItem->product?->sku,
            'ordered_qty' => (float) $poItem->ordered_qty,
            'already_received_qty' => (float) $poItem->received_qty,
            'receive_qty' => $qty,
            'unit_price' => (float) $poItem->unit_price,
            'line_total' => round($qty * (float) $poItem->unit_price, 2),
            'warehouse_stock_before' => $beforeStock,
            'warehouse_stock_after' => $beforeStock + $qty,
        ];
    }
}

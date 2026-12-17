<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ChartOfAccount;
use App\Models\LedgerEntry;
use App\Models\OpeningStock;
use App\Models\Party;
use App\Models\PaymentSplit;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\Traits\TracksActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class PosController extends Controller implements HasMiddleware
{
    use TracksActivity;

    public static function middleware(): array
    {
        return [
            new Middleware('permission:view sales', only: ['index']),
            new Middleware('permission:create sales', only: ['store', 'quickAddCustomer']),
            new Middleware('permission:manage products|create pos sale|create sales', only: ['quickAddProduct']),
        ];
    }

    public function index()
    {
        $settings = Setting::first();
        $salePartyTypes = $settings?->allow_cross_party_transactions
            ? ['customer', 'both', 'vendor']
            : ['customer', 'both'];
        $ledgerImpacts = LedgerEntry::whereNotNull('party_id')
            ->selectRaw('party_id, COALESCE(SUM(debit), 0) - COALESCE(SUM(credit), 0) as net_impact')
            ->groupBy('party_id')
            ->pluck('net_impact', 'party_id');

        $oldestUnpaidSales = Sale::whereNotNull('party_id')
            ->whereRaw('(total_amount - paid_amount) > 0.01')
            ->selectRaw('party_id, MIN(date) as oldest_date')
            ->groupBy('party_id')
            ->pluck('oldest_date', 'party_id');

        $customers = Party::whereIn('type', $salePartyTypes)
            ->where('status', true)
            ->orderBy('name')
            ->get()
            ->reject(fn ($party) => $settings?->walk_in_customer_id
                && $party->isWalkInCustomerLabel()
                && (int) $party->id !== (int) $settings->walk_in_customer_id)
            ->values()
            ->map(function ($customer) use ($ledgerImpacts, $oldestUnpaidSales) {
                $opening = (float) ($customer->opening_balance ?? 0);
                $netOpening = ($customer->balance_type === 'debit') ? $opening : -$opening;
                $creditDays = (int) ($customer->credit_days ?? 0);
                $hasOverdue = false;
                if ($creditDays > 0 && isset($oldestUnpaidSales[$customer->id])) {
                    $hasOverdue = $oldestUnpaidSales[$customer->id] < now()->subDays($creditDays)->format('Y-m-d');
                }

                $customer->current_balance = round($netOpening + (float) ($ledgerImpacts[$customer->id] ?? 0), 2);
                $customer->credit_limit = (float) ($customer->credit_limit ?? 0);
                $customer->credit_days = $creditDays;
                $customer->has_overdue = $hasOverdue;
                $customer->price_tier = $customer->price_tier ?? 'wholesale';
                $customer->salesman_id = $customer->salesman_id;
                return $customer;
            });

        $userWarehouseId = auth()->user()?->warehouse_id;
        if ($userWarehouseId) {
            $warehouses = Warehouse::where('id', $userWarehouseId)->get();
        } else {
            $warehouses = Warehouse::where('status', true)->get();
        }
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $units = Unit::orderBy('name')->get();

        $products = Product::with(['stocks', 'category', 'unit', 'brand'])
            ->where('status', 1)
            ->get()
            ->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku ?? '',
                    'barcode' => $product->barcode ?? '',
                    'category_id' => $product->category_id,
                    'category_name' => $product->category->name ?? '',
                    'brand_id' => $product->brand_id,
                    'brand_name' => $product->brand->name ?? '',
                    'unit_name' => $product->unit->name ?? 'pc',
                    'sale_price' => (float)$product->sale_price,
                    'wholesale_price' => (float)($product->wholesale_price ?? $product->sale_price),
                    'retail_price' => (float)($product->retail_price ?? $product->sale_price),
                    'dealer_price' => (float)($product->dealer_price ?? $product->sale_price),
                    'current_stock' => (float)$product->getCurrentStock(),
                    'warehouse_stocks' => $product->stocks->pluck('qty', 'warehouse_id')->map(fn ($q) => (float)$q),
                    'warehouse_costs' => $product->stocks->pluck('avg_cost', 'warehouse_id')->map(fn ($c) => (float)$c),
                ];
            });

        $paymentAccounts = ChartOfAccount::where('type', 'Asset')
            ->whereNotIn('name', ['Inventory', 'Accounts Receivable'])
            ->where('status', true)
            ->get();

        $salesmen = \App\Models\Salesman::where('status', true)->orderBy('name')->get();

        return view('pos.index', compact('customers', 'warehouses', 'categories', 'brands', 'units', 'products', 'paymentAccounts', 'settings', 'salesmen'));
    }

    public function store(Request $request)
    {
        $settings = Setting::first();
        $salePartyTypes = $settings?->allow_cross_party_transactions
            ? ['customer', 'both', 'vendor']
            : ['customer', 'both'];
        if (auth()->user()?->warehouse_id) {
            $request->merge(['warehouse_id' => auth()->user()->warehouse_id]);
        }

        $request->validate([
            'party_id' => ['required', Rule::exists('parties', 'id')->where(fn ($query) => $query->whereIn('type', $salePartyTypes))],
            'warehouse_id' => 'required|exists:warehouses,id',
            'salesman_id' => 'nullable|exists:salesmen,id',
            'date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.price' => 'required|numeric|min:0',
            'payments' => 'nullable|array',
            'payments.*.account_id' => 'nullable|exists:chart_of_accounts,id',
            'payments.*.amount' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'delivery_charges' => 'nullable|numeric|min:0',
            'note' => 'nullable|string',
        ]);

        $subtotal = collect($request->items)->sum(fn ($item) => round($item['qty'] * $item['price'], 2));
        $discount = (float) ($request->discount_amount ?? 0);
        $deliveryCharges = (float) ($request->delivery_charges ?? 0);
        if ($discount > $subtotal) {
            return response()->json(['success' => false, 'message' => 'Discount cannot exceed the sale subtotal.'], 422);
        }

        if ($settings?->walk_in_customer_id) {
            $selectedParty = Party::findOrFail($request->party_id);
            if ($selectedParty->isWalkInCustomerLabel()
                && (int) $selectedParty->id !== (int) $settings->walk_in_customer_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Use the configured Walk-In Customer record for sales.',
                ], 422);
            }
        }

        // Duplicate Product + Rate check
        $combinations = [];
        foreach ($request->items as $item) {
            $key = $item['product_id'] . '-' . $item['price'];
            if (in_array($key, $combinations)) {
                return response()->json([
                    'success' => false,
                    'message' => 'The same product cannot be added twice with the same price/rate.',
                ], 422);
            }
            $combinations[] = $key;
        }

        // Validate payment row accounts
        foreach ($request->payments ?? [] as $payment) {
            if ((float)($payment['amount'] ?? 0) > 0 && empty($payment['account_id'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please select an account for every payment amount entered.',
                ], 422);
            }
        }

        // Walk-In Customer full payment verification
        if ($settings && $settings->walk_in_customer_id && $request->party_id == $settings->walk_in_customer_id) {
            $total = max(0, $subtotal - $discount) + $deliveryCharges;
            $totalPaid = collect($request->payments ?? [])->sum(fn ($payment) => (float)($payment['amount'] ?? 0));

            if ($totalPaid + 0.01 < $total) {
                return response()->json([
                    'success' => false,
                    'message' => 'Walk-In Customer sales must be paid in full — no credit allowed.',
                ], 422);
            }
        }

        try {
            $sale = DB::transaction(function () use ($request, $settings) {
                $payments = collect($request->payments ?? [])
                    ->filter(fn ($payment) => (float)($payment['amount'] ?? 0) > 0)
                    ->values()
                    ->all();

                $subtotal = 0;
                foreach ($request->items as $item) {
                    $subtotal += round($item['qty'] * $item['price'], 2);
                }

                $discount = (float)($request->discount_amount ?? 0);
                $deliveryCharges = (float)($request->delivery_charges ?? 0);
                $total = max(0, $subtotal - $discount) + $deliveryCharges;

                $party = Party::findOrFail($request->party_id);
                $currentBalance = $party->getCurrentBalance();
                $totalPaid = collect($payments)->sum('amount');

                // If customer has advance balance (credit), automatically use it
                $advanceUsed = 0;
                if ($currentBalance < 0) {
                    $advanceAvailable = abs($currentBalance);
                    $advanceUsed = min($advanceAvailable, $total);
                }

                $invoicePaidAmount = min($total, $totalPaid + $advanceUsed);
                $salesmanId = $request->salesman_id ?: ($party->salesman_id ?? null);

                $sale = Sale::create([
                    'party_id' => $request->party_id,
                    'warehouse_id' => $request->warehouse_id,
                    'salesman_id' => $salesmanId,
                    'account_id' => $payments[0]['account_id'] ?? null,
                    'date' => $request->date,
                    'total_amount' => $total,
                    'discount_amount' => $discount,
                    'delivery_charges' => $deliveryCharges,
                    'paid_amount' => $invoicePaidAmount,
                    'note' => $request->note . ($advanceUsed > 0 ? " (Covered by Advance: " . ($settings->currency_symbol ?? 'Rs') . " " . number_format($advanceUsed, 2) . ")" : ""),
                ]);

                // Create Sale Items and reduce stock
                $totalCogs = 0;
                foreach ($request->items as $item) {
                    $itemTotal = round($item['qty'] * $item['price'], 2);

                    SaleItem::create([
                        'sale_id' => $sale->id,
                        'product_id' => $item['product_id'],
                        'qty' => $item['qty'],
                        'price' => $item['price'],
                        'total' => $itemTotal,
                    ]);

                    $stock = Stock::where('product_id', $item['product_id'])
                        ->where('warehouse_id', $request->warehouse_id)
                        ->lockForUpdate()
                        ->first();

                    if ($stock) {
                        $totalCogs += round($item['qty'] * $stock->avg_cost, 2);
                        $stock->qty -= $item['qty'];
                        $stock->save();
                    } else {
                        Stock::create([
                            'product_id' => $item['product_id'],
                            'warehouse_id' => $request->warehouse_id,
                            'qty' => -$item['qty'],
                            'avg_cost' => 0,
                        ]);
                    }
                }

                // Double Entry Accounting
                $accountsReceivable = ChartOfAccount::where('name', 'Accounts Receivable')->first();
                $salesAccount = ChartOfAccount::where('name', 'Sales')->first();
                $cogsAccount = ChartOfAccount::where('name', 'COGS')->first();
                $inventoryAccount = ChartOfAccount::where('name', 'Inventory')->first();

                // 1. Sale Entry: Debit Customer, Credit Sales
                LedgerEntry::create([
                    'account_id' => $accountsReceivable->id,
                    'party_id' => $sale->party_id,
                    'warehouse_id' => $sale->warehouse_id,
                    'debit' => $sale->total_amount,
                    'credit' => 0,
                    'date' => $sale->date,
                    'reference_type' => 'sale',
                    'reference_id' => $sale->id,
                    'note' => $sale->note ?? "POS Sale to {$sale->party->name}",
                ]);

                LedgerEntry::create([
                    'account_id' => $salesAccount->id,
                    'party_id' => null,
                    'warehouse_id' => $sale->warehouse_id,
                    'debit' => 0,
                    'credit' => $sale->total_amount,
                    'date' => $sale->date,
                    'reference_type' => 'sale',
                    'reference_id' => $sale->id,
                    'note' => $sale->note ?? "POS Sale to {$sale->party->name}",
                ]);

                // 2. COGS Entry: Debit COGS, Credit Inventory
                if ($totalCogs > 0) {
                    LedgerEntry::create([
                        'account_id' => $cogsAccount->id,
                        'party_id' => null,
                        'warehouse_id' => $sale->warehouse_id,
                        'debit' => $totalCogs,
                        'credit' => 0,
                        'date' => $sale->date,
                        'reference_type' => 'sale',
                        'reference_id' => $sale->id,
                        'note' => "COGS for POS Sale #{$sale->id}",
                    ]);

                    LedgerEntry::create([
                        'account_id' => $inventoryAccount->id,
                        'party_id' => null,
                        'warehouse_id' => $sale->warehouse_id,
                        'debit' => 0,
                        'credit' => $totalCogs,
                        'date' => $sale->date,
                        'reference_type' => 'sale',
                        'reference_id' => $sale->id,
                        'note' => "COGS for POS Sale #{$sale->id}",
                    ]);
                }

                // 3. Payments
                foreach ($payments as $payment) {
                    $amount = round($payment['amount'], 2);
                    if ($amount <= 0) {
                        continue;
                    }

                    LedgerEntry::create([
                        'account_id' => $payment['account_id'],
                        'party_id' => null,
                        'warehouse_id' => $sale->warehouse_id,
                        'debit' => $amount,
                        'credit' => 0,
                        'date' => $sale->date,
                        'reference_type' => 'sale',
                        'reference_id' => $sale->id,
                        'note' => "Payment received at POS Sale #{$sale->id}",
                    ]);

                    LedgerEntry::create([
                        'account_id' => $accountsReceivable->id,
                        'party_id' => $sale->party_id,
                        'warehouse_id' => $sale->warehouse_id,
                        'debit' => 0,
                        'credit' => $amount,
                        'date' => $sale->date,
                        'reference_type' => 'sale',
                        'reference_id' => $sale->id,
                        'note' => "Payment received at POS Sale #{$sale->id}",
                    ]);

                    PaymentSplit::create([
                        'reference_type' => 'sale',
                        'reference_id' => $sale->id,
                        'account_id' => $payment['account_id'],
                        'amount' => $amount,
                    ]);
                }

                return $sale;
            });

            $this->logActivity('Created POS Sale', 'Sales', $sale->id, null, $sale->toArray());

            // Generate WhatsApp URL if customer has phone
            $whatsappUrl = '';
            if ($sale->party && !empty($sale->party->phone)) {
                $cleanPhone = preg_replace('/[^0-9]/', '', $sale->party->phone);
                if (str_starts_with($cleanPhone, '0')) {
                    $cleanPhone = '92' . substr($cleanPhone, 1);
                }
                $signedUrl = URL::signedRoute('sales.public-pdf', ['sale' => $sale->id]);
                $currSymbol = $settings->currency_symbol ?? 'Rs';
                $invoicePrefix = $settings->invoice_prefix ?? '';
                $saleDue = max(0, $sale->total_amount - $sale->paid_amount);
                $totalDue = (float)$sale->party->getCurrentBalance();
                $prevBalance = $totalDue - $saleDue;

                $template = $settings->whatsapp_sale_template;
                if (!empty($template)) {
                    $msg = strtr($template, [
                        '{customer_name}' => $sale->party->name,
                        '{party_name}' => $sale->party->name,
                        '{invoice_id}' => $invoicePrefix . $sale->id,
                        '{date}' => $sale->date,
                        '{time}' => now()->format('h:i A'),
                        '{status}' => $saleDue > 0 ? 'Balance Due' : 'Paid',
                        '{total}' => "{$currSymbol} " . number_format($sale->total_amount, 2),
                        '{paid_amount}' => "{$currSymbol} " . number_format($sale->paid_amount, 2),
                        '{discount}' => $sale->discount_amount > 0 ? ("Discount: {$currSymbol} " . number_format($sale->discount_amount, 2) . "\n") : '',
                        '{delivery_charges}' => $sale->delivery_charges > 0 ? ("Delivery Charges: {$currSymbol} " . number_format($sale->delivery_charges, 2) . "\n") : '',
                        '{previous_balance}' => "{$currSymbol} " . number_format(abs($prevBalance), 2) . ' ' . ($prevBalance >= 0 ? '(Rec)' : '(Pay)'),
                        '{balance_due}' => "{$currSymbol} " . number_format($saleDue, 2),
                        '{total_due}' => "{$currSymbol} " . number_format($totalDue, 2) . ' ' . ($totalDue >= 0 ? '(Lena Hai)' : '(Advance)'),
                        '{customer_total_due}' => "{$currSymbol} " . number_format($totalDue, 2),
                        '{net_due}' => "{$currSymbol} " . number_format($totalDue, 2),
                        '{invoice_link}' => $signedUrl,
                        '{company_name}' => $settings->company_name ?? 'Invenco Wholesaler',
                    ]);

                    if (!str_contains($template, '{total_due}') && !str_contains($template, '{customer_total_due}') && !str_contains($template, '{net_due}')) {
                        $dueSnippet = "Total Due (Kul Baaqi): {$currSymbol} " . number_format($totalDue, 2);
                        if (str_contains($msg, 'Invoice PDF:')) {
                            $msg = str_replace('Invoice PDF:', "{$dueSnippet}\n\nInvoice PDF:", $msg);
                        } else {
                            $msg .= "\n{$dueSnippet}";
                        }
                    }
                } else {
                    $msg = "Assalam-o-Alaikum {$sale->party->name},\n"
                         . "Aapka Invoice #{$invoicePrefix}{$sale->id} ban chuka hai.\n"
                         . "Date: {$sale->date}\n"
                         . "Total Bill: {$currSymbol} " . number_format($sale->total_amount, 2) . "\n"
                         . "Paid Amount: {$currSymbol} " . number_format($sale->paid_amount, 2) . "\n"
                         . ($sale->discount_amount > 0 ? "Discount: {$currSymbol} " . number_format($sale->discount_amount, 2) . "\n" : "")
                         . ($sale->delivery_charges > 0 ? "Delivery Charges: {$currSymbol} " . number_format($sale->delivery_charges, 2) . "\n" : "")
                         . "Bill Due: {$currSymbol} " . number_format($saleDue, 2) . "\n"
                         . "Total Due (Kul Baaqi): {$currSymbol} " . number_format($totalDue, 2) . "\n\n"
                         . "Invoice PDF: {$signedUrl}\n\n"
                         . "Shukriya,\n" . ($settings->company_name ?? 'Invenco Wholesaler');
                }

                $whatsappUrl = "https://wa.me/{$cleanPhone}?text=" . urlencode($msg);
            }

            return response()->json([
                'success' => true,
                'message' => "Sale #{$sale->id} saved successfully!",
                'sale' => [
                    'id' => $sale->id,
                    'party_id' => $sale->party_id,
                    'party_name' => $sale->party->name,
                    'total_amount' => (float)$sale->total_amount,
                    'paid_amount' => (float)$sale->paid_amount,
                    'discount_amount' => (float)$sale->discount_amount,
                    'delivery_charges' => (float)$sale->delivery_charges,
                    'balance_due' => (float)max(0, $sale->total_amount - $sale->paid_amount),
                    'date' => $sale->date,
                    'items_count' => count($request->items),
                ],
                'thermal_url' => route('sales.thermal', $sale->id),
                'pdf_url' => route('sales.pdf', $sale->id),
                'public_pdf_url' => URL::signedRoute('sales.public-pdf', ['sale' => $sale->id]),
                'whatsapp_url' => $whatsappUrl,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('POS Sale creation failed: ' . $e->getMessage(), ['exception' => $e]);
            return response()->json([
                'success' => false,
                'message' => 'Something went wrong while processing the sale: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function quickAddCustomer(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'opening_balance' => 'nullable|numeric',
            'balance_type' => 'nullable|in:debit,credit',
            'price_tier' => 'nullable|in:wholesale,retail,dealer',
            'salesman_id' => 'nullable|exists:salesmen,id',
        ]);

        $party = Party::create([
            'name' => $validated['name'],
            'type' => 'customer',
            'salesman_id' => $validated['salesman_id'] ?? null,
            'price_tier' => $validated['price_tier'] ?? 'wholesale',
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'opening_balance' => (float)($validated['opening_balance'] ?? 0),
            'balance_type' => $validated['balance_type'] ?? 'debit',
            'status' => true,
        ]);

        $this->logActivity('Created Party from POS', 'Parties', $party->id, null, $party->toArray());

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully!',
            'customer' => [
                'id' => $party->id,
                'name' => $party->name,
                'phone' => $party->phone ?? '',
                'address' => $party->address ?? '',
                'price_tier' => $party->price_tier ?? 'wholesale',
                'current_balance' => (float)$party->getCurrentBalance(),
                'credit_limit' => (float)($party->credit_limit ?? 0),
                'credit_days' => (int)($party->credit_days ?? 0),
                'has_overdue' => false,
            ],
        ]);
    }

    public function quickAddProduct(Request $request)
    {
        $request->merge([
            'sku' => trim((string) $request->input('sku', '')) ?: null,
            'barcode' => trim((string) $request->input('barcode', '')) ?: null,
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'sku' => 'nullable|string|max:255|unique:products,sku',
            'barcode' => 'nullable|string|max:255|unique:products,barcode',
            'category_id' => 'nullable|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'unit_id' => 'nullable|exists:units,id',
            'sale_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'retail_price' => 'nullable|numeric|min:0',
            'dealer_price' => 'nullable|numeric|min:0',
            'alert_quantity' => 'nullable|numeric|min:0',
            'warehouse_id' => 'nullable|exists:warehouses,id',
            'opening_stock_qty' => 'nullable|numeric|min:0',
            'opening_stock_rate' => 'nullable|numeric|min:0',
        ]);

        $categoryId = $validated['category_id'] ?? Category::first()?->id;
        $brandId = $validated['brand_id'] ?? Brand::first()?->id;
        $unitId = $validated['unit_id'] ?? Unit::first()?->id;

        if (!$categoryId || !$brandId || !$unitId) {
            return response()->json([
                'success' => false,
                'message' => 'Please ensure at least one Category, Brand, and Unit exist in the system first.',
            ], 422);
        }

        $salePrice = (float) $validated['sale_price'];
        $wholesalePrice = array_key_exists('wholesale_price', $validated) && $validated['wholesale_price'] !== null
            ? (float) $validated['wholesale_price']
            : $salePrice;
        $retailPrice = array_key_exists('retail_price', $validated) && $validated['retail_price'] !== null
            ? (float) $validated['retail_price']
            : $salePrice;
        $dealerPrice = array_key_exists('dealer_price', $validated) && $validated['dealer_price'] !== null
            ? (float) $validated['dealer_price']
            : $salePrice;
        $alertQty = isset($validated['alert_quantity']) ? (float) $validated['alert_quantity'] : 5;

        $openingQty = isset($validated['opening_stock_qty']) ? (float) $validated['opening_stock_qty'] : 0;
        $userWarehouseId = auth()->user()?->warehouse_id;
        $warehouseId = $userWarehouseId ?: ($validated['warehouse_id'] ?? Setting::first()?->shop_warehouse_id ?? Warehouse::first()?->id ?? 1);
        $openingRate = 0.0;

        if ($openingQty > 0) {
            $openingRate = array_key_exists('opening_stock_rate', $validated) && $validated['opening_stock_rate'] !== null
                ? (float) $validated['opening_stock_rate']
                : ($wholesalePrice > 0 ? $wholesalePrice : $salePrice);
        }

        $product = DB::transaction(function () use (
            $validated, $categoryId, $brandId, $unitId,
            $salePrice, $wholesalePrice, $retailPrice, $dealerPrice, $alertQty,
            $openingQty, $warehouseId, $openingRate
        ) {
            $product = Product::create([
                'name' => trim($validated['name']),
                'sku' => $validated['sku'] ?: Product::generateSku(),
                'barcode' => $validated['barcode'],
                'category_id' => $categoryId,
                'brand_id' => $brandId,
                'unit_id' => $unitId,
                'sale_price' => $salePrice,
                'wholesale_price' => $wholesalePrice,
                'retail_price' => $retailPrice,
                'dealer_price' => $dealerPrice,
                'alert_quantity' => $alertQty,
                'status' => true,
            ]);

            if ($openingQty > 0) {
                $total = round($openingQty * $openingRate, 2);
                $date = now()->toDateString();

                $openingStock = OpeningStock::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouseId,
                    'qty' => $openingQty,
                    'rate' => $openingRate,
                    'cargo_amount' => 0,
                    'total' => $total,
                    'date' => $date,
                    'note' => 'Initial Opening Stock via POS Quick Add',
                ]);

                Stock::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouseId,
                    'qty' => $openingQty,
                    'avg_cost' => $openingRate,
                ]);

                if ($total > 0) {
                    $inventoryAcc = ChartOfAccount::firstOrCreate(
                        ['name' => 'Inventory'],
                        ['type' => 'Asset', 'opening_balance' => 0, 'balance_type' => 'debit', 'status' => true]
                    );
                    $equityAcc = ChartOfAccount::firstOrCreate(
                        ['name' => 'Opening Balance Equity'],
                        ['type' => 'Equity', 'status' => true]
                    );

                    LedgerEntry::create([
                        'account_id' => $inventoryAcc->id,
                        'party_id' => null,
                        'warehouse_id' => $warehouseId,
                        'debit' => $total,
                        'credit' => 0,
                        'date' => $date,
                        'reference_type' => 'opening_stock',
                        'reference_id' => $openingStock->id,
                        'note' => "Opening Stock for {$product->name}",
                    ]);

                    LedgerEntry::create([
                        'account_id' => $equityAcc->id,
                        'party_id' => null,
                        'warehouse_id' => $warehouseId,
                        'debit' => 0,
                        'credit' => $total,
                        'date' => $date,
                        'reference_type' => 'opening_stock',
                        'reference_id' => $openingStock->id,
                        'note' => "Opening Stock for {$product->name}",
                    ]);
                }
            }

            Cache::forget('offline_master_data_payload');

            return $product;
        });

        $product->load(['category', 'brand', 'unit']);
        $this->logActivity('Quick Created Product from POS', 'Products', $product->id, null, [
            'product' => $product->toArray(),
            'opening_stock_qty' => $openingQty,
            'opening_stock_rate' => $openingRate,
            'warehouse_id' => $warehouseId,
        ]);

        return response()->json([
            'success' => true,
            'message' => $openingQty > 0
                ? "Product '{$product->name}' added with {$openingQty} Opening Stock!"
                : "Product '{$product->name}' added successfully!",
            'product' => [
                'id' => $product->id,
                'name' => $product->name,
                'sku' => $product->sku ?? '',
                'barcode' => $product->barcode ?? '',
                'category_id' => $product->category_id,
                'category_name' => $product->category->name ?? '',
                'brand_id' => $product->brand_id,
                'brand_name' => $product->brand->name ?? '',
                'unit_name' => $product->unit->name ?? 'pc',
                'sale_price' => (float) $product->sale_price,
                'wholesale_price' => (float) ($product->wholesale_price ?? $product->sale_price),
                'retail_price' => (float) ($product->retail_price ?? $product->sale_price),
                'dealer_price' => (float) ($product->dealer_price ?? $product->sale_price),
                'current_stock' => (float) $openingQty,
                'warehouse_stocks' => $openingQty > 0 ? [$warehouseId => (float) $openingQty] : new \stdClass(),
                'warehouse_costs' => $openingQty > 0 ? [$warehouseId => (float) $openingRate] : new \stdClass(),
            ],
        ]);
    }
}

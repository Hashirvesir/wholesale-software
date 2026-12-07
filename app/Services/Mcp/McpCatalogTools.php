<?php

namespace App\Services\Mcp;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ChartOfAccount;
use App\Models\LedgerEntry;
use App\Models\OpeningStock;
use App\Models\Party;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Catalog, Category, Brand, and Product MCP tools with strict Laravel validation,
 * double-entry opening stock accounting, dry-run confirmation, and audit trails.
 */
class McpCatalogTools
{
    public function __construct(protected McpSupport $support)
    {
    }

    /**
     * Return categories, brands, units, warehouses, cash/bank accounts, and optional parties.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleCatalogMetadata(array $args, User $user): array
    {
        $this->support->validateArgs($args, [
            'party_query' => 'nullable|string|max:100',
            'party_type' => 'nullable|in:customer,vendor,both,cargo',
        ]);

        $categories = Category::with('parent')
            ->withCount('products')
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'parent_id' => $c->parent_id,
                'parent_name' => $c->parent?->name,
                'products_count' => $c->products_count,
            ])->values();

        $brands = Brand::withCount('products')
            ->orderBy('name')
            ->get()
            ->map(fn ($b) => [
                'id' => $b->id,
                'name' => $b->name,
                'status' => (bool) $b->status,
                'products_count' => $b->products_count,
            ])->values();

        $units = Unit::orderBy('name')
            ->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'name' => $u->name,
                'short_name' => $u->short_name,
            ])->values();

        $warehousesQuery = Warehouse::orderBy('id');
        if ($user->warehouse_id) {
            $warehousesQuery->where('id', $user->warehouse_id);
        }
        $warehouses = $warehousesQuery->get()->map(fn ($w) => [
            'id' => $w->id,
            'name' => $w->name,
            'status' => (bool) ($w->status ?? true),
        ])->values();

        $accounts = ChartOfAccount::where('type', 'Asset')
            ->whereNotIn('name', ['Inventory', 'Accounts Receivable'])
            ->where('status', true)
            ->orderBy('name')
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'balance' => round((float) $a->getBalance(), 2),
            ])->values();

        $parties = null;
        if (!empty($args['party_query']) || !empty($args['party_type'])) {
            $pq = Party::where('status', true);
            if (!empty($args['party_type'])) {
                $pq->where('type', $args['party_type']);
            }
            if (!empty($args['party_query'])) {
                $kw = trim((string) $args['party_query']);
                $pq->where(function ($w) use ($kw) {
                    $w->where('name', 'like', "%{$kw}%")
                      ->orWhere('phone', 'like', "%{$kw}%");
                });
            }
            $parties = $pq->orderBy('name')->limit(30)->get()->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'type' => $p->type,
                'phone' => $p->phone,
                'price_tier' => $p->price_tier ?? 'wholesale',
                'current_balance' => round((float) $p->getCurrentBalance(), 2),
            ])->values();
        }

        return [
            'currency' => $this->support->currency(),
            'warehouse_locked_id' => $user->warehouse_id,
            'categories' => $categories,
            'brands' => $brands,
            'units' => $units,
            'warehouses' => $warehouses,
            'cash_and_bank_accounts' => $accounts,
            'parties' => $parties,
        ];
    }

    /**
     * Create or update a product category with duplicate & hierarchy validation.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleManageCategory(array $args, User $user): array
    {
        $this->support->validateArgs($args, [
            'action' => 'required|in:create,update',
            'category_id' => 'nullable|integer|exists:categories,id',
            'current_name' => 'nullable|string|max:255',
            'name' => 'nullable|string|max:255',
            'parent_id' => 'nullable|integer|exists:categories,id',
            'parent_name' => 'nullable|string|max:255',
            'confirm' => 'nullable|boolean',
        ]);

        $action = $args['action'];
        $confirm = (bool) ($args['confirm'] ?? false);

        // Resolve optional parent
        $parentId = null;
        $hasParentInput = array_key_exists('parent_id', $args) || !empty($args['parent_name']);
        if (!empty($args['parent_id']) || !empty($args['parent_name'])) {
            $parent = $this->support->resolveCategory($args, 'parent_id', 'parent_name');
            $parentId = $parent->id;
        }

        if ($action === 'create') {
            $name = trim((string) ($args['name'] ?? ''));
            if ($name === '') {
                throw new \InvalidArgumentException('Validation failed: Category name is required when action is create.');
            }

            $duplicate = Category::whereRaw('LOWER(name) = ?', [strtolower($name)])
                ->where(fn ($q) => $parentId ? $q->where('parent_id', $parentId) : $q->whereNull('parent_id'))
                ->first();
            if ($duplicate) {
                throw new \InvalidArgumentException(
                    "Category '{$duplicate->name}' already exists (#{$duplicate->id}). Use action='update' with category_id={$duplicate->id} to edit it."
                );
            }

            $parentName = $parentId ? Category::find($parentId)?->name : null;

            if (!$confirm) {
                return $this->support->previewResponse(
                    'manage_category',
                    "Create category '{$name}'" . ($parentName ? " under '{$parentName}'" : ''),
                    [
                        'action' => 'create',
                        'name' => $name,
                        'parent_id' => $parentId,
                        'parent_name' => $parentName,
                    ]
                );
            }

            $category = DB::transaction(function () use ($name, $parentId) {
                $cat = Category::create([
                    'name' => $name,
                    'parent_id' => $parentId,
                ]);
                Cache::forget('offline_master_data_payload');
                return $cat;
            });

            $this->support->recordDomainActivity($user, 'Created Category (MCP)', 'Categories', $category->id, null, $category->toArray());

            return $this->support->committedResponse(
                "Category '#{$category->id} {$category->name}' created successfully.",
                [
                    "Created new category #{$category->id}: '{$category->name}'" . ($parentName ? " (Parent: {$parentName})" : ' (Top-level)'),
                    'Cleared offline master data cache so POS/Bulk Entry immediately reflect the new category.',
                    'Recorded audit trail entry in Categories module.',
                ],
                [
                    'action' => 'create',
                    'category' => [
                        'id' => $category->id,
                        'name' => $category->name,
                        'parent_id' => $category->parent_id,
                        'parent_name' => $parentName,
                    ],
                ]
            );
        }

        // Update existing category
        $category = $this->support->resolveCategory($args, 'category_id', 'current_name');
        $oldData = $category->toArray();

        $newName = !empty($args['name']) ? trim((string) $args['name']) : $category->name;
        $newParentId = $hasParentInput ? $parentId : $category->parent_id;

        if ($newParentId === $category->id) {
            throw new \InvalidArgumentException('Validation failed: A category cannot be its own parent.');
        }

        $duplicate = Category::where('id', '!=', $category->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($newName)])
            ->where(fn ($q) => $newParentId ? $q->where('parent_id', $newParentId) : $q->whereNull('parent_id'))
            ->first();
        if ($duplicate) {
            throw new \InvalidArgumentException("Another category '{$duplicate->name}' (#{$duplicate->id}) already exists with that name.");
        }

        $changes = [];
        if ($newName !== $category->name) {
            $changes['name'] = ['before' => $category->name, 'after' => $newName];
        }
        if ($newParentId !== $category->parent_id) {
            $changes['parent_id'] = ['before' => $category->parent_id, 'after' => $newParentId];
        }
        if (empty($changes)) {
            throw new \InvalidArgumentException('No changes detected for this category.');
        }

        if (!$confirm) {
            return $this->support->previewResponse(
                'manage_category',
                "Update category #{$category->id} ({$category->name})",
                [
                    'action' => 'update',
                    'category_id' => $category->id,
                    'before' => $oldData,
                    'after' => ['name' => $newName, 'parent_id' => $newParentId],
                    'changes' => $changes,
                ]
            );
        }

        DB::transaction(function () use ($category, $newName, $newParentId) {
            $category->update([
                'name' => $newName,
                'parent_id' => $newParentId,
            ]);
            Cache::forget('offline_master_data_payload');
        });
        $category->refresh();

        $this->support->recordDomainActivity($user, 'Updated Category (MCP)', 'Categories', $category->id, $oldData, $category->toArray());

        $done = ["Updated category #{$category->id}:"];
        foreach ($changes as $field => $diff) {
            $done[] = "Changed {$field}: '" . ($diff['before'] ?? 'null') . "' -> '" . ($diff['after'] ?? 'null') . "'";
        }
        $done[] = 'Cleared offline master data cache and logged audit trail.';

        return $this->support->committedResponse(
            "Category '#{$category->id} {$category->name}' updated successfully.",
            $done,
            [
                'action' => 'update',
                'category' => $category->toArray(),
                'changes' => $changes,
            ]
        );
    }

    /**
     * Create or update a brand with duplicate guard and status control.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleManageBrand(array $args, User $user): array
    {
        $this->support->validateArgs($args, [
            'action' => 'required|in:create,update',
            'brand_id' => 'nullable|integer|exists:brands,id',
            'current_name' => 'nullable|string|max:255',
            'name' => 'nullable|string|max:255',
            'status' => 'nullable|boolean',
            'confirm' => 'nullable|boolean',
        ]);

        $action = $args['action'];
        $confirm = (bool) ($args['confirm'] ?? false);

        if ($action === 'create') {
            $name = trim((string) ($args['name'] ?? ''));
            if ($name === '') {
                throw new \InvalidArgumentException('Validation failed: Brand name is required when action is create.');
            }
            $status = array_key_exists('status', $args) ? (bool) $args['status'] : true;

            $duplicate = Brand::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
            if ($duplicate) {
                throw new \InvalidArgumentException(
                    "Brand '{$duplicate->name}' already exists (#{$duplicate->id}). Use action='update' with brand_id={$duplicate->id}."
                );
            }

            if (!$confirm) {
                return $this->support->previewResponse(
                    'manage_brand',
                    "Create brand '{$name}' (" . ($status ? 'Active' : 'Inactive') . ')',
                    [
                        'action' => 'create',
                        'name' => $name,
                        'status' => $status,
                    ]
                );
            }

            $brand = DB::transaction(function () use ($name, $status) {
                $b = Brand::create(['name' => $name, 'status' => $status]);
                Cache::forget('offline_master_data_payload');
                return $b;
            });

            $this->support->recordDomainActivity($user, 'Created Brand (MCP)', 'Brands', $brand->id, null, $brand->toArray());

            return $this->support->committedResponse(
                "Brand '#{$brand->id} {$brand->name}' created successfully.",
                [
                    "Created new brand #{$brand->id}: '{$brand->name}' (Status: " . ($brand->status ? 'Active' : 'Inactive') . ')',
                    'Cleared offline master data cache and logged audit trail in Brands module.',
                ],
                [
                    'action' => 'create',
                    'brand' => [
                        'id' => $brand->id,
                        'name' => $brand->name,
                        'status' => (bool) $brand->status,
                    ],
                ]
            );
        }

        // Update brand
        $brand = $this->support->resolveBrand($args, 'brand_id', 'current_name');
        $oldData = $brand->toArray();

        $newName = !empty($args['name']) ? trim((string) $args['name']) : $brand->name;
        $newStatus = array_key_exists('status', $args) ? (bool) $args['status'] : (bool) $brand->status;

        $duplicate = Brand::where('id', '!=', $brand->id)
            ->whereRaw('LOWER(name) = ?', [strtolower($newName)])
            ->first();
        if ($duplicate) {
            throw new \InvalidArgumentException("Another brand '{$duplicate->name}' (#{$duplicate->id}) already exists.");
        }

        $changes = [];
        if ($newName !== $brand->name) {
            $changes['name'] = ['before' => $brand->name, 'after' => $newName];
        }
        if ($newStatus !== (bool) $brand->status) {
            $changes['status'] = ['before' => (bool) $brand->status, 'after' => $newStatus];
        }
        if (empty($changes)) {
            throw new \InvalidArgumentException('No changes detected for this brand.');
        }

        if (!$confirm) {
            return $this->support->previewResponse(
                'manage_brand',
                "Update brand #{$brand->id} ({$brand->name})",
                [
                    'action' => 'update',
                    'brand_id' => $brand->id,
                    'before' => $oldData,
                    'after' => ['name' => $newName, 'status' => $newStatus],
                    'changes' => $changes,
                ]
            );
        }

        DB::transaction(function () use ($brand, $newName, $newStatus) {
            $brand->update(['name' => $newName, 'status' => $newStatus]);
            Cache::forget('offline_master_data_payload');
        });
        $brand->refresh();

        $this->support->recordDomainActivity($user, 'Updated Brand (MCP)', 'Brands', $brand->id, $oldData, $brand->toArray());

        $done = ["Updated brand #{$brand->id}:"];
        foreach ($changes as $field => $diff) {
            $bVal = is_bool($diff['before']) ? ($diff['before'] ? 'Active' : 'Inactive') : $diff['before'];
            $aVal = is_bool($diff['after']) ? ($diff['after'] ? 'Active' : 'Inactive') : $diff['after'];
            $done[] = "Changed {$field}: '{$bVal}' -> '{$aVal}'";
        }
        $done[] = 'Cleared offline master data cache and logged audit trail.';

        return $this->support->committedResponse(
            "Brand '#{$brand->id} {$brand->name}' updated successfully.",
            $done,
            [
                'action' => 'update',
                'brand' => [
                    'id' => $brand->id,
                    'name' => $brand->name,
                    'status' => (bool) $brand->status,
                ],
                'changes' => $changes,
            ]
        );
    }

    /**
     * Create a new product with optional opening stock & double-entry accounting ledger.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleCreateProduct(array $args, User $user): array
    {
        $category = $this->support->resolveCategory($args);
        $brand = $this->support->resolveBrand($args);
        $unit = $this->support->resolveUnit($args);

        $normalized = [
            'name' => isset($args['name']) ? trim((string) $args['name']) : '',
            'sku' => isset($args['sku']) ? trim((string) $args['sku']) : '',
            'barcode' => isset($args['barcode']) && trim((string) $args['barcode']) !== '' ? trim((string) $args['barcode']) : null,
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'unit_id' => $unit->id,
            'sale_price' => $args['sale_price'] ?? null,
            'wholesale_price' => $args['wholesale_price'] ?? null,
            'retail_price' => $args['retail_price'] ?? null,
            'dealer_price' => $args['dealer_price'] ?? null,
            'alert_quantity' => $args['alert_quantity'] ?? 5,
            'status' => array_key_exists('status', $args) ? (bool) $args['status'] : true,
            'opening_stock_qty' => $args['opening_stock_qty'] ?? 0,
            'opening_stock_rate' => $args['opening_stock_rate'] ?? null,
            'opening_stock_date' => $args['opening_stock_date'] ?? now()->toDateString(),
            'opening_stock_note' => $args['opening_stock_note'] ?? null,
        ];

        $validated = $this->support->validateArgs($normalized, [
            'name' => 'required|string|max:255',
            'sku' => 'required|string|max:255|unique:products,sku',
            'barcode' => 'nullable|string|max:255|unique:products,barcode',
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'unit_id' => 'required|exists:units,id',
            'sale_price' => 'required|numeric|min:0',
            'wholesale_price' => 'nullable|numeric|min:0',
            'retail_price' => 'nullable|numeric|min:0',
            'dealer_price' => 'nullable|numeric|min:0',
            'alert_quantity' => 'required|numeric|min:0',
            'status' => 'required|boolean',
            'opening_stock_qty' => 'nullable|numeric|min:0',
            'opening_stock_rate' => 'nullable|numeric|min:0',
            'opening_stock_date' => 'nullable|date|after_or_equal:2020-01-01|before_or_equal:today',
            'opening_stock_note' => 'nullable|string|max:500',
        ]);

        $salePrice = (float) $validated['sale_price'];
        $wholesalePrice = $validated['wholesale_price'] !== null ? (float) $validated['wholesale_price'] : $salePrice;
        $retailPrice = $validated['retail_price'] !== null ? (float) $validated['retail_price'] : $salePrice;
        $dealerPrice = $validated['dealer_price'] !== null ? (float) $validated['dealer_price'] : $salePrice;
        $alertQty = (float) $validated['alert_quantity'];
        $openingQty = (float) ($validated['opening_stock_qty'] ?? 0);

        $warehouseId = null;
        $openingRate = 0.0;
        $openingTotal = 0.0;
        $openingDate = Carbon::parse($validated['opening_stock_date'] ?? now()->toDateString())->toDateString();
        $openingNote = trim((string) ($validated['opening_stock_note'] ?? '')) ?: 'Initial Opening Stock (via MCP)';

        if ($openingQty > 0) {
            $reqWh = !empty($args['opening_stock_warehouse_id']) ? (int) $args['opening_stock_warehouse_id'] : null;
            $warehouseId = $this->support->resolveWarehouseId($reqWh, $user);
            $openingRate = $validated['opening_stock_rate'] !== null
                ? (float) $validated['opening_stock_rate']
                : ($wholesalePrice > 0 ? $wholesalePrice : $salePrice);
            $openingTotal = round($openingQty * $openingRate, 2);
        }

        $confirm = (bool) ($args['confirm'] ?? false);
        if (!$confirm) {
            $warehouseName = $warehouseId ? Warehouse::find($warehouseId)?->name : null;
            return $this->support->previewResponse(
                'create_product',
                "Create product '{$validated['name']}' (SKU: {$validated['sku']}) at {$this->support->currency()} {$salePrice}",
                [
                    'name' => $validated['name'],
                    'sku' => $validated['sku'],
                    'barcode' => $validated['barcode'],
                    'category' => ['id' => $category->id, 'name' => $category->name],
                    'brand' => ['id' => $brand->id, 'name' => $brand->name],
                    'unit' => ['id' => $unit->id, 'name' => $unit->name, 'short_name' => $unit->short_name],
                    'prices' => [
                        'sale_price' => $salePrice,
                        'wholesale_price' => $wholesalePrice,
                        'retail_price' => $retailPrice,
                        'dealer_price' => $dealerPrice,
                    ],
                    'alert_quantity' => $alertQty,
                    'status' => $validated['status'],
                    'opening_stock' => $openingQty > 0 ? [
                        'warehouse_id' => $warehouseId,
                        'warehouse_name' => $warehouseName,
                        'qty' => $openingQty,
                        'rate' => $openingRate,
                        'total_value' => $openingTotal,
                        'date' => $openingDate,
                        'ledger_effect' => $openingTotal > 0 ? "Debit Inventory +{$openingTotal} / Credit Opening Balance Equity +{$openingTotal}" : 'None (zero rate)',
                    ] : null,
                ]
            );
        }

        $created = DB::transaction(function () use (
            $validated, $salePrice, $wholesalePrice, $retailPrice, $dealerPrice,
            $alertQty, $openingQty, $warehouseId, $openingRate, $openingTotal, $openingDate, $openingNote
        ) {
            $product = Product::create([
                'name' => $validated['name'],
                'sku' => $validated['sku'],
                'barcode' => $validated['barcode'],
                'category_id' => $validated['category_id'],
                'brand_id' => $validated['brand_id'],
                'unit_id' => $validated['unit_id'],
                'sale_price' => $salePrice,
                'wholesale_price' => $wholesalePrice,
                'retail_price' => $retailPrice,
                'dealer_price' => $dealerPrice,
                'alert_quantity' => $alertQty,
                'status' => $validated['status'],
            ]);

            $openingStock = null;
            if ($openingQty > 0 && $warehouseId) {
                $openingStock = OpeningStock::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouseId,
                    'qty' => $openingQty,
                    'rate' => $openingRate,
                    'cargo_amount' => 0,
                    'total' => $openingTotal,
                    'date' => $openingDate,
                    'note' => $openingNote,
                ]);

                Stock::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouseId,
                    'qty' => $openingQty,
                    'avg_cost' => $openingRate,
                ]);

                if ($openingTotal > 0) {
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
                        'debit' => $openingTotal,
                        'credit' => 0,
                        'date' => $openingDate,
                        'reference_type' => 'opening_stock',
                        'reference_id' => $openingStock->id,
                        'note' => "Opening Stock for {$product->name}",
                    ]);

                    LedgerEntry::create([
                        'account_id' => $equityAcc->id,
                        'party_id' => null,
                        'warehouse_id' => $warehouseId,
                        'debit' => 0,
                        'credit' => $openingTotal,
                        'date' => $openingDate,
                        'reference_type' => 'opening_stock',
                        'reference_id' => $openingStock->id,
                        'note' => "Opening Stock for {$product->name}",
                    ]);
                }
            }

            Cache::forget('offline_master_data_payload');

            return ['product' => $product, 'opening_stock' => $openingStock];
        });

        /** @var Product $product */
        $product = $created['product'];
        $this->support->recordDomainActivity($user, 'Created Product (MCP)', 'Products', $product->id, null, $product->toArray());

        $cur = $this->support->currency();
        $whatDone = [
            "Created Product #{$product->id}: '{$product->name}' (SKU: {$product->sku})",
            "Assigned Category: '{$category->name}' (#{$category->id}), Brand: '{$brand->name}' (#{$brand->id}), Unit: '{$unit->name}' (#{$unit->id})",
            "Set Pricing ({$cur}): Sale={$salePrice}, Wholesale={$wholesalePrice}, Retail={$retailPrice}, Dealer={$dealerPrice}, Alert Qty={$alertQty}",
        ];
        if ($created['opening_stock']) {
            $whName = Warehouse::find($warehouseId)?->name ?? "#{$warehouseId}";
            $whatDone[] = "Added Opening Stock: {$openingQty} units in '{$whName}' @ {$cur} {$openingRate} (Total Value: {$cur} {$openingTotal})";
            if ($openingTotal > 0) {
                $whatDone[] = "Posted double-entry ledger: Debit Inventory {$cur} {$openingTotal} / Credit Opening Balance Equity {$cur} {$openingTotal}";
            }
        }
        $whatDone[] = 'Cleared offline product cache and recorded audit log entry.';

        return $this->support->committedResponse(
            "Product '#{$product->id} {$product->name}' (SKU: {$product->sku}) created successfully.",
            $whatDone,
            [
                'product' => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'category' => $category->name,
                    'brand' => $brand->name,
                    'unit' => $unit->short_name ?? $unit->name,
                    'sale_price' => (float) $product->sale_price,
                    'wholesale_price' => (float) $product->wholesale_price,
                    'retail_price' => (float) $product->retail_price,
                    'dealer_price' => (float) $product->dealer_price,
                    'alert_quantity' => (float) $product->alert_quantity,
                    'status' => (bool) $product->status,
                ],
                'view_url' => route('products.show', $product),
            ]
        );
    }

    /**
     * Partially update an existing product's catalog info or prices with full validation.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function handleUpdateProduct(array $args, User $user): array
    {
        $product = $this->support->resolveProductItem($args);
        $oldData = $product->toArray();

        $updates = [];
        if (array_key_exists('name', $args) && $args['name'] !== null) {
            $updates['name'] = trim((string) $args['name']);
        }
        if (array_key_exists('new_sku', $args) && trim((string) $args['new_sku']) !== '') {
            $updates['sku'] = trim((string) $args['new_sku']);
        } elseif (!empty($args['product_id']) && !empty($args['sku'])) {
            $updates['sku'] = trim((string) $args['sku']);
        }
        if (array_key_exists('barcode', $args) && empty($args['product_id']) && empty($args['sku'])) {
            // barcode was used only to locate product
        } elseif (array_key_exists('new_barcode', $args)) {
            $updates['barcode'] = trim((string) $args['new_barcode']) !== '' ? trim((string) $args['new_barcode']) : null;
        } elseif (array_key_exists('barcode', $args) && (!empty($args['product_id']) || !empty($args['sku']))) {
            $updates['barcode'] = trim((string) $args['barcode']) !== '' ? trim((string) $args['barcode']) : null;
        }

        if (!empty($args['category_id']) || !empty($args['category_name'])) {
            $updates['category_id'] = $this->support->resolveCategory($args)->id;
        }
        if (!empty($args['brand_id']) || !empty($args['brand_name'])) {
            $updates['brand_id'] = $this->support->resolveBrand($args)->id;
        }
        if (!empty($args['unit_id']) || !empty($args['unit_name'])) {
            $updates['unit_id'] = $this->support->resolveUnit($args)->id;
        }

        foreach (['sale_price', 'wholesale_price', 'retail_price', 'dealer_price', 'alert_quantity'] as $numField) {
            if (array_key_exists($numField, $args) && $args[$numField] !== null) {
                $updates[$numField] = $args[$numField];
            }
        }
        if (array_key_exists('status', $args) && $args['status'] !== null) {
            $updates['status'] = (bool) $args['status'];
        }

        if (empty($updates)) {
            throw new \InvalidArgumentException('No update fields were provided.');
        }

        $validated = $this->support->validateArgs($updates, [
            'name' => 'sometimes|required|string|max:255',
            'sku' => 'sometimes|required|string|max:255|unique:products,sku,' . $product->id,
            'barcode' => 'sometimes|nullable|string|max:255|unique:products,barcode,' . $product->id,
            'category_id' => 'sometimes|required|exists:categories,id',
            'brand_id' => 'sometimes|required|exists:brands,id',
            'unit_id' => 'sometimes|required|exists:units,id',
            'sale_price' => 'sometimes|required|numeric|min:0',
            'wholesale_price' => 'sometimes|nullable|numeric|min:0',
            'retail_price' => 'sometimes|nullable|numeric|min:0',
            'dealer_price' => 'sometimes|nullable|numeric|min:0',
            'alert_quantity' => 'sometimes|required|numeric|min:0',
            'status' => 'sometimes|required|boolean',
        ]);

        $changes = [];
        foreach ($validated as $field => $newVal) {
            $oldVal = $product->{$field};
            if ($oldVal != $newVal) {
                $changes[$field] = ['before' => $oldVal, 'after' => $newVal];
            }
        }
        if (empty($changes)) {
            throw new \InvalidArgumentException("All provided values already match Product #{$product->id} ({$product->name}).");
        }

        $confirm = (bool) ($args['confirm'] ?? false);
        if (!$confirm) {
            return $this->support->previewResponse(
                'update_product',
                "Update product #{$product->id} ({$product->name}, SKU: {$product->sku})",
                [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'changes' => $changes,
                ]
            );
        }

        DB::transaction(function () use ($product, $validated) {
            $product->update($validated);
            Cache::forget('offline_master_data_payload');
        });
        $product->refresh();

        $this->support->recordDomainActivity($user, 'Updated Product (MCP)', 'Products', $product->id, $oldData, $product->toArray());

        $done = ["Updated Product #{$product->id} ({$product->name}):"];
        foreach ($changes as $field => $diff) {
            $done[] = "Changed {$field}: '" . ($diff['before'] ?? 'null') . "' -> '" . ($diff['after'] ?? 'null') . "'";
        }
        $done[] = 'Cleared offline product cache and recorded audit trail.';

        return $this->support->committedResponse(
            "Product '#{$product->id} {$product->name}' updated successfully.",
            $done,
            [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'changes' => $changes,
                'view_url' => route('products.show', $product),
            ]
        );
    }
}

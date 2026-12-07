<?php

namespace App\Services\Mcp;

use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ChartOfAccount;
use App\Models\Party;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Validator;

/**
 * Shared validation, lookup, permission, warehouse-lock, and reporting helpers
 * across all Invenco MCP tool handlers.
 */
class McpSupport
{
    /**
     * Validate tool arguments using Laravel's Validator and throw InvalidArgumentException on failure.
     *
     * @param  array<string, mixed>  $args
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $messages
     * @return array<string, mixed>
     */
    public function validateArgs(array $args, array $rules, array $messages = []): array
    {
        $validator = Validator::make($args, $rules, $messages);
        if ($validator->fails()) {
            throw new \InvalidArgumentException('Validation failed: ' . implode(' | ', $validator->errors()->all()));
        }
        return $validator->validated();
    }

    public function currency(): string
    {
        return Setting::first()?->currency_symbol ?? 'Rs';
    }

    public function resolveWarehouseId(?int $requestedWarehouseId, User $user): int
    {
        if ($user->warehouse_id) {
            if ($requestedWarehouseId && $requestedWarehouseId !== (int) $user->warehouse_id) {
                throw new \RuntimeException(
                    "User '{$user->name}' is locked to warehouse #{$user->warehouse_id} and cannot target warehouse #{$requestedWarehouseId}."
                );
            }
            return (int) $user->warehouse_id;
        }

        if ($requestedWarehouseId) {
            if (!Warehouse::where('id', $requestedWarehouseId)->exists()) {
                throw new \InvalidArgumentException("Warehouse #{$requestedWarehouseId} does not exist.");
            }
            return $requestedWarehouseId;
        }

        $settings = Setting::first();
        return (int) ($settings?->shop_warehouse_id ?? Warehouse::first()?->id ?? 1);
    }

    /**
     * Resolve a Party by exact ID or unambiguous name match within allowed types.
     *
     * @param  array<string, mixed>  $args
     * @param  array<int, string>  $allowedTypes
     */
    public function resolveParty(array $args, array $allowedTypes, string $nameKey = 'party_name'): Party
    {
        if (!empty($args['party_id'])) {
            $party = Party::whereIn('type', $allowedTypes)->find((int) $args['party_id']);
            if (!$party) {
                throw new \InvalidArgumentException(
                    "Party #{$args['party_id']} not found or does not belong to allowed types (" . implode('/', $allowedTypes) . ').'
                );
            }
            return $party;
        }

        $name = trim((string) ($args[$nameKey] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException("Either party_id or {$nameKey} is required.");
        }

        $matches = Party::whereIn('type', $allowedTypes)->where('name', 'like', "%{$name}%")->limit(6)->get();
        if ($matches->isEmpty()) {
            throw new \InvalidArgumentException("No matching party found for '{$name}'.");
        }

        if ($matches->count() > 1) {
            $exact = $matches->first(fn ($m) => strcasecmp($m->name, $name) === 0);
            if ($exact) {
                return $exact;
            }
            $names = $matches->map(fn ($m) => "#{$m->id} {$m->name} ({$m->type})")->implode(', ');
            throw new \InvalidArgumentException("Multiple parties matched '{$name}' ({$names}). Please specify exact party_id.");
        }

        return $matches->first();
    }

    /**
     * Resolve a Product from product_id, sku, or barcode.
     *
     * @param  array<string, mixed>  $rawItem
     */
    public function resolveProductItem(array $rawItem): Product
    {
        if (!empty($rawItem['product_id'])) {
            $product = Product::find((int) $rawItem['product_id']);
            if (!$product) {
                throw new \InvalidArgumentException("Product #{$rawItem['product_id']} not found.");
            }
            return $product;
        }

        $sku = trim((string) ($rawItem['sku'] ?? ''));
        if ($sku !== '') {
            $product = Product::where('sku', $sku)->first();
            if ($product) {
                return $product;
            }
            throw new \InvalidArgumentException("No product found with SKU '{$sku}'.");
        }

        $barcode = trim((string) ($rawItem['barcode'] ?? ''));
        if ($barcode !== '') {
            $product = Product::where('barcode', $barcode)->first();
            if ($product) {
                return $product;
            }
            throw new \InvalidArgumentException("No product found with barcode '{$barcode}'.");
        }

        throw new \InvalidArgumentException('Product reference requires a valid product_id, sku, or barcode.');
    }

    public function resolveCategory(array $args, string $idKey = 'category_id', string $nameKey = 'category_name'): Category
    {
        if (!empty($args[$idKey])) {
            $cat = Category::find((int) $args[$idKey]);
            if (!$cat) {
                throw new \InvalidArgumentException("Category #{$args[$idKey]} not found.");
            }
            return $cat;
        }

        $name = trim((string) ($args[$nameKey] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException("Either {$idKey} or {$nameKey} is required.");
        }

        $exact = Category::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        if ($exact) {
            return $exact;
        }

        $matches = Category::where('name', 'like', "%{$name}%")->limit(6)->get();
        if ($matches->count() === 1) {
            return $matches->first();
        }
        if ($matches->count() > 1) {
            $list = $matches->map(fn ($c) => "#{$c->id} {$c->name}")->implode(', ');
            throw new \InvalidArgumentException("Multiple categories matched '{$name}' ({$list}). Please specify {$idKey}.");
        }

        throw new \InvalidArgumentException("Category '{$name}' not found. Create it first with manage_category.");
    }

    public function resolveBrand(array $args, string $idKey = 'brand_id', string $nameKey = 'brand_name'): Brand
    {
        if (!empty($args[$idKey])) {
            $brand = Brand::find((int) $args[$idKey]);
            if (!$brand) {
                throw new \InvalidArgumentException("Brand #{$args[$idKey]} not found.");
            }
            return $brand;
        }

        $name = trim((string) ($args[$nameKey] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException("Either {$idKey} or {$nameKey} is required.");
        }

        $exact = Brand::whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        if ($exact) {
            return $exact;
        }

        $matches = Brand::where('name', 'like', "%{$name}%")->limit(6)->get();
        if ($matches->count() === 1) {
            return $matches->first();
        }
        if ($matches->count() > 1) {
            $list = $matches->map(fn ($b) => "#{$b->id} {$b->name}")->implode(', ');
            throw new \InvalidArgumentException("Multiple brands matched '{$name}' ({$list}). Please specify {$idKey}.");
        }

        throw new \InvalidArgumentException("Brand '{$name}' not found. Create it first with manage_brand.");
    }

    public function resolveUnit(array $args, string $idKey = 'unit_id', string $nameKey = 'unit_name'): Unit
    {
        if (!empty($args[$idKey])) {
            $unit = Unit::find((int) $args[$idKey]);
            if (!$unit) {
                throw new \InvalidArgumentException("Unit #{$args[$idKey]} not found.");
            }
            return $unit;
        }

        $name = trim((string) ($args[$nameKey] ?? ''));
        if ($name === '') {
            $default = Unit::first();
            if ($default) {
                return $default;
            }
            throw new \InvalidArgumentException("Either {$idKey} or {$nameKey} is required.");
        }

        $exact = Unit::whereRaw('LOWER(name) = ? OR LOWER(short_name) = ?', [strtolower($name), strtolower($name)])->first();
        if ($exact) {
            return $exact;
        }

        throw new \InvalidArgumentException("Unit '{$name}' not found. Call get_catalog_metadata to list available units.");
    }

    public function resolveCashAccount(array $args): ChartOfAccount
    {
        $allowedQuery = fn () => ChartOfAccount::where('type', 'Asset')
            ->whereNotIn('name', ['Inventory', 'Accounts Receivable'])
            ->where('status', true);

        if (!empty($args['from_account_id'])) {
            $acc = $allowedQuery()->find((int) $args['from_account_id']);
            if (!$acc) {
                throw new \InvalidArgumentException(
                    "Account #{$args['from_account_id']} not found or is not an active Cash/Bank Asset account."
                );
            }
            return $acc;
        }

        $name = trim((string) ($args['from_account_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Either from_account_id or from_account_name is required. Call get_catalog_metadata to inspect Cash/Bank accounts.');
        }

        $exact = $allowedQuery()->whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
        if ($exact) {
            return $exact;
        }

        $matches = $allowedQuery()->where('name', 'like', "%{$name}%")->limit(6)->get();
        if ($matches->count() === 1) {
            return $matches->first();
        }
        if ($matches->count() > 1) {
            $list = $matches->map(fn ($a) => "#{$a->id} {$a->name}")->implode(', ');
            throw new \InvalidArgumentException("Multiple Cash/Bank accounts matched '{$name}' ({$list}). Specify from_account_id.");
        }

        throw new \InvalidArgumentException("No active Cash/Bank account found matching '{$name}'.");
    }

    public function recordDomainActivity(
        User $user,
        string $activity,
        string $module,
        ?int $recordId,
        ?array $oldPayload,
        ?array $newPayload
    ): void {
        try {
            ActivityLog::create([
                'user_id' => $user->id,
                'activity' => $activity,
                'module' => $module,
                'record_id' => $recordId,
                'old_payload' => $oldPayload,
                'new_payload' => $newPayload,
                'ip_address' => request()?->ip(),
                'user_agent' => request()?->userAgent() ?? 'MCP Connector',
            ]);
        } catch (\Throwable $e) {
            // Non-fatal
        }
    }

    /**
     * Standard dry-run preview envelope so every AI assistant presents exact details before committing.
     *
     * @param  array<string, mixed>  $preview
     * @return array<string, mixed>
     */
    public function previewResponse(string $toolName, string $summary, array $preview): array
    {
        return [
            'status' => 'preview_required',
            'confirmed' => false,
            'message' => "Dry-run preview ONLY — nothing has been saved yet. Show these details to the user, ask for confirmation, and call {$toolName} again with confirm=true.",
            'summary' => $summary,
            'preview' => $preview,
        ];
    }

    /**
     * Standard post-commit envelope detailing every change performed for transparent AI reporting.
     *
     * @param  array<int, string>  $whatWasDone
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function committedResponse(string $message, array $whatWasDone, array $extra = []): array
    {
        return array_merge([
            'status' => 'completed',
            'confirmed' => true,
            'message' => $message,
            'what_was_done' => $whatWasDone,
        ], $extra);
    }
}

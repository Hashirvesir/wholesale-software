<?php

namespace App\Services\Mcp;

use App\Models\ChartOfAccount;
use App\Models\Cheque;
use App\Models\Expense;
use App\Models\LedgerEntry;
use App\Models\McpToken;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Models\RepairOrder;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Central registry and executor for safe, permission-checked Invenco ERP MCP tools.
 * Supports MCP JSON-RPC 2.0 (Claude / Gemini) and OpenAPI 3.1 REST actions (ChatGPT).
 */
class McpToolRegistry
{
    public function __construct(
        protected McpSupport $support,
        protected McpCatalogTools $catalogTools,
        protected McpPurchaseOrderTools $purchaseOrderTools,
        protected McpPaymentTools $paymentTools
    ) {
    }
    /**
     * Return all tool definitions visible to the given token/user.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listToolsForToken(McpToken $token): array
    {
        $tools = [];
        foreach ($this->definitions() as $name => $def) {
            if ($def['write_draft'] && !$token->allowsWriteDrafts()) {
                continue;
            }
            if (!$token->allowsTool($name)) {
                continue;
            }
            if (!$this->userHasAnyPermission($token->user, $def['permissions'])) {
                continue;
            }
            $tools[] = [
                'name' => $name,
                'description' => $def['description'],
                'inputSchema' => $def['inputSchema'],
                'annotations' => [
                    'readOnlyHint' => !$def['write_draft'],
                    'destructiveHint' => false,
                    'idempotentHint' => !$def['write_draft'],
                ],
            ];
        }
        return $tools;
    }

    /**
     * Return tool catalog metadata for the MCP token management UI selector.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCatalogForUi(): array
    {
        $groupMap = [
            'get_business_summary' => 'Analytics & Reports',
            'get_financial_report' => 'Analytics & Reports',
            'search_products' => 'Catalog & Inventory',
            'get_low_stock_alerts' => 'Catalog & Inventory',
            'get_catalog_metadata' => 'Catalog & Inventory',
            'manage_category' => 'Catalog & Inventory',
            'manage_brand' => 'Catalog & Inventory',
            'create_product' => 'Catalog & Inventory',
            'update_product' => 'Catalog & Inventory',
            'get_party_ledger' => 'Parties & Payments',
            'get_overdue_customers' => 'Parties & Payments',
            'get_payments' => 'Parties & Payments',
            'create_payment' => 'Parties & Payments',
            'get_recent_invoices' => 'Sales & Purchase Orders',
            'create_quotation_draft' => 'Sales & Purchase Orders',
            'get_purchase_orders' => 'Sales & Purchase Orders',
            'create_purchase_order_draft' => 'Sales & Purchase Orders',
            'receive_purchase_order_goods' => 'Sales & Purchase Orders',
            'get_repair_orders' => 'Repair Lab',
        ];

        $catalog = [];
        foreach ($this->definitions() as $name => $def) {
            $catalog[] = [
                'name' => $name,
                'label' => ucwords(str_replace('_', ' ', $name)),
                'group' => $groupMap[$name] ?? 'General',
                'is_write' => (bool) $def['write_draft'],
                'description' => $def['description'],
            ];
        }
        return $catalog;
    }

    /**
     * Execute a named tool after verifying token mode, allowed_tools list, and Spatie permissions.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function execute(string $name, array $arguments, McpToken $token): array
    {
        $defs = $this->definitions();
        if (!isset($defs[$name])) {
            throw new \InvalidArgumentException("Unknown MCP tool: {$name}");
        }

        $def = $defs[$name];
        if ($def['write_draft'] && !$token->allowsWriteDrafts()) {
            throw new \RuntimeException("This MCP token is configured as Read-Only. Draft write tool '{$name}' is blocked.");
        }

        if (!$token->allowsTool($name)) {
            throw new \RuntimeException("This MCP token is not permitted to run '{$name}'. Update the token's selected tools in MCP Settings.");
        }

        if (!$this->userHasAnyPermission($token->user, $def['permissions'])) {
            throw new \RuntimeException("User '{$token->user->name}' lacks permission to run '{$name}'.");
        }

        $target = $def['target'] ?? $this;
        $handler = $def['handler'];
        return $target->$handler($arguments, $token->user);
    }

    /**
     * Build an OpenAPI 3.1 specification so ChatGPT Custom GPT Actions and Gemini Extensions
     * can call every exposed MCP tool directly via REST.
     *
     * @return array<string, mixed>
     */
    public function toOpenApiSpec(string $baseUrl): array
    {
        $paths = [];
        foreach ($this->definitions() as $name => $def) {
            $paths["/mcp/tools/{$name}"] = [
                'post' => [
                    'operationId' => $name,
                    'summary' => $def['description'],
                    'x-openai-isConsequential' => $def['write_draft'],
                    'security' => [['bearerAuth' => []]],
                    'requestBody' => [
                        'required' => false,
                        'content' => [
                            'application/json' => [
                                'schema' => $def['inputSchema'],
                            ],
                        ],
                    ],
                    'responses' => [
                        '200' => [
                            'description' => 'Structured JSON tool response',
                            'content' => [
                                'application/json' => [
                                    'schema' => ['type' => 'object'],
                                ],
                            ],
                        ],
                    ],
                ],
            ];
        }

        return [
            'openapi' => '3.1.0',
            'info' => [
                'title' => 'Invenco Wholesaler & POS MCP API',
                'version' => '1.0.0',
                'description' => 'Safe read-only analytics and human-confirmed draft creation API for Invenco ERP.',
            ],
            'servers' => [
                ['url' => rtrim($baseUrl, '/')],
            ],
            'components' => [
                'securitySchemes' => [
                    'bearerAuth' => [
                        'type' => 'http',
                        'scheme' => 'bearer',
                    ],
                ],
            ],
            'paths' => $paths,
        ];
    }

    /**
     * Tool definitions with JSON Schema and permission scopes.
     *
     * @return array<string, array<string, mixed>>
     */
    protected function definitions(): array
    {
        return [
            'get_business_summary' => [
                'description' => 'Get today, monthly, and yearly sales, purchases, expenses, receivables, payables, cash/bank totals, and pending cheques.',
                'permissions' => ['view profit loss', 'view sales', 'view account ledger'],
                'write_draft' => false,
                'handler' => 'handleBusinessSummary',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'date' => [
                            'type' => 'string',
                            'description' => 'Optional anchor date (YYYY-MM-DD). Defaults to today.',
                        ],
                    ],
                ],
            ],
            'search_products' => [
                'description' => 'Search products by name, SKU, or barcode, returning prices (sale, wholesale, retail, dealer) and warehouse-wise stock.',
                'permissions' => ['view products'],
                'write_draft' => false,
                'handler' => 'handleSearchProducts',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Product name, SKU, or barcode keyword.'],
                        'warehouse_id' => ['type' => 'integer', 'description' => 'Optional warehouse ID filter.'],
                        'only_in_stock' => ['type' => 'boolean', 'description' => 'If true, only return products with positive stock.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max products to return (1-50, default 20).'],
                    ],
                ],
            ],
            'get_low_stock_alerts' => [
                'description' => 'List active products whose stock is at or below alert quantity (or out of stock), with estimated reorder cost.',
                'permissions' => ['view products', 'view stock alert'],
                'write_draft' => false,
                'handler' => 'handleLowStockAlerts',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'warehouse_id' => ['type' => 'integer', 'description' => 'Optional warehouse ID filter.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max items to return (1-100, default 25).'],
                    ],
                ],
            ],
            'get_party_ledger' => [
                'description' => 'Lookup a customer, vendor, or cargo party by ID or name/phone and return current balance, credit terms, and recent ledger transactions.',
                'permissions' => ['view parties', 'view party ledger'],
                'write_draft' => false,
                'handler' => 'handlePartyLedger',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'party_id' => ['type' => 'integer', 'description' => 'Exact Party ID.'],
                        'query' => ['type' => 'string', 'description' => 'Party name or phone search if party_id is unknown.'],
                        'limit' => ['type' => 'integer', 'description' => 'Number of recent ledger entries to return (default 15).'],
                    ],
                ],
            ],
            'get_overdue_customers' => [
                'description' => 'List customers with receivable balances and overdue invoices, plus ready-to-send recovery reminder drafts.',
                'permissions' => ['view parties', 'view party ledger'],
                'write_draft' => false,
                'handler' => 'handleOverdueCustomers',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'min_balance' => ['type' => 'number', 'description' => 'Minimum receivable balance filter (default 1).'],
                        'only_overdue' => ['type' => 'boolean', 'description' => 'If true, only include customers past credit_days.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max customers to return (default 20).'],
                    ],
                ],
            ],
            'get_recent_invoices' => [
                'description' => 'List recent sales or purchase invoices with party details, payment status (paid/partial/unpaid), and totals.',
                'permissions' => ['view sales', 'view purchases'],
                'write_draft' => false,
                'handler' => 'handleRecentInvoices',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'type' => ['type' => 'string', 'enum' => ['sale', 'purchase'], 'description' => 'Invoice type (default sale).'],
                        'status' => ['type' => 'string', 'enum' => ['all', 'paid', 'partial', 'unpaid'], 'description' => 'Filter by payment status.'],
                        'party_query' => ['type' => 'string', 'description' => 'Optional customer/vendor name filter.'],
                        'from_date' => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD.'],
                        'to_date' => ['type' => 'string', 'description' => 'End date YYYY-MM-DD.'],
                        'limit' => ['type' => 'integer', 'description' => 'Max invoices to return (default 20).'],
                    ],
                ],
            ],
            'get_repair_orders' => [
                'description' => 'Search mobile repair lab jobs by order number, customer name/phone, or repair status.',
                'permissions' => ['view repairs'],
                'write_draft' => false,
                'handler' => 'handleRepairOrders',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => ['type' => 'string', 'description' => 'Order number, customer name, or phone.'],
                        'status' => ['type' => 'string', 'description' => 'Filter status (pending, in_progress, completed, delivered, etc.).'],
                        'limit' => ['type' => 'integer', 'description' => 'Max repair orders to return (default 20).'],
                    ],
                ],
            ],
            'get_financial_report' => [
                'description' => 'Get cash & bank account balances, sales/purchases/expense breakdown, and estimated profit & loss for a date range.',
                'permissions' => ['view account ledger', 'view profit loss', 'view balance sheet'],
                'write_draft' => false,
                'handler' => 'handleFinancialReport',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'from_date' => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD (default start of current month).'],
                        'to_date' => ['type' => 'string', 'description' => 'End date YYYY-MM-DD (default today).'],
                    ],
                ],
            ],
            'create_quotation_draft' => [
                'description' => 'Safely create a DRAFT customer quotation/estimate (never deducts stock or posts ledger). Call with confirm=false first to preview, then confirm=true after user approval. Always summarize every action performed afterwards.',
                'permissions' => ['create quotations'],
                'write_draft' => true,
                'handler' => 'handleCreateQuotationDraft',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['items'],
                    'properties' => [
                        'party_id' => ['type' => 'integer', 'description' => 'Existing customer Party ID.'],
                        'party_name' => ['type' => 'string', 'description' => 'Customer name lookup if party_id omitted.'],
                        'warehouse_id' => ['type' => 'integer', 'description' => 'Optional warehouse ID.'],
                        'date' => ['type' => 'string', 'description' => 'Quotation date YYYY-MM-DD (default today).'],
                        'valid_until' => ['type' => 'string', 'description' => 'Expiry date YYYY-MM-DD.'],
                        'discount_amount' => ['type' => 'number', 'description' => 'Discount amount (default 0).'],
                        'note' => ['type' => 'string', 'description' => 'Optional notes.'],
                        'confirm' => ['type' => 'boolean', 'description' => 'Must be true to write the draft into database; false returns a dry-run preview.'],
                        'items' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'required' => ['qty'],
                                'properties' => [
                                    'product_id' => ['type' => 'integer'],
                                    'sku' => ['type' => 'string'],
                                    'qty' => ['type' => 'number'],
                                    'price' => ['type' => 'number', 'description' => 'Optional override price; defaults to customer price tier.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'get_catalog_metadata' => [
                'description' => 'List categories, brands, units, warehouses, Cash/Bank asset accounts, and optional parties with balances. Call this before creating products, POs, or payments to discover valid IDs.',
                'permissions' => ['view products', 'view categories', 'view brands', 'view payments', 'view purchase orders'],
                'write_draft' => false,
                'target' => $this->catalogTools,
                'handler' => 'handleCatalogMetadata',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'party_query' => ['type' => 'string', 'description' => 'Optional party name or phone filter.'],
                        'party_type' => ['type' => 'string', 'enum' => ['customer', 'vendor', 'both', 'cargo'], 'description' => 'Optional party type filter.'],
                    ],
                ],
            ],
            'manage_category' => [
                'description' => 'Create or update a product Category with duplicate & hierarchy validation. Call with confirm=false first to preview, then confirm=true. Report exact changes afterwards.',
                'permissions' => ['manage categories'],
                'write_draft' => true,
                'target' => $this->catalogTools,
                'handler' => 'handleManageCategory',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['action'],
                    'properties' => [
                        'action' => ['type' => 'string', 'enum' => ['create', 'update']],
                        'category_id' => ['type' => 'integer', 'description' => 'Existing category ID (for update).'],
                        'current_name' => ['type' => 'string', 'description' => 'Existing category name (for update if category_id omitted).'],
                        'name' => ['type' => 'string', 'description' => 'New or updated category name.'],
                        'parent_id' => ['type' => 'integer', 'description' => 'Optional parent category ID.'],
                        'parent_name' => ['type' => 'string', 'description' => 'Optional parent category name.'],
                        'confirm' => ['type' => 'boolean', 'description' => 'Must be true to save; false returns preview.'],
                    ],
                ],
            ],
            'manage_brand' => [
                'description' => 'Create or update a Brand with duplicate validation and active status control. Call with confirm=false first to preview, then confirm=true. Report exact changes afterwards.',
                'permissions' => ['manage brands'],
                'write_draft' => true,
                'target' => $this->catalogTools,
                'handler' => 'handleManageBrand',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['action'],
                    'properties' => [
                        'action' => ['type' => 'string', 'enum' => ['create', 'update']],
                        'brand_id' => ['type' => 'integer', 'description' => 'Existing brand ID (for update).'],
                        'current_name' => ['type' => 'string', 'description' => 'Existing brand name (for update if brand_id omitted).'],
                        'name' => ['type' => 'string', 'description' => 'New or updated brand name.'],
                        'status' => ['type' => 'boolean', 'description' => 'Active status (default true).'],
                        'confirm' => ['type' => 'boolean', 'description' => 'Must be true to save; false returns preview.'],
                    ],
                ],
            ],
            'create_product' => [
                'description' => 'Create a new Product with unique SKU/barcode, category/brand/unit validation, tiered pricing, and optional Opening Stock + double-entry Inventory accounting. Call confirm=false first, then confirm=true, and report all created details.',
                'permissions' => ['manage products'],
                'write_draft' => true,
                'target' => $this->catalogTools,
                'handler' => 'handleCreateProduct',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['name', 'sku', 'sale_price'],
                    'properties' => [
                        'name' => ['type' => 'string'],
                        'sku' => ['type' => 'string', 'description' => 'Unique product SKU.'],
                        'barcode' => ['type' => 'string', 'description' => 'Optional unique barcode.'],
                        'category_id' => ['type' => 'integer'],
                        'category_name' => ['type' => 'string', 'description' => 'Category name if category_id omitted.'],
                        'brand_id' => ['type' => 'integer'],
                        'brand_name' => ['type' => 'string', 'description' => 'Brand name if brand_id omitted.'],
                        'unit_id' => ['type' => 'integer'],
                        'unit_name' => ['type' => 'string', 'description' => 'Unit name or short_name if unit_id omitted.'],
                        'sale_price' => ['type' => 'number', 'description' => 'Required (>= 0).'],
                        'wholesale_price' => ['type' => 'number'],
                        'retail_price' => ['type' => 'number'],
                        'dealer_price' => ['type' => 'number'],
                        'alert_quantity' => ['type' => 'number', 'description' => 'Default 5.'],
                        'status' => ['type' => 'boolean', 'description' => 'Default true.'],
                        'opening_stock_qty' => ['type' => 'number', 'description' => 'Optional initial opening stock qty.'],
                        'opening_stock_warehouse_id' => ['type' => 'integer'],
                        'opening_stock_rate' => ['type' => 'number'],
                        'opening_stock_date' => ['type' => 'string', 'description' => 'YYYY-MM-DD.'],
                        'opening_stock_note' => ['type' => 'string'],
                        'confirm' => ['type' => 'boolean', 'description' => 'Must be true to create; false returns preview.'],
                    ],
                ],
            ],
            'update_product' => [
                'description' => 'Update an existing Product (name, SKU, barcode, category, brand, unit, prices, alert_quantity, status) with full validation. Call confirm=false first, then confirm=true, and report before/after changes.',
                'permissions' => ['manage products'],
                'write_draft' => true,
                'target' => $this->catalogTools,
                'handler' => 'handleUpdateProduct',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'product_id' => ['type' => 'integer', 'description' => 'Target product ID.'],
                        'sku' => ['type' => 'string', 'description' => 'Target SKU (or new SKU when product_id is passed).'],
                        'new_sku' => ['type' => 'string', 'description' => 'Optional new SKU when renaming SKU.'],
                        'new_barcode' => ['type' => 'string', 'description' => 'Optional new barcode.'],
                        'name' => ['type' => 'string'],
                        'category_id' => ['type' => 'integer'],
                        'category_name' => ['type' => 'string'],
                        'brand_id' => ['type' => 'integer'],
                        'brand_name' => ['type' => 'string'],
                        'unit_id' => ['type' => 'integer'],
                        'unit_name' => ['type' => 'string'],
                        'sale_price' => ['type' => 'number'],
                        'wholesale_price' => ['type' => 'number'],
                        'retail_price' => ['type' => 'number'],
                        'dealer_price' => ['type' => 'number'],
                        'alert_quantity' => ['type' => 'number'],
                        'status' => ['type' => 'boolean'],
                        'confirm' => ['type' => 'boolean', 'description' => 'Must be true to update; false returns preview.'],
                    ],
                ],
            ],
            'get_purchase_orders' => [
                'description' => 'List Purchase Orders with vendor, warehouse, status (pending/partial/completed), and item-level ordered vs received quantities.',
                'permissions' => ['view purchase orders', 'view purchases'],
                'write_draft' => false,
                'target' => $this->purchaseOrderTools,
                'handler' => 'handleGetPurchaseOrders',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'status' => ['type' => 'string', 'enum' => ['all', 'pending', 'partial', 'completed', 'cancelled']],
                        'party_id' => ['type' => 'integer'],
                        'vendor_name' => ['type' => 'string'],
                        'po_number' => ['type' => 'string'],
                        'warehouse_id' => ['type' => 'integer'],
                        'date_from' => ['type' => 'string'],
                        'date_to' => ['type' => 'string'],
                        'limit' => ['type' => 'integer'],
                    ],
                ],
            ],
            'create_purchase_order_draft' => [
                'description' => 'Create a validated PENDING Purchase Order for a vendor (stock and Accounts Payable update only when goods are received). Call confirm=false first, then confirm=true, and summarize PO details.',
                'permissions' => ['create purchase orders', 'create purchases'],
                'write_draft' => true,
                'target' => $this->purchaseOrderTools,
                'handler' => 'handleCreatePurchaseOrderDraft',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['items'],
                    'properties' => [
                        'party_id' => ['type' => 'integer', 'description' => 'Existing vendor Party ID.'],
                        'vendor_name' => ['type' => 'string', 'description' => 'Vendor name lookup if party_id omitted.'],
                        'warehouse_id' => ['type' => 'integer', 'description' => 'Destination warehouse ID.'],
                        'order_date' => ['type' => 'string', 'description' => 'Order date YYYY-MM-DD (default today).'],
                        'expected_delivery_date' => ['type' => 'string', 'description' => 'Expected delivery date YYYY-MM-DD.'],
                        'currency' => ['type' => 'string', 'enum' => ['PKR', 'RMB'], 'description' => 'Default PKR.'],
                        'exchange_rate' => ['type' => 'number', 'description' => 'Default 1.'],
                        'note' => ['type' => 'string', 'description' => 'Optional PO note.'],
                        'confirm' => ['type' => 'boolean', 'description' => 'Must be true to save PO; false returns dry-run preview.'],
                        'items' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'required' => ['qty'],
                                'properties' => [
                                    'product_id' => ['type' => 'integer'],
                                    'sku' => ['type' => 'string'],
                                    'qty' => ['type' => 'number'],
                                    'price' => ['type' => 'number', 'description' => 'Unit purchase price in selected currency; defaults to last stock avg cost.'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'receive_purchase_order_goods' => [
                'description' => 'Receive partial or full goods (GRN) against a pending/partial Purchase Order: creates Purchase bill, updates Stock weighted avg_cost, updates PO status, and posts Inventory/AP ledger entries. Call confirm=false first, then confirm=true, and report stock/ledger changes.',
                'permissions' => ['receive purchase orders', 'create purchases'],
                'write_draft' => true,
                'target' => $this->purchaseOrderTools,
                'handler' => 'handleReceivePurchaseOrderGoods',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'purchase_order_id' => ['type' => 'integer'],
                        'po_number' => ['type' => 'string'],
                        'warehouse_id' => ['type' => 'integer'],
                        'receiving_date' => ['type' => 'string', 'description' => 'YYYY-MM-DD (default today).'],
                        'receive_all' => ['type' => 'boolean', 'description' => 'Receive all remaining quantities on the PO.'],
                        'note' => ['type' => 'string'],
                        'confirm' => ['type' => 'boolean', 'description' => 'Must be true to post GRN; false returns preview.'],
                        'items' => [
                            'type' => 'array',
                            'items' => [
                                'type' => 'object',
                                'required' => ['receive_qty'],
                                'properties' => [
                                    'po_item_id' => ['type' => 'integer'],
                                    'product_id' => ['type' => 'integer'],
                                    'sku' => ['type' => 'string'],
                                    'receive_qty' => ['type' => 'number'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
            'get_payments' => [
                'description' => 'List recent payments (received/paid) and optionally view a party’s unpaid Sales, Purchases, and Repair Orders before creating a payment.',
                'permissions' => ['view payments'],
                'write_draft' => false,
                'target' => $this->paymentTools,
                'handler' => 'handleGetPayments',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'party_id' => ['type' => 'integer'],
                        'party_name' => ['type' => 'string'],
                        'payment_type' => ['type' => 'string', 'enum' => ['all', 'received', 'paid']],
                        'from_date' => ['type' => 'string'],
                        'to_date' => ['type' => 'string'],
                        'include_pending_invoices' => ['type' => 'boolean', 'description' => 'Include party unpaid invoices/repairs (default true when party given).'],
                        'limit' => ['type' => 'integer'],
                    ],
                ],
            ],
            'create_payment' => [
                'description' => 'Create a validated Payment (Customer Receipt, Vendor Payment, or Direct Account Entry) with double-entry Cash/Bank & Party ledger posting and FIFO/explicit invoice allocation. Call confirm=false first, then confirm=true, and report before/after balances and settled invoices.',
                'permissions' => ['create payments'],
                'write_draft' => true,
                'target' => $this->paymentTools,
                'handler' => 'handleCreatePayment',
                'inputSchema' => [
                    'type' => 'object',
                    'required' => ['payment_type', 'amount'],
                    'properties' => [
                        'is_direct_payment' => ['type' => 'boolean', 'description' => 'True for non-party direct Cash/Bank entry; false (default) for Party payment.'],
                        'party_id' => ['type' => 'integer'],
                        'party_name' => ['type' => 'string'],
                        'from_account_id' => ['type' => 'integer', 'description' => 'Cash/Bank ChartOfAccount ID.'],
                        'from_account_name' => ['type' => 'string', 'description' => 'Cash/Bank account name if ID omitted.'],
                        'warehouse_id' => ['type' => 'integer'],
                        'payment_type' => ['type' => 'string', 'enum' => ['received', 'paid']],
                        'amount' => ['type' => 'number', 'description' => 'Must be >= 0.01.'],
                        'date' => ['type' => 'string', 'description' => 'YYYY-MM-DD (cannot be future date; defaults to today).'],
                        'auto_allocate_fifo' => ['type' => 'boolean', 'description' => 'Automatically settle unpaid invoices FIFO (default true).'],
                        'note' => ['type' => 'string'],
                        'confirm' => ['type' => 'boolean', 'description' => 'Must be true to record payment; false returns preview with before/after balances.'],
                        'allocations' => [
                            'type' => 'array',
                            'description' => 'Optional explicit invoice allocations.',
                            'items' => [
                                'type' => 'object',
                                'required' => ['type', 'id', 'amount'],
                                'properties' => [
                                    'type' => ['type' => 'string', 'enum' => ['sale', 'purchase', 'repair']],
                                    'id' => ['type' => 'integer'],
                                    'amount' => ['type' => 'number'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    protected function userHasAnyPermission(User $user, array $permissions): bool
    {
        if ($user->hasRole('Super Admin')) {
            return true;
        }
        return $user->hasAnyPermission($permissions);
    }

    protected function resolveWarehouseId(?int $requestedWarehouseId, User $user): int
    {
        return $this->support->resolveWarehouseId($requestedWarehouseId, $user);
    }

    protected function currency(): string
    {
        return $this->support->currency();
    }

    // -------------------------------------------------------------------------
    // Tool Handlers
    // -------------------------------------------------------------------------

    protected function handleBusinessSummary(array $args, User $user): array
    {
        $anchor = !empty($args['date']) ? Carbon::parse($args['date']) : Carbon::today();
        $today = $anchor->toDateString();
        $startOfMonth = $anchor->copy()->startOfMonth()->toDateString();
        $startOfYear = $anchor->copy()->startOfYear()->toDateString();
        $warehouseFilter = $user->warehouse_id;

        $salesScope = fn($q) => $warehouseFilter ? $q->where('warehouse_id', $warehouseFilter) : $q;

        $todaySales = $salesScope(Sale::whereDate('date', $today))->get();
        $monthSales = (float) $salesScope(Sale::whereBetween('date', [$startOfMonth, $today]))->sum('total_amount');
        $yearSales = (float) $salesScope(Sale::whereBetween('date', [$startOfYear, $today]))->sum('total_amount');

        $todayPurchases = (float) $salesScope(Purchase::whereDate('date', $today))->sum('total_amount');
        $monthPurchases = (float) $salesScope(Purchase::whereBetween('date', [$startOfMonth, $today]))->sum('total_amount');

        $todayExpenses = (float) Expense::whereDate('date', $today)->sum('amount');
        $monthExpenses = (float) Expense::whereBetween('date', [$startOfMonth, $today])->sum('amount');

        $todayReceived = (float) Payment::where('payment_type', 'received')->whereDate('date', $today)->sum('amount');
        $todayPaid = (float) Payment::where('payment_type', 'paid')->whereDate('date', $today)->sum('amount');

        $totalReceivables = 0.0;
        $totalPayables = 0.0;
        foreach (Party::where('status', true)->get() as $party) {
            $bal = (float) $party->getCurrentBalance();
            if ($bal > 0) {
                $totalReceivables += $bal;
            } elseif ($bal < 0) {
                $totalPayables += abs($bal);
            }
        }

        $cashAccounts = ChartOfAccount::where('type', 'Asset')
            ->whereNotIn('name', ['Inventory', 'Accounts Receivable'])
            ->where('status', true)
            ->get()
            ->map(fn($acc) => ['id' => $acc->id, 'name' => $acc->name, 'balance' => round((float) $acc->getBalance(), 2)])
            ->values();

        return [
            'currency' => $this->currency(),
            'anchor_date' => $today,
            'warehouse_scope_id' => $warehouseFilter,
            'today' => [
                'sales_count' => $todaySales->count(),
                'sales_total' => round((float) $todaySales->sum('total_amount'), 2),
                'sales_paid' => round((float) $todaySales->sum('paid_amount'), 2),
                'purchases_total' => round($todayPurchases, 2),
                'expenses_total' => round($todayExpenses, 2),
                'payments_received' => round($todayReceived, 2),
                'payments_paid' => round($todayPaid, 2),
            ],
            'month_to_date' => [
                'sales_total' => round($monthSales, 2),
                'purchases_total' => round($monthPurchases, 2),
                'expenses_total' => round($monthExpenses, 2),
            ],
            'year_to_date' => [
                'sales_total' => round($yearSales, 2),
            ],
            'balances' => [
                'total_receivables' => round($totalReceivables, 2),
                'total_payables' => round($totalPayables, 2),
                'cash_and_bank_accounts' => $cashAccounts,
                'pending_received_cheques' => Cheque::where('type', 'received')->whereIn('status', ['registered', 'deposited'])->count(),
                'pending_issued_cheques' => Cheque::where('type', 'issued')->where('status', 'registered')->count(),
            ],
            'repairs_open' => RepairOrder::whereIn('status', ['pending', 'in_progress', 'partially_completed'])->count(),
        ];
    }

    protected function handleSearchProducts(array $args, User $user): array
    {
        $queryStr = trim((string) ($args['query'] ?? ''));
        $limit = min(50, max(1, (int) ($args['limit'] ?? 20)));
        $onlyInStock = (bool) ($args['only_in_stock'] ?? false);
        $whId = $user->warehouse_id ?: (!empty($args['warehouse_id']) ? (int) $args['warehouse_id'] : null);

        $query = Product::with(['category', 'brand', 'unit', 'stocks.warehouse'])
            ->where('status', 1);

        if ($queryStr !== '') {
            $query->where(function ($q) use ($queryStr) {
                $q->where('name', 'like', "%{$queryStr}%")
                  ->orWhere('sku', 'like', "%{$queryStr}%")
                  ->orWhere('barcode', 'like', "%{$queryStr}%");
            });
        }

        $items = $query->orderBy('name')->limit($onlyInStock ? $limit * 3 : $limit)->get();

        $results = [];
        foreach ($items as $p) {
            $stockQty = $p->getCurrentStock($whId);
            if ($onlyInStock && $stockQty <= 0) {
                continue;
            }

            $stocksByWh = $p->stocks
                ->filter(fn($s) => !$whId || $s->warehouse_id == $whId)
                ->map(fn($s) => [
                    'warehouse_id' => $s->warehouse_id,
                    'warehouse_name' => $s->warehouse->name ?? 'Warehouse',
                    'qty' => (float) $s->qty,
                    'avg_cost' => (float) $s->avg_cost,
                ])->values();

            $results[] = [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'barcode' => $p->barcode,
                'category' => $p->category->name ?? null,
                'brand' => $p->brand->name ?? null,
                'unit' => $p->unit->short_name ?? 'pc',
                'sale_price' => (float) $p->sale_price,
                'wholesale_price' => (float) ($p->wholesale_price ?? $p->sale_price),
                'retail_price' => (float) ($p->retail_price ?? $p->sale_price),
                'dealer_price' => (float) ($p->dealer_price ?? $p->sale_price),
                'alert_quantity' => (float) $p->alert_quantity,
                'total_stock' => round($stockQty, 2),
                'warehouse_stocks' => $stocksByWh,
            ];

            if (count($results) >= $limit) {
                break;
            }
        }

        return [
            'currency' => $this->currency(),
            'warehouse_filter_id' => $whId,
            'count' => count($results),
            'products' => $results,
        ];
    }

    protected function handleLowStockAlerts(array $args, User $user): array
    {
        $limit = min(100, max(1, (int) ($args['limit'] ?? 25)));
        $whId = $user->warehouse_id ?: (!empty($args['warehouse_id']) ? (int) $args['warehouse_id'] : null);

        $products = Product::with(['stocks', 'unit', 'brand'])->where('status', 1)->get();
        $alerts = [];

        foreach ($products as $p) {
            $qty = $p->getCurrentStock($whId);
            $alert = (float) ($p->alert_quantity ?? 5);
            if ($qty <= $alert) {
                $avgCost = (float) ($p->stocks->avg('avg_cost') ?? 0);
                $shortfall = max(1, $alert - $qty);
                $alerts[] = [
                    'product_id' => $p->id,
                    'name' => $p->name,
                    'sku' => $p->sku,
                    'brand' => $p->brand->name ?? null,
                    'unit' => $p->unit->short_name ?? 'pc',
                    'current_stock' => round($qty, 2),
                    'alert_quantity' => $alert,
                    'shortfall' => round($shortfall, 2),
                    'avg_cost' => round($avgCost, 2),
                    'est_restock_cost' => round($shortfall * $avgCost, 2),
                    'severity' => $qty <= 0 ? 'OUT_OF_STOCK' : 'LOW_STOCK',
                ];
            }
        }

        usort($alerts, fn($a, $b) => $a['current_stock'] <=> $b['current_stock']);
        $alerts = array_slice($alerts, 0, $limit);

        return [
            'currency' => $this->currency(),
            'warehouse_filter_id' => $whId,
            'count' => count($alerts),
            'alerts' => $alerts,
        ];
    }

    protected function handlePartyLedger(array $args, User $user): array
    {
        $limit = min(50, max(1, (int) ($args['limit'] ?? 15)));
        $party = null;

        if (!empty($args['party_id'])) {
            $party = Party::find((int) $args['party_id']);
        } elseif (!empty($args['query'])) {
            $q = trim((string) $args['query']);
            $matches = Party::where('status', true)
                ->where(fn($w) => $w->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
                ->limit(10)
                ->get();

            if ($matches->count() === 1) {
                $party = $matches->first();
            } elseif ($matches->count() > 1) {
                return [
                    'multiple_matches' => true,
                    'message' => 'Multiple parties matched your query. Pass an exact party_id to inspect the full ledger.',
                    'matches' => $matches->map(fn($m) => [
                        'id' => $m->id,
                        'name' => $m->name,
                        'type' => $m->type,
                        'phone' => $m->phone,
                        'current_balance' => round((float) $m->getCurrentBalance(), 2),
                    ])->values(),
                ];
            }
        }

        if (!$party) {
            return ['found' => false, 'message' => 'No matching party found.'];
        }

        $balance = (float) $party->getCurrentBalance();
        $entries = LedgerEntry::where('party_id', $party->id)
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->map(fn($e) => [
                'id' => $e->id,
                'date' => $e->date,
                'reference_type' => $e->reference_type,
                'reference_id' => $e->reference_id,
                'debit' => (float) $e->debit,
                'credit' => (float) $e->credit,
                'note' => $e->note,
            ])->values();

        return [
            'found' => true,
            'currency' => $this->currency(),
            'party' => [
                'id' => $party->id,
                'name' => $party->name,
                'type' => $party->type,
                'phone' => $party->phone,
                'address' => $party->address,
                'price_tier' => $party->price_tier ?? 'wholesale',
                'current_balance' => round($balance, 2),
                'balance_direction' => $balance >= 0 ? 'Receivable (Dr)' : 'Payable / Advance (Cr)',
                'credit_limit' => (float) ($party->credit_limit ?? 0),
                'remaining_credit' => $party->getRemainingCredit(),
                'credit_days' => (int) ($party->credit_days ?? 0),
                'has_overdue_invoices' => $party->hasOverdueInvoices(),
            ],
            'recent_ledger_entries' => $entries,
        ];
    }

    protected function handleOverdueCustomers(array $args, User $user): array
    {
        $minBalance = (float) ($args['min_balance'] ?? 1);
        $onlyOverdue = (bool) ($args['only_overdue'] ?? false);
        $limit = min(50, max(1, (int) ($args['limit'] ?? 20)));
        $curr = $this->currency();

        $list = [];
        foreach (Party::whereIn('type', ['customer', 'both'])->where('status', true)->get() as $cust) {
            $bal = (float) $cust->getCurrentBalance();
            if ($bal < $minBalance) {
                continue;
            }
            $isOverdue = $cust->hasOverdueInvoices();
            if ($onlyOverdue && !$isOverdue) {
                continue;
            }

            $list[] = [
                'party_id' => $cust->id,
                'name' => $cust->name,
                'phone' => $cust->phone,
                'balance' => round($bal, 2),
                'credit_limit' => (float) ($cust->credit_limit ?? 0),
                'credit_days' => (int) ($cust->credit_days ?? 0),
                'is_overdue' => $isOverdue,
                'suggested_reminder' => "Assalam-o-Alaikum {$cust->name}, aap ka baaqi balance {$curr} " . number_format($bal, 2) . " pending hai. Barah-e-karam payment clear kar dein. Shukriya!",
            ];
        }

        usort($list, fn($a, $b) => $b['balance'] <=> $a['balance']);
        return [
            'currency' => $curr,
            'count' => min(count($list), $limit),
            'customers' => array_slice($list, 0, $limit),
        ];
    }

    protected function handleRecentInvoices(array $args, User $user): array
    {
        $type = ($args['type'] ?? 'sale') === 'purchase' ? 'purchase' : 'sale';
        $status = $args['status'] ?? 'all';
        $limit = min(50, max(1, (int) ($args['limit'] ?? 20)));

        $model = $type === 'purchase' ? Purchase::query() : Sale::query();
        $model->with(['party', 'warehouse']);

        if ($user->warehouse_id) {
            $model->where('warehouse_id', $user->warehouse_id);
        }
        if (!empty($args['party_query'])) {
            $pq = trim((string) $args['party_query']);
            $model->whereHas('party', fn($q) => $q->where('name', 'like', "%{$pq}%"));
        }
        if (!empty($args['from_date'])) {
            $model->whereDate('date', '>=', $args['from_date']);
        }
        if (!empty($args['to_date'])) {
            $model->whereDate('date', '<=', $args['to_date']);
        }

        if ($status === 'paid') {
            $model->whereRaw('paid_amount >= total_amount');
        } elseif ($status === 'partial') {
            $model->where('paid_amount', '>', 0)->whereRaw('paid_amount < total_amount');
        } elseif ($status === 'unpaid') {
            $model->where('paid_amount', '<=', 0);
        }

        $rows = $model->orderByDesc('date')->orderByDesc('id')->limit($limit)->get()->map(function ($inv) {
            $due = max(0, (float) $inv->total_amount - (float) $inv->paid_amount);
            return [
                'id' => $inv->id,
                'date' => $inv->date,
                'party_id' => $inv->party_id,
                'party_name' => $inv->party->name ?? 'N/A',
                'warehouse' => $inv->warehouse->name ?? 'N/A',
                'total_amount' => (float) $inv->total_amount,
                'paid_amount' => (float) $inv->paid_amount,
                'balance_due' => round($due, 2),
                'status' => $due <= 0.01 ? 'paid' : ((float) $inv->paid_amount > 0 ? 'partial' : 'unpaid'),
                'note' => $inv->note,
            ];
        })->values();

        return [
            'currency' => $this->currency(),
            'type' => $type,
            'count' => $rows->count(),
            'invoices' => $rows,
        ];
    }

    protected function handleRepairOrders(array $args, User $user): array
    {
        $limit = min(50, max(1, (int) ($args['limit'] ?? 20)));
        $query = RepairOrder::with('customer');

        if (!empty($args['status'])) {
            $query->where('status', $args['status']);
        }
        if (!empty($args['query'])) {
            $q = trim((string) $args['query']);
            $query->where(function ($w) use ($q) {
                $w->where('order_no', 'like', "%{$q}%")
                  ->orWhere('customer_name', 'like', "%{$q}%")
                  ->orWhere('customer_phone', 'like', "%{$q}%");
            });
        }

        $orders = $query->orderByDesc('id')->limit($limit)->get()->map(fn($r) => [
            'id' => $r->id,
            'order_no' => $r->order_no,
            'customer_name' => $r->customer_name ?? $r->customer?->name,
            'customer_phone' => $r->customer_phone ?? $r->customer?->phone,
            'status' => $r->status,
            'total_devices' => $r->total_devices,
            'total_amount' => (float) $r->total_amount,
            'advance_amount' => (float) $r->advance_amount,
            'balance_amount' => (float) $r->balance_amount,
            'received_date' => $r->received_date?->toDateString(),
            'expected_delivery_date' => $r->expected_delivery_date?->toDateString(),
        ])->values();

        return [
            'currency' => $this->currency(),
            'count' => $orders->count(),
            'repairs' => $orders,
        ];
    }

    protected function handleFinancialReport(array $args, User $user): array
    {
        $from = !empty($args['from_date']) ? $args['from_date'] : Carbon::now()->startOfMonth()->toDateString();
        $to = !empty($args['to_date']) ? $args['to_date'] : Carbon::today()->toDateString();

        $sales = (float) Sale::whereBetween('date', [$from, $to])->sum('total_amount');
        $purchases = (float) Purchase::whereBetween('date', [$from, $to])->sum('total_amount');
        $expenses = (float) Expense::whereBetween('date', [$from, $to])->sum('amount');

        $expenseBreakdown = Expense::join('expense_categories', 'expenses.expense_category_id', '=', 'expense_categories.id')
            ->whereBetween('expenses.date', [$from, $to])
            ->select('expense_categories.name', DB::raw('SUM(expenses.amount) as total'))
            ->groupBy('expense_categories.name')
            ->orderByDesc('total')
            ->get();

        $accounts = ChartOfAccount::where('status', true)->get()->map(fn($a) => [
            'id' => $a->id,
            'name' => $a->name,
            'type' => $a->type,
            'balance' => round((float) $a->getBalance(), 2),
        ])->values();

        return [
            'currency' => $this->currency(),
            'period' => ['from_date' => $from, 'to_date' => $to],
            'summary' => [
                'sales_total' => round($sales, 2),
                'purchases_total' => round($purchases, 2),
                'expenses_total' => round($expenses, 2),
                'estimated_gross_margin' => round($sales - $purchases, 2),
                'estimated_net' => round($sales - $purchases - $expenses, 2),
            ],
            'expense_breakdown' => $expenseBreakdown,
            'chart_of_accounts' => $accounts,
        ];
    }

    protected function handleCreateQuotationDraft(array $args, User $user): array
    {
        $this->support->validateArgs($args, [
            'party_id' => 'nullable|integer|exists:parties,id',
            'party_name' => 'nullable|string|max:255',
            'warehouse_id' => 'nullable|integer|exists:warehouses,id',
            'date' => 'nullable|date|after_or_equal:2020-01-01|before_or_equal:today',
            'valid_until' => 'nullable|date',
            'discount_amount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string|max:500',
            'confirm' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|integer|exists:products,id',
            'items.*.sku' => 'nullable|string|max:255',
            'items.*.barcode' => 'nullable|string|max:255',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.price' => 'nullable|numeric|min:0',
        ]);

        $party = $this->support->resolveParty($args, ['customer', 'both'], 'party_name');
        $warehouseId = $this->resolveWarehouseId(isset($args['warehouse_id']) ? (int) $args['warehouse_id'] : null, $user);
        $warehouseName = Warehouse::find($warehouseId)?->name ?? "#{$warehouseId}";
        $date = !empty($args['date']) ? Carbon::parse($args['date'])->toDateString() : now()->toDateString();
        $validUntil = !empty($args['valid_until']) ? Carbon::parse($args['valid_until'])->toDateString() : null;
        $discount = max(0, (float) ($args['discount_amount'] ?? 0));
        $confirm = (bool) ($args['confirm'] ?? false);

        $resolvedItems = [];
        $subtotal = 0.0;
        foreach ($args['items'] as $raw) {
            $product = $this->support->resolveProductItem($raw);
            $qty = (float) $raw['qty'];
            $price = (isset($raw['price']) && is_numeric($raw['price']) && (float) $raw['price'] >= 0)
                ? (float) $raw['price']
                : $product->getPriceForTier($party->price_tier ?? 'wholesale');
            $lineTotal = round($qty * $price, 2);
            $subtotal += $lineTotal;

            $resolvedItems[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'qty' => $qty,
                'price' => $price,
                'total' => $lineTotal,
            ];
        }

        $total = max(0, round($subtotal - $discount, 2));
        $cur = $this->currency();

        if (!$confirm) {
            return $this->support->previewResponse(
                'create_quotation_draft',
                "Create draft quotation for '{$party->name}' totaling {$cur} {$total} (" . count($resolvedItems) . ' item(s))',
                [
                    'party' => ['id' => $party->id, 'name' => $party->name],
                    'warehouse_id' => $warehouseId,
                    'warehouse_name' => $warehouseName,
                    'date' => $date,
                    'valid_until' => $validUntil,
                    'items' => $resolvedItems,
                    'subtotal' => round($subtotal, 2),
                    'discount_amount' => $discount,
                    'total_amount' => $total,
                ]
            );
        }

        $quotation = DB::transaction(function () use ($party, $warehouseId, $date, $validUntil, $total, $discount, $args, $resolvedItems) {
            $q = Quotation::create([
                'party_id' => $party->id,
                'warehouse_id' => $warehouseId,
                'date' => $date,
                'valid_until' => $validUntil,
                'total_amount' => $total,
                'discount_amount' => $discount,
                'status' => 'draft',
                'note' => trim((string) ($args['note'] ?? '') . ' [Created via MCP Draft]'),
            ]);

            foreach ($resolvedItems as $item) {
                QuotationItem::create([
                    'quotation_id' => $q->id,
                    'product_id' => $item['product_id'],
                    'qty' => $item['qty'],
                    'price' => $item['price'],
                    'total' => $item['total'],
                ]);
            }

            return $q;
        });

        $this->support->recordDomainActivity($user, 'Created Quotation Draft (MCP)', 'Quotations', $quotation->id, null, $quotation->toArray());

        return $this->support->committedResponse(
            "Draft Quotation #{$quotation->id} created for {$party->name}.",
            [
                "Created Draft Quotation #{$quotation->id} for customer '{$party->name}' (#{$party->id})",
                "Warehouse: '{$warehouseName}' | Date: {$date} | Total: {$cur} {$total} (Discount: {$cur} {$discount})",
                'Added ' . count($resolvedItems) . ' line item(s); no stock or ledger entries affected (draft status).',
                'Recorded audit log entry in Quotations module.',
            ],
            [
                'quotation_id' => $quotation->id,
                'quotation_status' => $quotation->status,
                'total_amount' => (float) $quotation->total_amount,
                'view_url' => route('quotations.show', $quotation),
            ]
        );
    }
}

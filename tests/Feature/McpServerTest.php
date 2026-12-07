<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ChartOfAccount;
use App\Models\LedgerEntry;
use App\Models\McpToken;
use App\Models\OpeningStock;
use App\Models\Party;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class McpServerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Warehouse $warehouseA;
    protected Warehouse $warehouseB;
    protected Party $customer;
    protected Party $vendor;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'view sales', 'view purchases', 'create purchases', 'view products', 'manage products',
            'view categories', 'manage categories', 'view brands', 'manage brands', 'view stock alert',
            'view parties', 'view party ledger', 'view account ledger', 'view profit loss',
            'view balance sheet', 'view repairs', 'create quotations',
            'view purchase orders', 'create purchase orders', 'receive purchase orders',
            'view payments', 'create payments',
            'manage settings', 'manage users', 'access ai assistant',
        ] as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        $role = Role::firstOrCreate(['name' => 'Super Admin']);
        $role->syncPermissions(Permission::all());

        $this->admin = User::factory()->create();
        $this->admin->assignRole($role);

        $this->warehouseA = Warehouse::create(['name' => 'Main Hub', 'status' => true]);
        $this->warehouseB = Warehouse::create(['name' => 'Branch East', 'status' => true]);

        $cat = Category::create(['name' => 'Chargers']);
        $brand = Brand::create(['name' => 'Anker', 'status' => true]);
        $unit = Unit::create(['name' => 'Piece', 'short_name' => 'pc']);

        $this->product = Product::create([
            'name' => 'GaN 65W Fast Charger',
            'sku' => 'ANK-65W',
            'barcode' => '690011223344',
            'category_id' => $cat->id,
            'brand_id' => $brand->id,
            'unit_id' => $unit->id,
            'sale_price' => 4500,
            'wholesale_price' => 3800,
            'retail_price' => 4500,
            'dealer_price' => 3600,
            'alert_quantity' => 10,
            'status' => true,
        ]);

        Stock::create(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouseA->id, 'qty' => 4, 'avg_cost' => 3000]);
        Stock::create(['product_id' => $this->product->id, 'warehouse_id' => $this->warehouseB->id, 'qty' => 20, 'avg_cost' => 3000]);

        $this->customer = Party::create([
            'name' => 'Ali Mobile Store',
            'type' => 'customer',
            'price_tier' => 'wholesale',
            'phone' => '03001112233',
            'opening_balance' => 25000,
            'balance_type' => 'debit',
            'credit_limit' => 100000,
            'credit_days' => 15,
            'status' => true,
        ]);

        $this->vendor = Party::create([
            'name' => 'Shenzhen Direct Imports',
            'type' => 'vendor',
            'phone' => '03219998877',
            'opening_balance' => 10000,
            'balance_type' => 'credit',
            'status' => true,
        ]);

        ChartOfAccount::firstOrCreate(['name' => 'Cash in Hand'], ['type' => 'Asset', 'status' => true]);

        Sale::create([
            'party_id' => $this->customer->id,
            'warehouse_id' => $this->warehouseA->id,
            'date' => now()->subDays(30)->toDateString(),
            'total_amount' => 15000,
            'discount_amount' => 0,
            'paid_amount' => 5000,
        ]);

        Setting::create([
            'company_name' => 'Invenco Test Wholesale',
            'currency_symbol' => 'Rs',
            'shop_warehouse_id' => $this->warehouseA->id,
        ]);
    }

    protected function makeToken(User $user, string $mode = 'readonly', bool $active = true): string
    {
        $pair = McpToken::generateTokenPair();
        McpToken::create([
            'user_id' => $user->id,
            'name' => 'Test Token',
            'token_prefix' => $pair['prefix'],
            'token_hash' => $pair['hash'],
            'mode' => $mode,
            'is_active' => $active,
        ]);
        return $pair['plain'];
    }

    public function test_mcp_rejects_missing_or_paused_tokens(): void
    {
        $this->postJson(route('mcp.endpoint'), ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize'])
            ->assertUnauthorized();

        $paused = $this->makeToken($this->admin, 'readonly', false);
        $this->withToken($paused)
            ->postJson(route('mcp.endpoint'), ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize'])
            ->assertUnauthorized();
    }

    public function test_initialize_and_tools_list_respect_token_mode(): void
    {
        $readonlyPlain = $this->makeToken($this->admin, 'readonly');

        $initRes = $this->withToken($readonlyPlain)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'initialize',
        ]);
        $initRes->assertOk()->assertJsonPath('result.serverInfo.name', 'invenco-wholesaler-mcp');

        $listRes = $this->withToken($readonlyPlain)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
        ]);
        $listRes->assertOk();
        $toolNames = collect($listRes->json('result.tools'))->pluck('name')->all();
        $this->assertContains('get_business_summary', $toolNames);
        $this->assertContains('search_products', $toolNames);
        $this->assertNotContains('create_quotation_draft', $toolNames);
        $this->assertNotContains('create_purchase_order_draft', $toolNames);
        $this->assertNotContains('create_product', $toolNames);
        $this->assertNotContains('create_payment', $toolNames);
        $this->assertContains('get_catalog_metadata', $toolNames);
        $this->assertContains('get_purchase_orders', $toolNames);
        $this->assertContains('get_payments', $toolNames);

        // Read-only token must fail if attempting write tools directly
        foreach (['create_quotation_draft', 'manage_category', 'create_product', 'create_payment', 'receive_purchase_order_goods'] as $writeTool) {
            $blockedCall = $this->withToken($readonlyPlain)->postJson(route('mcp.endpoint'), [
                'jsonrpc' => '2.0',
                'id' => 3,
                'method' => 'tools/call',
                'params' => [
                    'name' => $writeTool,
                    'arguments' => [],
                ],
            ]);
            $blockedCall->assertOk()->assertJsonPath('result.isError', true);
        }
    }

    public function test_read_tools_return_accurate_data_and_log_activity(): void
    {
        $token = $this->makeToken($this->admin, 'readonly');

        // 1. Search products
        $searchRes = $this->withToken($token)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 10,
            'method' => 'tools/call',
            'params' => ['name' => 'search_products', 'arguments' => ['query' => '65W']],
        ]);
        $searchRes->assertOk()->assertJsonPath('result.isError', false);
        $searchData = json_decode($searchRes->json('result.content.0.text'), true);
        $this->assertEquals(1, $searchData['count']);
        $this->assertEquals(24, $searchData['products'][0]['total_stock']);

        // 2. Low stock alert filtered to Warehouse A (qty=4 <= alert 10)
        $lowRes = $this->withToken($token)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 11,
            'method' => 'tools/call',
            'params' => ['name' => 'get_low_stock_alerts', 'arguments' => ['warehouse_id' => $this->warehouseA->id]],
        ]);
        $lowData = json_decode($lowRes->json('result.content.0.text'), true);
        $this->assertEquals(1, $lowData['count']);
        $this->assertEquals('LOW_STOCK', $lowData['alerts'][0]['severity']);

        // 3. Overdue customers
        $overRes = $this->withToken($token)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 12,
            'method' => 'tools/call',
            'params' => ['name' => 'get_overdue_customers', 'arguments' => ['only_overdue' => true]],
        ]);
        $overData = json_decode($overRes->json('result.content.0.text'), true);
        $this->assertEquals(1, $overData['count']);
        $this->assertEquals('Ali Mobile Store', $overData['customers'][0]['name']);

        // Audit log must capture MCP tool calls
        $this->assertTrue(ActivityLog::where('module', 'MCP Connector')->where('activity', 'MCP Tool: search_products')->exists());
    }

    public function test_warehouse_locked_user_only_sees_assigned_warehouse_stock(): void
    {
        $lockedUser = User::factory()->create(['warehouse_id' => $this->warehouseA->id]);
        $lockedUser->givePermissionTo(['view products']);
        $token = $this->makeToken($lockedUser, 'readonly');

        $res = $this->withToken($token)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 20,
            'method' => 'tools/call',
            'params' => [
                'name' => 'search_products',
                'arguments' => ['query' => 'ANK-65W', 'warehouse_id' => $this->warehouseB->id],
            ],
        ]);
        $data = json_decode($res->json('result.content.0.text'), true);
        $this->assertEquals($this->warehouseA->id, $data['warehouse_filter_id']);
        $this->assertEquals(4, $data['products'][0]['total_stock']);
    }

    public function test_draft_write_tools_require_confirmation_and_create_drafts_safely(): void
    {
        $token = $this->makeToken($this->admin, 'readwrite_draft');

        // Step 1: Preview Quotation (confirm=false) -> nothing written
        $previewRes = $this->withToken($token)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 30,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_quotation_draft',
                'arguments' => [
                    'party_name' => 'Ali Mobile',
                    'confirm' => false,
                    'items' => [['sku' => 'ANK-65W', 'qty' => 5]],
                ],
            ],
        ]);
        $previewData = json_decode($previewRes->json('result.content.0.text'), true);
        $this->assertEquals('preview_required', $previewData['status']);
        $this->assertEquals(0, Quotation::count());
        // Uses wholesale tier price 3800 * 5 = 19000
        $this->assertEquals(19000, $previewData['preview']['total_amount']);

        // Step 2: Confirm Quotation (confirm=true)
        $confirmRes = $this->withToken($token)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 31,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_quotation_draft',
                'arguments' => [
                    'party_id' => $this->customer->id,
                    'confirm' => true,
                    'items' => [['product_id' => $this->product->id, 'qty' => 5]],
                ],
            ],
        ]);
        $confirmData = json_decode($confirmRes->json('result.content.0.text'), true);
        $this->assertEquals('completed', $confirmData['status']);
        $this->assertNotEmpty($confirmData['what_was_done']);
        $this->assertEquals(1, Quotation::count());
        $this->assertEquals('draft', Quotation::first()->status);

        // Step 3: Confirm Purchase Order Draft
        $poRes = $this->withToken($token)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 32,
            'method' => 'tools/call',
            'params' => [
                'name' => 'create_purchase_order_draft',
                'arguments' => [
                    'vendor_name' => 'Shenzhen',
                    'confirm' => true,
                    'items' => [['sku' => 'ANK-65W', 'qty' => 10, 'price' => 2950]],
                ],
            ],
        ]);
        $poData = json_decode($poRes->json('result.content.0.text'), true);
        $this->assertEquals('completed', $poData['status']);
        $this->assertNotEmpty($poData['what_was_done']);
        $this->assertEquals(1, PurchaseOrder::count());
        $this->assertEquals(29500, $poData['total_amount']);
        // Stock must remain unchanged (24 total across both warehouses)
        $this->assertEquals(24, $this->product->getCurrentStock());
    }

    public function test_openapi_schema_and_rest_tool_endpoint_work_for_chatgpt_actions(): void
    {
        $this->getJson(route('mcp.openapi'))
            ->assertOk()
            ->assertJsonPath('openapi', '3.1.0')
            ->assertJsonStructure(['paths' => ['/mcp/tools/get_business_summary', '/mcp/tools/search_products']]);

        $token = $this->makeToken($this->admin, 'readonly');
        $this->withToken($token)
            ->postJson(route('mcp.tool-rest', ['tool' => 'get_business_summary']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('tool', 'get_business_summary');
    }

    public function test_mcp_token_web_management_ui_works(): void
    {
        $this->actingAs($this->admin)->get(route('mcp-tokens.index'))->assertOk()->assertSee('MCP / External AI Connectors');

        $createRes = $this->actingAs($this->admin)->post(route('mcp-tokens.store'), [
            'name' => 'Claude MacBook',
            'mode' => 'readonly',
            'expires_days' => 90,
        ]);
        $createRes->assertRedirect(route('mcp-tokens.index'));
        $createRes->assertSessionHas('plain_mcp_token');
        $this->assertDatabaseHas('mcp_tokens', ['name' => 'Claude MacBook', 'mode' => 'readonly']);

        $tok = McpToken::where('name', 'Claude MacBook')->firstOrFail();
        $this->actingAs($this->admin)->patch(route('mcp-tokens.toggle', $tok))->assertRedirect();
        $this->assertFalse($tok->fresh()->is_active);

        $this->actingAs($this->admin)->delete(route('mcp-tokens.destroy', $tok))->assertRedirect();
        $this->assertDatabaseMissing('mcp_tokens', ['id' => $tok->id]);
    }

    protected function callMcpTool(string $token, string $tool, array $arguments = []): array
    {
        $res = $this->withToken($token)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 99,
            'method' => 'tools/call',
            'params' => [
                'name' => $tool,
                'arguments' => $arguments,
            ],
        ]);
        $res->assertOk();

        return [
            'isError' => (bool) $res->json('result.isError'),
            'data' => json_decode($res->json('result.content.0.text'), true),
        ];
    }

    public function test_manage_category_and_brand_with_validation_and_reporting(): void
    {
        $token = $this->makeToken($this->admin, 'readwrite_draft');

        $meta = $this->callMcpTool($token, 'get_catalog_metadata');
        $this->assertFalse($meta['isError']);
        $this->assertNotEmpty($meta['data']['categories']);
        $this->assertNotEmpty($meta['data']['brands']);
        $this->assertNotEmpty($meta['data']['cash_and_bank_accounts']);

        // Duplicate category must fail validation
        $dupCat = $this->callMcpTool($token, 'manage_category', [
            'action' => 'create',
            'name' => 'chargers',
            'confirm' => true,
        ]);
        $this->assertTrue($dupCat['isError']);

        // Preview then Create Category
        $prevCat = $this->callMcpTool($token, 'manage_category', [
            'action' => 'create',
            'name' => 'Power Banks',
            'confirm' => false,
        ]);
        $this->assertEquals('preview_required', $prevCat['data']['status']);
        $this->assertDatabaseMissing('categories', ['name' => 'Power Banks']);

        $newCat = $this->callMcpTool($token, 'manage_category', [
            'action' => 'create',
            'name' => 'Power Banks',
            'confirm' => true,
        ]);
        $this->assertEquals('completed', $newCat['data']['status']);
        $this->assertNotEmpty($newCat['data']['what_was_done']);
        $catId = $newCat['data']['category']['id'];

        // Update Category
        $updCat = $this->callMcpTool($token, 'manage_category', [
            'action' => 'update',
            'category_id' => $catId,
            'name' => 'Fast Power Banks',
            'confirm' => true,
        ]);
        $this->assertEquals('completed', $updCat['data']['status']);
        $this->assertEquals('Power Banks', $updCat['data']['changes']['name']['before']);
        $this->assertEquals('Fast Power Banks', $updCat['data']['changes']['name']['after']);

        // Create & Update Brand + duplicate validation
        $newBrand = $this->callMcpTool($token, 'manage_brand', [
            'action' => 'create',
            'name' => 'Ugreen',
            'confirm' => true,
        ]);
        $this->assertEquals('completed', $newBrand['data']['status']);
        $brandId = $newBrand['data']['brand']['id'];

        $dupBrand = $this->callMcpTool($token, 'manage_brand', [
            'action' => 'create',
            'name' => 'ugreen',
            'confirm' => true,
        ]);
        $this->assertTrue($dupBrand['isError']);

        $updBrand = $this->callMcpTool($token, 'manage_brand', [
            'action' => 'update',
            'brand_id' => $brandId,
            'status' => false,
            'confirm' => true,
        ]);
        $this->assertEquals('completed', $updBrand['data']['status']);
        $this->assertFalse((bool) Brand::find($brandId)->status);
    }

    public function test_create_and_update_product_with_opening_stock_and_validation(): void
    {
        $token = $this->makeToken($this->admin, 'readwrite_draft');

        // Duplicate SKU must fail
        $dupSku = $this->callMcpTool($token, 'create_product', [
            'name' => 'Dup Product',
            'sku' => 'ANK-65W',
            'category_name' => 'Chargers',
            'brand_name' => 'Anker',
            'sale_price' => 1000,
            'confirm' => true,
        ]);
        $this->assertTrue($dupSku['isError']);

        // Negative price must fail
        $negPrice = $this->callMcpTool($token, 'create_product', [
            'name' => 'Bad Price',
            'sku' => 'BAD-1',
            'category_name' => 'Chargers',
            'brand_name' => 'Anker',
            'sale_price' => -50,
            'confirm' => true,
        ]);
        $this->assertTrue($negPrice['isError']);

        // Valid Product with Opening Stock (preview -> commit)
        $prevProd = $this->callMcpTool($token, 'create_product', [
            'name' => 'Anker Braided Cable 2M',
            'sku' => 'ANK-CBL-2M',
            'category_name' => 'Chargers',
            'brand_name' => 'Anker',
            'unit_name' => 'pc',
            'sale_price' => 1800,
            'wholesale_price' => 1200,
            'opening_stock_qty' => 10,
            'opening_stock_rate' => 1100,
            'confirm' => false,
        ]);
        $this->assertEquals('preview_required', $prevProd['data']['status']);
        $this->assertDatabaseMissing('products', ['sku' => 'ANK-CBL-2M']);

        $created = $this->callMcpTool($token, 'create_product', [
            'name' => 'Anker Braided Cable 2M',
            'sku' => 'ANK-CBL-2M',
            'category_name' => 'Chargers',
            'brand_name' => 'Anker',
            'unit_name' => 'pc',
            'sale_price' => 1800,
            'wholesale_price' => 1200,
            'opening_stock_qty' => 10,
            'opening_stock_rate' => 1100,
            'confirm' => true,
        ]);
        $this->assertFalse($created['isError']);
        $this->assertEquals('completed', $created['data']['status']);
        $this->assertNotEmpty($created['data']['what_was_done']);

        $prodId = $created['data']['product']['id'];
        $this->assertEquals(1, OpeningStock::where('product_id', $prodId)->count());
        $this->assertEquals(10, Stock::where('product_id', $prodId)->value('qty'));
        $this->assertEquals(11000, LedgerEntry::where('reference_type', 'opening_stock')->sum('debit'));

        // Partial update with diff reporting
        $updated = $this->callMcpTool($token, 'update_product', [
            'sku' => 'ANK-CBL-2M',
            'sale_price' => 1950,
            'alert_quantity' => 8,
            'confirm' => true,
        ]);
        $this->assertEquals('completed', $updated['data']['status']);
        $this->assertEquals(1950, $updated['data']['changes']['sale_price']['after']);
        $this->assertEquals(1950, (float) Product::find($prodId)->sale_price);
    }

    public function test_purchase_order_list_and_receive_goods_grn_with_validation(): void
    {
        $token = $this->makeToken($this->admin, 'readwrite_draft');

        $po = $this->callMcpTool($token, 'create_purchase_order_draft', [
            'vendor_name' => 'Shenzhen',
            'warehouse_id' => $this->warehouseA->id,
            'confirm' => true,
            'items' => [['sku' => 'ANK-65W', 'qty' => 10, 'price' => 2800]],
        ]);
        $poId = $po['data']['purchase_order_id'];

        $list = $this->callMcpTool($token, 'get_purchase_orders', ['status' => 'pending']);
        $this->assertEquals(1, $list['data']['count']);
        $this->assertEquals(10, $list['data']['purchase_orders'][0]['pending_qty']);

        // Over-receiving qty > 10 must fail
        $overRecv = $this->callMcpTool($token, 'receive_purchase_order_goods', [
            'purchase_order_id' => $poId,
            'items' => [['sku' => 'ANK-65W', 'receive_qty' => 15]],
            'confirm' => true,
        ]);
        $this->assertTrue($overRecv['isError']);

        // Receive partial (6 units): warehouseA stock was 4@3000 -> becomes 10@2880
        $partial = $this->callMcpTool($token, 'receive_purchase_order_goods', [
            'purchase_order_id' => $poId,
            'items' => [['sku' => 'ANK-65W', 'receive_qty' => 6]],
            'confirm' => true,
        ]);
        $this->assertFalse($partial['isError']);
        $this->assertEquals('completed', $partial['data']['status']);
        $this->assertEquals('partial', $partial['data']['po_status_after']);
        $this->assertEquals(10, $partial['data']['stock_changes'][0]['stock_after']);
        $this->assertEquals(1, Purchase::where('purchase_order_id', $poId)->count());
        $this->assertEquals(16800, LedgerEntry::where('reference_type', 'purchase')->sum('debit'));

        // Receive remaining 4 units via receive_all=true -> completes PO
        $complete = $this->callMcpTool($token, 'receive_purchase_order_goods', [
            'purchase_order_id' => $poId,
            'receive_all' => true,
            'confirm' => true,
        ]);
        $this->assertEquals('completed', $complete['data']['po_status_after']);
        $this->assertEquals(14, Stock::where('product_id', $this->product->id)->where('warehouse_id', $this->warehouseA->id)->value('qty'));
    }

    public function test_create_payment_with_validation_ledger_and_fifo_allocation(): void
    {
        $token = $this->makeToken($this->admin, 'readwrite_draft');

        // Future date rejected
        $futureRes = $this->callMcpTool($token, 'create_payment', [
            'party_id' => $this->customer->id,
            'from_account_name' => 'Cash in Hand',
            'payment_type' => 'received',
            'amount' => 5000,
            'date' => now()->addDays(2)->toDateString(),
            'confirm' => true,
        ]);
        $this->assertTrue($futureRes['isError']);

        // Amount <= 0 rejected
        $zeroRes = $this->callMcpTool($token, 'create_payment', [
            'party_id' => $this->customer->id,
            'from_account_name' => 'Cash in Hand',
            'payment_type' => 'received',
            'amount' => 0,
            'confirm' => true,
        ]);
        $this->assertTrue($zeroRes['isError']);

        // Check unpaid sale invoice before payment (15000 - 5000 = 10000 due)
        $list = $this->callMcpTool($token, 'get_payments', ['party_id' => $this->customer->id]);
        $this->assertEquals(10000, $list['data']['party_summary']['pending_invoices'][0]['due_amount']);

        // Dry-run preview
        $preview = $this->callMcpTool($token, 'create_payment', [
            'party_name' => 'Ali Mobile',
            'from_account_name' => 'Cash in Hand',
            'payment_type' => 'received',
            'amount' => 6000,
            'confirm' => false,
        ]);
        $this->assertEquals('preview_required', $preview['data']['status']);
        $this->assertEquals(25000, $preview['data']['preview']['party']['balance_before']);
        $this->assertEquals(19000, $preview['data']['preview']['party']['projected_balance_after']);
        $this->assertEquals(0, Payment::count());

        // Confirmed payment: posts double-entry ledger & FIFO allocates 6000 to Sale (paid_amount 5000 -> 11000)
        $committed = $this->callMcpTool($token, 'create_payment', [
            'party_name' => 'Ali Mobile',
            'from_account_name' => 'Cash in Hand',
            'payment_type' => 'received',
            'amount' => 6000,
            'note' => 'Partial installment',
            'confirm' => true,
        ]);
        $this->assertFalse($committed['isError']);
        $this->assertEquals('completed', $committed['data']['status']);
        $this->assertNotEmpty($committed['data']['what_was_done']);
        $this->assertEquals(19000, $committed['data']['party']['balance_after']);
        $this->assertEquals(6000, $committed['data']['account']['balance_after']);

        $this->assertEquals(1, Payment::count());
        $this->assertEquals(1, PaymentAllocation::count());
        $this->assertEquals(11000, (float) Sale::first()->paid_amount);
        $this->assertEquals(6000, LedgerEntry::where('reference_type', 'payment')->sum('debit'));
    }

    public function test_custom_per_token_tool_selection_filters_list_and_blocks_unselected_tools(): void
    {
        // Reject custom scope with zero permitted tools (e.g. only write tools under readonly mode)
        $invalidRes = $this->actingAs($this->admin)->post(route('mcp-tokens.store'), [
            'name' => 'Invalid Empty Scope',
            'mode' => 'readonly',
            'tool_scope' => 'custom',
            'allowed_tools' => ['create_product'],
        ]);
        $invalidRes->assertSessionHasErrors('allowed_tools');
        $this->assertDatabaseMissing('mcp_tokens', ['name' => 'Invalid Empty Scope']);

        // Create token with specific selected tools only
        $createRes = $this->actingAs($this->admin)->post(route('mcp-tokens.store'), [
            'name' => 'Limited Analytics Bot',
            'mode' => 'readwrite_draft',
            'tool_scope' => 'custom',
            'allowed_tools' => ['search_products', 'create_purchase_order_draft'],
        ]);
        $createRes->assertRedirect(route('mcp-tokens.index'));
        $plainToken = session('plain_mcp_token');
        $this->assertNotEmpty($plainToken);

        $tok = McpToken::where('name', 'Limited Analytics Bot')->firstOrFail();
        $this->assertEquals(['search_products', 'create_purchase_order_draft'], $tok->allowed_tools);

        // tools/list must ONLY expose those 2 selected tools
        $listRes = $this->withToken($plainToken)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ]);
        $listRes->assertOk();
        $exposed = collect($listRes->json('result.tools'))->pluck('name')->all();
        $this->assertEqualsCanonicalizing(['search_products', 'create_purchase_order_draft'], $exposed);

        // Allowed tool executes
        $okCall = $this->callMcpTool($plainToken, 'search_products', ['query' => '65W']);
        $this->assertFalse($okCall['isError']);

        // Unselected tool must be blocked
        $blockedCall = $this->callMcpTool($plainToken, 'get_business_summary', []);
        $this->assertTrue($blockedCall['isError']);
        $this->assertStringContainsString('not permitted', $blockedCall['data']['error']);

        // Edit tools live via PATCH route -> switch to get_business_summary only
        $this->actingAs($this->admin)->patch(route('mcp-tokens.update-tools', $tok), [
            'mode' => 'readonly',
            'tool_scope' => 'custom',
            'allowed_tools' => ['get_business_summary'],
        ])->assertRedirect();

        $listAfter = $this->withToken($plainToken)->postJson(route('mcp.endpoint'), [
            'jsonrpc' => '2.0',
            'id' => 2,
            'method' => 'tools/list',
        ]);
        $this->assertEquals(['get_business_summary'], collect($listAfter->json('result.tools'))->pluck('name')->all());
    }
}

<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\Campus;
use App\Models\GoodsReceipt;
use App\Models\Institution;
use App\Models\InventoryItem;
use App\Models\InventoryStock;
use App\Models\Permission;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Role;
use App\Models\StockIssue;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\User;
use App\Models\UserRole;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminInventoryTest extends TestCase
{
    use RefreshDatabase;

    private Institution $institution;

    private Campus $campus;

    protected function setUp(): void
    {
        parent::setUp();

        $this->institution = Institution::create(['name_en' => 'Test Inst', 'status' => 'active']);
        $this->campus = Campus::create([
            'institution_id' => $this->institution->id, 'code' => 'MAIN',
            'name_en' => 'Main Campus', 'status' => 'active',
        ]);
    }

    private function userWithPermissions(array $permissionKeys): User
    {
        $role = Role::create([
            'institution_id' => null, 'key' => 'test_'.uniqid(),
            'name' => 'Test Role', 'is_system' => false,
        ]);
        foreach ($permissionKeys as $key) {
            $permission = Permission::firstOrCreate(
                ['key' => $key],
                ['module' => explode('.', $key)[0], 'description' => $key],
            );
            $role->permissions()->attach($permission->id);
        }
        $user = User::factory()->create([
            'institution_id' => $this->institution->id,
            'password' => Hash::make('secret-password'),
            'must_change_password' => false,
        ]);
        UserRole::create([
            'user_id' => $user->id, 'role_id' => $role->id,
            'starts_on' => now()->subDay()->toDateString(),
        ]);

        return $user;
    }

    private function manager(): User
    {
        return $this->userWithPermissions(['inventory.view', 'inventory.manage', 'inventory.purchase']);
    }

    private function makeItem(): InventoryItem
    {
        return InventoryItem::create([
            'institution_id' => $this->institution->id,
            'item_no' => 'ITM-'.uniqid(), 'name_en' => 'Test Item',
            'unit' => 'pcs', 'status' => 'active',
        ]);
    }

    public function test_item_crud_with_cost_conversion(): void
    {
        $user = $this->manager();

        $this->actingAs($user)->post(route('admin.inventory-items.store'), [
            'item_no' => 'PEN-01', 'name_en' => 'Ball Pen', 'name_bn' => 'বল পেন',
            'category' => 'Stationery', 'unit' => 'pcs', 'min_stock' => 50,
            'unit_cost' => '12.50', 'status' => 'active',
        ])->assertRedirect(route('admin.inventory-items.index'));

        $item = InventoryItem::where('item_no', 'PEN-01')->firstOrFail();
        $this->assertSame(1250, $item->unit_cost_poisha);

        $this->actingAs($user)->put(route('admin.inventory-items.update', $item), [
            'item_no' => 'PEN-01', 'name_en' => 'Ball Pen Blue', 'unit' => 'pcs',
            'unit_cost' => '15.00', 'status' => 'active',
        ])->assertRedirect(route('admin.inventory-items.index'));
        $this->assertSame('Ball Pen Blue', $item->fresh()->name_en);
        $this->assertSame(1500, $item->fresh()->unit_cost_poisha);
    }

    public function test_stock_adjust_and_movement_ledger(): void
    {
        $user = $this->manager();
        $item = $this->makeItem();

        $this->actingAs($user)->post(route('admin.inventory-items.adjust'), [
            'inventory_item_id' => $item->id,
            'campus_id' => $this->campus->id,
            'qty_change' => 100, 'reason' => 'Opening stock',
        ])->assertRedirect();

        $this->assertSame(100.0, StockService::totalOnHand($item));
        $this->assertDatabaseHas('inventory_stocks', [
            'inventory_item_id' => $item->id,
            'campus_id' => $this->campus->id,
            'qty_on_hand' => 100,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id, 'type' => 'adjustment', 'qty' => 100,
        ]);

        // Negative adjustment
        $this->actingAs($user)->post(route('admin.inventory-items.adjust'), [
            'inventory_item_id' => $item->id,
            'campus_id' => $this->campus->id,
            'qty_change' => -10, 'reason' => 'Damaged',
        ])->assertRedirect();
        $this->assertSame(90.0, StockService::totalOnHand($item));
    }

    public function test_issue_and_return_flow(): void
    {
        $user = $this->manager();
        $item = $this->makeItem();
        StockService::move($item, 50, 'in', $this->campus->id);

        $this->actingAs($user)->post(route('admin.inventory-items.issue'), [
            'inventory_item_id' => $item->id,
            'campus_id' => $this->campus->id,
            'issued_to' => 'Science Lab', 'qty' => 20, 'purpose' => 'Experiment',
        ])->assertRedirect();

        $this->assertSame(30.0, StockService::totalOnHand($item));
        $issue = StockIssue::where('inventory_item_id', $item->id)->firstOrFail();
        $this->assertSame('issued', $issue->status);

        // Partial return
        $this->actingAs($user)->post(route('admin.stock-issues.return', $issue), [
            'qty' => 5,
        ])->assertRedirect();
        $this->assertSame(35.0, StockService::totalOnHand($item));
        $this->assertSame('partially_returned', $issue->fresh()->status);

        // Full remaining return
        $this->actingAs($user)->post(route('admin.stock-issues.return', $issue), [
            'qty' => 15,
        ])->assertRedirect();
        $this->assertSame(50.0, StockService::totalOnHand($item));
        $this->assertSame('returned', $issue->fresh()->status);

        // Over-return rejected
        $this->actingAs($user)->post(route('admin.stock-issues.return', $issue), [
            'qty' => 1,
        ])->assertStatus(422);
    }

    public function test_issue_rejects_insufficient_stock(): void
    {
        $user = $this->manager();
        $item = $this->makeItem();
        StockService::move($item, 5, 'in');

        $this->actingAs($user)->post(route('admin.inventory-items.issue'), [
            'inventory_item_id' => $item->id,
            'issued_to' => 'Dept', 'qty' => 10,
        ])->assertSessionHasErrors('qty');

        $this->assertSame(0, StockIssue::count());
    }

    public function test_supplier_crud_and_delete_guard(): void
    {
        $user = $this->manager();

        $this->actingAs($user)->post(route('admin.suppliers.store'), [
            'name' => 'ABC Suppliers', 'contact_person' => 'Karim',
            'phone' => '01711111111', 'tin' => 'TIN-1', 'status' => 'active',
        ])->assertRedirect(route('admin.suppliers.index'));

        $supplier = Supplier::where('name', 'ABC Suppliers')->firstOrFail();

        // Supplier with a PO cannot be deleted
        PurchaseOrder::create([
            'institution_id' => $this->institution->id,
            'supplier_id' => $supplier->id,
            'po_no' => 'PO-2026-0001', 'order_date' => now()->toDateString(),
            'status' => 'draft',
        ]);
        $this->actingAs($user)->delete(route('admin.suppliers.destroy', $supplier))
            ->assertStatus(422);
        $this->assertNotNull($supplier->fresh());
    }

    public function test_asset_lifecycle_assign_and_maintain(): void
    {
        $user = $this->manager();

        $this->actingAs($user)->post(route('admin.asset-categories.store'), [
            'name_en' => 'IT Equipment', 'name_bn' => 'আইটি সরঞ্জাম',
        ])->assertRedirect();
        $category = AssetCategory::where('name_en', 'IT Equipment')->firstOrFail();

        $this->actingAs($user)->post(route('admin.assets.store'), [
            'asset_no' => 'AST-001', 'name_en' => 'Projector',
            'asset_category_id' => $category->id, 'campus_id' => $this->campus->id,
            'purchase_price' => '45000.00', 'condition' => 'new', 'status' => 'active',
        ])->assertRedirect();

        $asset = Asset::where('asset_no', 'AST-001')->firstOrFail();
        $this->assertSame(4500000, $asset->purchase_price_poisha);

        // Assign to a staff user
        $this->actingAs($user)->post(route('admin.assets.assignments.store', $asset), [
            'assignee_user_id' => $user->id,
            'assigned_on' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertSame('in_use', $asset->fresh()->status);

        // Double assignment blocked
        $this->actingAs($user)->post(route('admin.assets.assignments.store', $asset), [
            'assignee_user_id' => $user->id,
            'assigned_on' => now()->toDateString(),
        ])->assertStatus(422);

        // Return assignment
        $assignment = $asset->assignments()->firstOrFail();
        $this->actingAs($user)->post(route('admin.assets.assignments.return', [$asset, $assignment]))
            ->assertRedirect();
        $this->assertSame('returned', $assignment->fresh()->status);
        $this->assertSame('active', $asset->fresh()->status);

        // Maintenance log
        $this->actingAs($user)->post(route('admin.assets.maintenance.store', $asset), [
            'type' => 'repair', 'description' => 'Lamp replaced',
            'cost' => '500.00', 'maintained_on' => now()->toDateString(), 'status' => 'completed',
        ])->assertRedirect();
        $this->assertSame(1, $asset->maintenances()->count());
    }

    public function test_purchase_request_approve_flow(): void
    {
        $user = $this->manager();

        $this->actingAs($user)->post(route('admin.purchase-requests.store'), [
            'campus_id' => $this->campus->id,
            'purpose' => 'Stationery for session',
            'items' => [
                ['description' => 'Pens', 'qty' => 100, 'unit' => 'pcs'],
                ['description' => 'Files', 'qty' => 50, 'unit' => 'pcs'],
            ],
        ])->assertRedirect(route('admin.purchase-requests.index'));

        $pr = PurchaseRequest::latest()->firstOrFail();
        $this->assertSame('submitted', $pr->status);
        $this->assertCount(2, $pr->items);

        $this->actingAs($user)->post(route('admin.purchase-requests.decide', $pr), [
            'decision' => 'approved',
        ])->assertRedirect();
        $this->assertSame('approved', $pr->fresh()->status);
        $this->assertSame($user->id, $pr->fresh()->decided_by);
    }

    public function test_po_create_send_receive_updates_stock(): void
    {
        $user = $this->manager();
        $supplier = Supplier::create([
            'institution_id' => $this->institution->id, 'name' => 'Supp Co', 'status' => 'active',
        ]);
        $item = $this->makeItem();

        // Create PO
        $this->actingAs($user)->post(route('admin.purchase-orders.store'), [
            'supplier_id' => $supplier->id,
            'campus_id' => $this->campus->id,
            'order_date' => now()->toDateString(),
            'items' => [
                ['inventory_item_id' => $item->id, 'description' => 'Test Item', 'qty' => 40, 'unit_price' => '25.00'],
            ],
        ])->assertRedirect();

        $order = PurchaseOrder::latest()->firstOrFail();
        $this->assertSame('draft', $order->status);
        $this->assertSame(100000, $order->total_poisha); // 40 × 2500 poisha
        $this->assertCount(1, $order->items);

        // Send
        $this->actingAs($user)->post(route('admin.purchase-orders.send', $order))
            ->assertRedirect();
        $this->assertSame('sent', $order->fresh()->status);

        // Receive full qty → stock in + status received
        $poItem = $order->items()->firstOrFail();
        $this->actingAs($user)->post(route('admin.purchase-orders.receive', $order), [
            'received_on' => now()->toDateString(),
            'qty' => [$poItem->id => 40],
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('received', $order->status);
        $this->assertSame(40.0, StockService::totalOnHand($item));
        $this->assertSame(1, GoodsReceipt::where('purchase_order_id', $order->id)->count());
        $this->assertDatabaseHas('stock_movements', [
            'inventory_item_id' => $item->id, 'type' => 'in', 'ref_type' => 'goods_receipt',
        ]);
    }

    public function test_partial_receipt_marks_partial(): void
    {
        $user = $this->manager();
        $supplier = Supplier::create([
            'institution_id' => $this->institution->id, 'name' => 'Supp2', 'status' => 'active',
        ]);
        $item = $this->makeItem();

        PurchaseOrder::create([
            'institution_id' => $this->institution->id,
            'supplier_id' => $supplier->id, 'po_no' => 'PO-T-1',
            'order_date' => now()->toDateString(), 'status' => 'sent',
        ]);
        $order = PurchaseOrder::latest()->firstOrFail();
        $order->items()->create([
            'inventory_item_id' => $item->id, 'description' => 'Item',
            'qty' => 10, 'unit_poisha' => 100, 'total_poisha' => 1000,
        ]);
        $poItem = $order->items()->firstOrFail();

        $this->actingAs($user)->post(route('admin.purchase-orders.receive', $order), [
            'received_on' => now()->toDateString(),
            'qty' => [$poItem->id => 4],
        ])->assertRedirect();

        $this->assertSame('partial', $order->fresh()->status);
        $this->assertSame(4.0, StockService::totalOnHand($item));
        $this->assertEquals(4, $poItem->fresh()->received_qty);
    }

    public function test_inventory_requires_permission(): void
    {
        $user = $this->userWithPermissions(['announcements.view']);

        $this->actingAs($user)->get(route('admin.inventory-items.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.assets.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.suppliers.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.purchase-orders.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.purchase-requests.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.goods-receipts.index'))->assertForbidden();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MrAndBulkOrderTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $role, array $attrs = []): User
    {
        return User::create(array_merge([
            'name' => ucfirst($role) . ' ' . uniqid(),
            'email' => $role . uniqid() . '@example.com',
            'password' => 'secret123',
            'role' => $role,
            'phone' => '98' . random_int(10000000, 99999999),
            'company_name' => $role === 'retailer' ? 'Shop ' . uniqid() : null,
            'is_active' => true,
        ], $attrs));
    }

    private function product(string $type = 'rx', array $o = []): Product
    {
        return Product::create(array_merge([
            'name' => strtoupper($type) . ' ITEM ' . uniqid(),
            'packing' => '1*10*10',
            'mrp' => 120, 'ptr' => 80, 'pts' => 70, 'stock_qty' => 10, 'is_active' => true,
            'product_type' => $type, 'classification_source' => 'manual',
        ], $o));
    }

    // ───────── server-side pricing ─────────

    public function test_api_checkout_ignores_client_prices_and_totals(): void
    {
        $retailer = $this->user('retailer');
        $p = $this->product('rx'); // ptr 80, packing 1*10*10 => 10 strips/box
        Sanctum::actingAs($retailer);

        $this->postJson('/api/orders/checkout', [
            'customer_name' => 'Test Shop', 'phone' => '9876543210',
            'total' => 1,
            'cart' => [['id' => $p->id, 'qty' => 2, 'unit' => 'Box', 'price' => 1, 'subtotal' => 2]],
        ])->assertCreated();

        $order = Order::where('user_id', $retailer->id)->latest('id')->first();
        $this->assertEquals(1600.0, (float) $order->total);      // 2 boxes x (80 x 10 strips)
        $this->assertEquals(800.0, (float) $order->cart[0]['price']);
        $this->assertSame('Box', $order->cart[0]['unit']);
    }

    public function test_strip_unit_uses_single_strip_price(): void
    {
        Sanctum::actingAs($this->user('retailer'));
        $p = $this->product('rx');

        $res = $this->postJson('/api/orders/checkout', [
            'customer_name' => 'S', 'phone' => '9876543210',
            'cart' => [['id' => $p->id, 'qty' => 3, 'unit' => 'Strip']],
        ])->assertCreated();

        $this->assertEquals(240.0, (float) $res->json('order.total'));
    }

    public function test_checkout_rejects_inactive_unknown_and_bad_quantity_items(): void
    {
        Sanctum::actingAs($this->user('retailer'));
        $inactive = $this->product('rx', ['is_active' => false]);
        $ok = $this->product('rx');
        $base = ['customer_name' => 'S', 'phone' => '9876543210'];

        $this->postJson('/api/orders/checkout', $base + ['cart' => [['id' => $inactive->id, 'qty' => 1]]])
            ->assertStatus(422);
        $this->postJson('/api/orders/checkout', $base + ['cart' => [['id' => 99999999, 'qty' => 1]]])
            ->assertStatus(422);
        $this->postJson('/api/orders/checkout', $base + ['cart' => [['id' => $ok->id, 'qty' => 0]]])
            ->assertStatus(422);
        $this->postJson('/api/orders/checkout', $base + ['cart' => [['id' => $ok->id, 'qty' => 10001]]])
            ->assertStatus(422);
    }

    // ───────── home care: piece / bulk ─────────

    public function test_home_care_piece_and_bulk_pricing(): void
    {
        Sanctum::actingAs($this->user('retailer'));
        $p = $this->product('home_care', ['name' => 'Dish Wash 500ml', 'packing' => '500ml', 'ptr' => 50, 'bulk_pack_qty' => 12]);

        $res = $this->postJson('/api/orders/checkout', [
            'customer_name' => 'S', 'phone' => '9876543210',
            'cart' => [
                ['id' => $p->id, 'qty' => 3, 'unit' => 'Piece'],
                ['id' => $p->id, 'qty' => 2, 'unit' => 'Bulk'],
            ],
        ])->assertCreated();

        $this->assertEquals(3 * 50 + 2 * (50 * 12), (float) $res->json('order.total')); // 150 + 1200
    }

    public function test_home_care_without_bulk_pack_rejects_bulk_but_accepts_legacy_box(): void
    {
        Sanctum::actingAs($this->user('retailer'));
        $p = $this->product('home_care', ['ptr' => 40, 'bulk_pack_qty' => null]);
        $base = ['customer_name' => 'S', 'phone' => '9876543210'];

        $this->postJson('/api/orders/checkout', $base + ['cart' => [['id' => $p->id, 'qty' => 1, 'unit' => 'Bulk']]])
            ->assertStatus(422);

        // Old app versions always send Box/Strip
        $res = $this->postJson('/api/orders/checkout', $base + ['cart' => [['id' => $p->id, 'qty' => 2, 'unit' => 'Box']]])
            ->assertCreated();
        $this->assertEquals(80.0, (float) $res->json('order.total'));
    }

    public function test_catalog_api_exposes_units_and_filters_by_type(): void
    {
        Sanctum::actingAs($this->user('retailer'));
        $hc = $this->product('home_care', ['name' => 'ZZHC Toilet Cleaner', 'bulk_pack_qty' => 6]);
        $rx = $this->product('rx', ['name' => 'ZZHC Klonaz']);

        $res = $this->getJson('/api/products?search=ZZHC&type=home_care')->assertOk();
        $this->assertCount(1, $res->json('data'));
        $this->assertSame(['Piece', 'Bulk'], $res->json('data.0.allowed_units'));
        $this->assertFalse($res->json('data.0.requires_license'));

        $res = $this->getJson('/api/products?search=ZZHC&type=open')->assertOk();
        $this->assertSame([$hc->id], collect($res->json('data'))->pluck('id')->all());

        $res = $this->getJson('/api/products?search=ZZHC&type=rx')->assertOk();
        $this->assertSame([$rx->id], collect($res->json('data'))->pluck('id')->all());
        $this->assertTrue($res->json('data.0.requires_license'));
    }

    public function test_public_cart_supports_bulk_pack(): void
    {
        $p = $this->product('home_care', ['mrp' => 30, 'bulk_pack_qty' => 10]);

        $this->post('/cart/add', ['product_id' => $p->id, 'quantity' => 2, 'unit' => 'Bulk']);
        $line = session('cart')[$p->id];
        $this->assertSame('Bulk', $line['unit']);
        $this->assertEquals(300.0, $line['price']); // 30 x 10

        $res = $this->post('/cart/whatsapp', [
            'contact_person' => 'Ravi', 'phone' => '9876543210', 'city_pincode' => 'Lanka, Varanasi',
        ]);
        $this->assertEquals(600.0, (float) Order::latest('id')->first()->total);
        parse_str(parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertStringContainsString('Qty: 2 Bulk', $q['text']);
    }

    // ───────── MR role ─────────

    public function test_mr_sees_all_active_stores_with_own_first(): void
    {
        $mr = $this->user('mr');
        $other = $this->user('mr');
        $theirs = $this->user('retailer', ['mr_id' => $other->id, 'company_name' => 'AAA Theirs']);
        $mine = $this->user('retailer', ['mr_id' => $mr->id, 'company_name' => 'ZZZ Mine']);
        $inactive = $this->user('retailer', ['mr_id' => $mr->id, 'is_active' => false]);
        Sanctum::actingAs($mr);

        $ids = collect($this->getJson('/api/mr/stores')->assertOk()->json())->pluck('id')->all();
        $this->assertContains($theirs->id, $ids);
        $this->assertNotContains($inactive->id, $ids);
        $this->assertLessThan(array_search($theirs->id, $ids), array_search($mine->id, $ids));
    }

    public function test_mr_places_order_for_assigned_store(): void
    {
        $mr = $this->user('mr');
        $store = $this->user('retailer', ['mr_id' => $mr->id, 'company_name' => 'Sharma Medical']);
        $rx = $this->product('rx');
        $otc = $this->product('otc', ['ptr' => 20, 'packing' => '10']);
        Sanctum::actingAs($mr);

        $res = $this->postJson('/api/mr/orders', [
            'retailer_id' => $store->id,
            'notes' => 'Deliver before noon',
            'cart' => [
                ['id' => $rx->id, 'qty' => 1, 'unit' => 'Box', 'price' => 1],
                ['id' => $otc->id, 'qty' => 4, 'unit' => 'Strip'],
            ],
        ])->assertCreated();

        $order = Order::findOrFail($res->json('order.id'));
        $this->assertSame($store->id, $order->user_id);
        $this->assertSame($mr->id, $order->placed_by_id);
        $this->assertSame('Sharma Medical', $order->customer_name);
        $this->assertSame('Pending', $order->status);
        $this->assertEquals(800.0 + 80.0, (float) $order->total);
        $this->assertStringContainsString('Deliver before noon', $order->notes);
        $this->assertSame($mr->id, $order->placedBy->id);
    }

    public function test_mr_can_order_for_any_store_not_just_assigned(): void
    {
        $mr = $this->user('mr');
        $store = $this->user('retailer', ['mr_id' => $this->user('mr')->id, 'company_name' => 'Other Medicos']);
        $p = $this->product('rx');
        Sanctum::actingAs($mr);

        $res = $this->postJson('/api/mr/orders', [
            'retailer_id' => $store->id,
            'cart' => [['id' => $p->id, 'qty' => 1]],
        ])->assertCreated();

        $order = Order::findOrFail($res->json('order.id'));
        $this->assertSame($store->id, $order->user_id);
        $this->assertSame($mr->id, $order->placed_by_id);
    }

    public function test_mr_can_order_for_a_typed_store_name(): void
    {
        $mr = $this->user('mr');
        $p = $this->product('rx');
        Sanctum::actingAs($mr);

        $res = $this->postJson('/api/mr/orders', [
            'store_name' => '  Gupta Medical Hall ',
            'store_phone' => '9811122233',
            'cart' => [['id' => $p->id, 'qty' => 1]],
        ])->assertCreated();

        $order = Order::findOrFail($res->json('order.id'));
        $this->assertNull($order->user_id);
        $this->assertSame('Gupta Medical Hall', $order->customer_name);
        $this->assertSame('9811122233', $order->phone);
        $this->assertSame($mr->id, $order->placed_by_id);
    }

    public function test_mr_order_needs_a_store_or_a_name(): void
    {
        $p = $this->product('rx');
        Sanctum::actingAs($this->user('mr'));

        $this->postJson('/api/mr/orders', ['cart' => [['id' => $p->id, 'qty' => 1]]])
            ->assertStatus(422);
    }

    public function test_mr_cannot_order_for_unknown_or_inactive_store(): void
    {
        $p = $this->product('rx');
        $inactive = $this->user('retailer', ['is_active' => false]);
        Sanctum::actingAs($this->user('mr'));

        foreach ([$inactive->id, 99999999] as $id) {
            $this->postJson('/api/mr/orders', [
                'retailer_id' => $id,
                'cart' => [['id' => $p->id, 'qty' => 1]],
            ])->assertNotFound();
        }
    }

    public function test_mr_endpoints_reject_other_roles(): void
    {
        foreach (['retailer', 'salesman', 'biller'] as $role) {
            Sanctum::actingAs($this->user($role));
            $this->getJson('/api/mr/stores')->assertForbidden();
            $this->getJson('/api/mr/orders')->assertForbidden();
            $this->postJson('/api/mr/orders', ['retailer_id' => 1, 'cart' => [['id' => 1, 'qty' => 1]]])->assertForbidden();
        }
    }

    public function test_inactive_mr_is_blocked(): void
    {
        Sanctum::actingAs($this->user('mr', ['is_active' => false]));
        $this->getJson('/api/mr/stores')->assertForbidden();
    }

    public function test_mr_lists_only_their_own_orders(): void
    {
        $mr = $this->user('mr');
        $other = $this->user('mr');
        $store = $this->user('retailer', ['mr_id' => $mr->id]);

        $mine = Order::create(['user_id' => $store->id, 'placed_by_id' => $mr->id, 'customer_name' => 'A', 'phone' => '1', 'total' => 1, 'status' => 'Pending', 'cart' => []]);
        Order::create(['user_id' => $store->id, 'placed_by_id' => $other->id, 'customer_name' => 'B', 'phone' => '1', 'total' => 1, 'status' => 'Pending', 'cart' => []]);
        Sanctum::actingAs($mr);

        $res = $this->getJson('/api/mr/orders')->assertOk();
        $this->assertSame([$mine->id], collect($res->json('data'))->pluck('id')->all());
    }

    public function test_mr_registration_is_pending_until_admin_approves(): void
    {
        $email = 'newmr' . uniqid() . '@example.com';

        $res = $this->postJson('/api/register', [
            'name' => 'New MR', 'email' => $email, 'password' => 'secret123',
            'phone' => '9876543210', 'role' => 'mr',
        ])->assertCreated()->assertJsonPath('pending_approval', true);

        $this->assertNull($res->json('token'));
        $mr = User::where('email', $email)->firstOrFail();
        $this->assertSame('mr', $mr->role);
        $this->assertFalse((bool) $mr->is_active);

        $this->postJson('/api/login', ['email' => $email, 'password' => 'secret123'])->assertForbidden();
    }

    public function test_register_still_rejects_unknown_roles(): void
    {
        $this->postJson('/api/register', [
            'name' => 'X', 'email' => 'x' . uniqid() . '@example.com', 'password' => 'secret123',
            'phone' => '9876543210', 'role' => 'biller',
        ])->assertStatus(422)->assertJsonValidationErrors('role');
    }

    public function test_login_returns_mr_role(): void
    {
        $mr = $this->user('mr', ['email' => 'mr.login@example.com']);

        $this->postJson('/api/login', ['email' => 'mr.login@example.com', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('role', 'mr');
    }
}

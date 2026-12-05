<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AdminMrManagementTest extends TestCase
{
    use DatabaseTransactions;

    private function admin(): Admin
    {
        return Admin::first() ?? Admin::create([
            'name' => 'Test Admin',
            'email' => 'test-admin-' . uniqid() . '@example.com',
            'password' => bcrypt('secret123'),
        ]);
    }

    public function test_admin_creates_an_mr_account(): void
    {
        $email = 'mr' . uniqid() . '@example.com';

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.users.store'), [
                'name' => 'Vikas MR', 'email' => $email, 'phone' => '9876543210',
                'password' => 'secret123', 'password_confirmation' => 'secret123',
                'role' => 'mr',
            ])->assertSessionHasNoErrors();

        $mr = User::where('email', $email)->firstOrFail();
        $this->assertSame('mr', $mr->role);
        $this->assertNull($mr->mr_id);
    }

    public function test_admin_creates_a_retailer_assigned_to_an_mr(): void
    {
        $mr = User::create(['name' => 'MR', 'email' => 'mr' . uniqid() . '@example.com', 'password' => 'secret123', 'role' => 'mr', 'is_active' => true]);
        $email = 'shop' . uniqid() . '@example.com';

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.users.store'), [
                'name' => 'Shop Owner', 'email' => $email, 'company_name' => 'Life Care Medicos',
                'password' => 'secret123', 'password_confirmation' => 'secret123',
                'role' => 'retailer', 'mr_id' => $mr->id,
            ])->assertSessionHasNoErrors();

        $this->assertSame($mr->id, User::where('email', $email)->firstOrFail()->mr_id);
        $this->assertSame(1, $mr->mrStores()->count());
    }

    public function test_mr_id_must_point_to_an_mr(): void
    {
        $notMr = User::create(['name' => 'Salesman', 'email' => 's' . uniqid() . '@example.com', 'password' => 'secret123', 'role' => 'salesman', 'is_active' => true]);

        $this->actingAs($this->admin(), 'admin')
            ->post(route('admin.users.store'), [
                'name' => 'Shop', 'email' => 'shop' . uniqid() . '@example.com',
                'password' => 'secret123', 'password_confirmation' => 'secret123',
                'role' => 'retailer', 'mr_id' => $notMr->id,
            ])->assertSessionHasErrors('mr_id');
    }

    public function test_admin_can_reassign_and_clear_a_stores_mr(): void
    {
        $a = User::create(['name' => 'A', 'email' => 'a' . uniqid() . '@example.com', 'password' => 'secret123', 'role' => 'mr', 'is_active' => true]);
        $b = User::create(['name' => 'B', 'email' => 'b' . uniqid() . '@example.com', 'password' => 'secret123', 'role' => 'mr', 'is_active' => true]);
        $store = User::create(['name' => 'Store', 'email' => 'st' . uniqid() . '@example.com', 'password' => 'secret123', 'role' => 'retailer', 'mr_id' => $a->id, 'is_active' => true]);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->put(route('admin.users.update', $store), ['mr_id' => $b->id]);
        $this->assertSame($b->id, $store->fresh()->mr_id);

        $this->actingAs($admin, 'admin')->put(route('admin.users.update', $store), ['mr_id' => '']);
        $this->assertNull($store->fresh()->mr_id);
    }

    public function test_user_list_filters_mrs_and_pages_render(): void
    {
        $mr = User::create(['name' => 'ZZMR Person', 'email' => 'zz' . uniqid() . '@example.com', 'password' => 'secret123', 'role' => 'mr', 'is_active' => true]);
        $admin = $this->admin();

        $this->actingAs($admin, 'admin')->get(route('admin.users.index', ['role' => 'mr']))
            ->assertOk()->assertSee('ZZMR Person')->assertSee('MR');
        $this->actingAs($admin, 'admin')->get(route('admin.users.create', ['role' => 'mr']))->assertOk();
        $this->actingAs($admin, 'admin')->get(route('admin.users.show', $mr))->assertOk();
    }
}

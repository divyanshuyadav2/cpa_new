<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductTypeAdminTest extends TestCase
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

    private function make(array $attrs = []): Product
    {
        return Product::create(array_merge([
            'name' => 'PLAIN TEST ITEM ' . uniqid(),
            'mrp' => 10, 'ptr' => 8, 'pts' => 7, 'stock_qty' => 5, 'is_active' => true,
        ], $attrs));
    }

    public function test_new_products_are_auto_classified_on_create(): void
    {
        $otc = $this->make(['name' => 'ISABPURE PSYLLIUM 300GM']);
        $rx = $this->make(['name' => 'KLONAZ .25']);

        $this->assertSame('otc', $otc->fresh()->product_type);
        $this->assertSame('auto', $otc->fresh()->classification_source);
        $this->assertSame('rx', $rx->fresh()->product_type);
    }

    public function test_explicit_type_is_respected_on_create(): void
    {
        $p = $this->make(['name' => 'KLONAZ .25', 'product_type' => 'otc', 'classification_source' => 'manual']);
        $this->assertSame('otc', $p->fresh()->product_type);
    }

    public function test_bulk_type_marks_products_manual(): void
    {
        $a = $this->make();
        $b = $this->make();

        $this->actingAs($this->admin(), 'admin')
            ->post(route('products.bulk-type'), ['ids' => [$a->id, $b->id], 'product_type' => 'otc'])
            ->assertSessionHas('success');

        foreach ([$a, $b] as $p) {
            $this->assertSame('otc', $p->fresh()->product_type);
            $this->assertSame('manual', $p->fresh()->classification_source);
        }
    }

    public function test_bulk_type_rejects_invalid_type(): void
    {
        $a = $this->make();

        $this->actingAs($this->admin(), 'admin')
            ->post(route('products.bulk-type'), ['ids' => [$a->id], 'product_type' => 'banana'])
            ->assertSessionHasErrors('product_type');
    }

    public function test_bulk_type_requires_admin(): void
    {
        $a = $this->make();
        $this->post(route('products.bulk-type'), ['ids' => [$a->id], 'product_type' => 'otc'])
            ->assertRedirect(route('admin.login'));
        $this->assertSame('rx', $a->fresh()->product_type);
    }

    public function test_classification_source_cannot_be_injected_via_update(): void
    {
        $p = $this->make();

        $this->actingAs($this->admin(), 'admin')
            ->put(route('products.update', $p), [
                'name' => $p->name, 'mrp' => 10, 'ptr' => 8, 'pts' => 7, 'stock_qty' => 5,
                'classification_source' => 'hacked',
            ])->assertSessionHasNoErrors();

        $this->assertNotSame('hacked', $p->fresh()->classification_source);
    }

    public function test_admin_filter_by_sale_type(): void
    {
        $this->make(['name' => 'ZZ-OTC-MARKER VITAMIN E CAPS']);
        $this->make(['name' => 'ZZ-RX-MARKER KLONAZ']);

        $this->actingAs($this->admin(), 'admin')
            ->get(route('products.index', ['product_type' => 'otc', 'search' => 'ZZ-']))
            ->assertOk()
            ->assertSee('ZZ-OTC-MARKER')
            ->assertDontSee('ZZ-RX-MARKER');
    }
}

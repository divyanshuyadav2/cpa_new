<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * Wellness / OTC / home-care items can be ordered by anyone without a Drug License;
 * prescription items keep the full licensed-retailer checks.
 */
class OpenSaleCheckoutTest extends TestCase
{
    use DatabaseTransactions;

    private function product(string $type, array $overrides = []): Product
    {
        return Product::create(array_merge([
            'name' => strtoupper($type) . ' TEST ' . uniqid(),
            'packing' => '1 unit',
            'mrp' => 100, 'ptr' => 80, 'pts' => 70, 'stock_qty' => 10, 'is_active' => true,
            'product_type' => $type,
            'classification_source' => 'manual',
        ], $overrides));
    }

    private function cartWith(Product ...$products): array
    {
        $cart = [];
        foreach ($products as $p) {
            $cart[$p->id] = [
                'id' => $p->id, 'name' => $p->name, 'packing' => $p->packing, 'composition' => null,
                'company' => 'Test', 'price' => 1, 'qty' => 2, 'image' => null,
                'product_type' => $p->product_type,
            ];
        }

        return ['cart' => $cart];
    }

    private function waMessage($response): string
    {
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY) ?? '', $q);

        return $q['text'] ?? '';
    }

    public function test_otc_only_cart_checks_out_without_drug_license(): void
    {
        $otc = $this->product('otc');

        $response = $this->withSession($this->cartWith($otc))->post('/cart/whatsapp', [
            'contact_person' => 'Priya Sharma',
            'phone' => '9876543210',
            'city_pincode' => '12 MG Road, Varanasi 221001',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertStringStartsWith('https://wa.me/', $response->headers->get('Location'));

        $order = Order::orderByDesc('id')->first();
        $this->assertSame('Priya Sharma', $order->customer_name);
        $this->assertSame('9876543210', $order->phone);
        $this->assertEquals(200.0, (float) $order->total); // price re-read from DB, not the tampered 1
        $this->assertStringNotContainsString('D.L.', $order->notes);

        $message = $this->waMessage($response);
        $this->assertStringContainsString('NEW CUSTOMER ORDER', $message);
        $this->assertStringNotContainsString('B2B', $message);
    }

    public function test_home_care_cart_needs_no_license_either(): void
    {
        $item = $this->product('home_care', ['name' => 'Toilet Cleaner 500ml']);

        $this->withSession($this->cartWith($item))->post('/cart/whatsapp', [
            'contact_person' => 'Anil', 'phone' => '9000000001', 'city_pincode' => 'Lanka, Varanasi',
        ])->assertSessionHasNoErrors();
    }

    public function test_open_sale_checkout_still_requires_name_phone_and_address(): void
    {
        $otc = $this->product('otc');

        $this->withSession($this->cartWith($otc))->post('/cart/whatsapp', [])
            ->assertSessionHasErrors(['contact_person', 'phone', 'city_pincode'])
            ->assertSessionDoesntHaveErrors(['dl_number', 'dl_confirmed', 'store_name']);
    }

    public function test_prescription_cart_still_requires_drug_license(): void
    {
        $rx = $this->product('rx');

        $this->withSession($this->cartWith($rx))->post('/cart/whatsapp', [
            'contact_person' => 'Priya', 'phone' => '9876543210', 'city_pincode' => 'Varanasi',
        ])->assertSessionHasErrors(['dl_number', 'dl_confirmed', 'store_name']);
    }

    public function test_mixed_cart_requires_drug_license(): void
    {
        $this->withSession($this->cartWith($this->product('otc'), $this->product('rx')))
            ->post('/cart/whatsapp', ['contact_person' => 'Priya', 'phone' => '9876543210', 'city_pincode' => 'Varanasi'])
            ->assertSessionHasErrors(['dl_number', 'dl_confirmed']);
    }

    public function test_client_cannot_downgrade_an_rx_item_by_faking_the_session_type(): void
    {
        $rx = $this->product('rx');
        $session = $this->cartWith($rx);
        $session['cart'][$rx->id]['product_type'] = 'otc'; // tampered

        $this->withSession($session)->post('/cart/whatsapp', [
            'contact_person' => 'Priya', 'phone' => '9876543210', 'city_pincode' => 'Varanasi',
        ])->assertSessionHasErrors(['dl_number', 'dl_confirmed']);
    }

    public function test_cart_page_hides_license_form_for_open_sale_items(): void
    {
        $otc = $this->product('otc');

        $this->withSession($this->cartWith($otc))->get('/cart')
            ->assertOk()
            ->assertSee('Delivery Details')
            ->assertSee('No Drug License needed')
            ->assertDontSee('Drug License Number')
            ->assertDontSee('Licensed Retailer Verification');
    }

    public function test_cart_page_shows_license_form_for_rx_items(): void
    {
        $rx = $this->product('rx');

        $this->withSession($this->cartWith($rx))->get('/cart')
            ->assertOk()
            ->assertSee('Licensed Retailer Verification')
            ->assertSee('Drug License Number');
    }

    public function test_adding_to_cart_remembers_product_type(): void
    {
        $otc = $this->product('otc');

        $this->post('/cart/add', ['product_id' => $otc->id, 'quantity' => 1]);

        $this->assertSame('otc', session('cart')[$otc->id]['product_type']);
    }

    public function test_catalog_shows_open_sale_tag_and_filters_by_type(): void
    {
        $otc = $this->product('otc', ['name' => 'ZZOPEN VITAMIN GUMMIES']);
        $rx = $this->product('rx', ['name' => 'ZZRESTRICTED KLONAZ']);

        $this->get('/products?search=ZZ&type=open')
            ->assertOk()
            ->assertSee('ZZOPEN VITAMIN GUMMIES')
            ->assertSee('Available to everyone')
            ->assertDontSee('ZZRESTRICTED KLONAZ');

        $this->get('/products?search=ZZ&type=rx')
            ->assertOk()
            ->assertSee('ZZRESTRICTED KLONAZ')
            ->assertSee('For Licensed Retailers Only')
            ->assertDontSee('ZZOPEN VITAMIN GUMMIES');
    }

    public function test_home_page_shows_shop_by_need_tiles(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Shop by need')
            ->assertSee('Wellness &amp; Supplements', false)
            ->assertSee('Home Care')
            ->assertSee('For licensed pharmacies only')
            ->assertSee('type=home_care', false);
    }
}

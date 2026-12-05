<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Services\ProductClassifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProductClassifierTest extends TestCase
{
    private function type(string $name, ?string $composition = null): string
    {
        return (new ProductClassifier())->classify($name, $composition)['type'];
    }

    public static function otcNames(): array
    {
        return [
            'psyllium'        => ['ISABPURE PSYLLIUM 300GM'],
            'isabgol brand'   => ['ISAB PURE LT'],
            'fibre brand'     => ['SOFTOLAX LIQUIFIBRE'],
            'protein powder'  => ['WHEYBIX-PEP POWDER'],
            'bcaa'            => ['FULLYTE BCAA+'],
            'multivitamin'    => ['Daily Multivitamin Tablets'],
            'vitamin e'       => ['Vitamin E 400 Capsules'],
            'vit c short'     => ['VIT C 500'],
            'face wash'       => ['ADVANCED WOWGLO FACE WASH'],
            'sunscreen'       => ['YUVINIE SUNSCREEN AQ'],
        ];
    }

    #[DataProvider('otcNames')]
    public function test_wellness_items_are_otc(string $name): void
    {
        $this->assertSame(ProductClassifier::OTC, $this->type($name));
    }

    public static function homeCareNames(): array
    {
        return [
            ['Harpic Toilet Cleaner 500ml'],
            ['Dettol Hand Wash Refill'],
            ['Vim Dishwash Gel'],
            ['Surf Excel Detergent Powder 1kg'],
            ['Lizol Floor Cleaner'],
        ];
    }

    #[DataProvider('homeCareNames')]
    public function test_household_items_are_home_care(string $name): void
    {
        $this->assertSame(ProductClassifier::HOME_CARE, $this->type($name));
    }

    public static function rxNames(): array
    {
        return [
            'schedule h nrx'      => ['CLOZE MD 0.50 (NRX)'],
            'injectable wins'     => ['VITAMIN K INJ 1ML'],
            'iv fluid'            => ['PANSEC IV'],
            'antibiotic'          => ['AZICLIFF 500', 'Azithromycin 500mg'],
            'unknown brand'       => ['KLONAZ .25'],
            'suture'              => ['SP4241 NETGUT 2/0 76CM POLYGLACTIN'],
            'mesh'                => ['PROLUS MESH LM 114-1'],
            'vitamin + restricted ingredient' => ['Neuro Vit Plus', 'Pregabalin 75mg + Methylcobalamin 750mcg'],
        ];
    }

    #[DataProvider('rxNames')]
    public function test_prescription_items_stay_rx(string $name, ?string $composition = null): void
    {
        $this->assertSame(ProductClassifier::RX, $this->type($name, $composition));
    }

    public function test_empty_input_defaults_to_rx(): void
    {
        $this->assertSame(ProductClassifier::RX, $this->type(''));
        $this->assertSame(ProductClassifier::RX, (new ProductClassifier())->classify(null)['type']);
    }

    public function test_result_explains_the_decision(): void
    {
        $result = (new ProductClassifier())->classify('ISABPURE PSYLLIUM 300GM');
        $this->assertStringContainsString('psyllium', $result['reason']);
    }

    public function test_model_uses_stored_type_for_license_requirement(): void
    {
        $this->assertFalse((new Product(['product_type' => 'otc']))->requiresLicense());
        $this->assertFalse((new Product(['product_type' => 'home_care']))->requiresLicense());
        $this->assertTrue((new Product(['product_type' => 'rx']))->requiresLicense());
        // explicit Schedule H always wins over a mistaken OTC flag
        $this->assertTrue((new Product(['product_type' => 'otc', 'schedule' => 'H']))->requiresLicense());
    }
}

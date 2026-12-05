<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Services\ProductClassifier;

class Product extends Model
{
    use HasFactory;

    public const TYPE_RX = ProductClassifier::RX;
    public const TYPE_OTC = ProductClassifier::OTC;
    public const TYPE_HOME_CARE = ProductClassifier::HOME_CARE;
    public const TYPES = [self::TYPE_RX, self::TYPE_OTC, self::TYPE_HOME_CARE];

    protected $fillable = [
        'product_type',
        'classification_source',
        'bulk_pack_qty',
        'name',
        'hsn_code',
        'company_id',
        'division_id',
        'salt_id',
        'composition',
        'packing',
        'mrp',
        'ptr',
        'pts',
        'tax',
        'a_tax',
        'pur',
        'stock_qty',
        'image',
        'is_active',
        'schedule',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'mrp'        => 'decimal:2',
        'ptr'        => 'decimal:2',
        'pts'        => 'decimal:2',
        'tax'        => 'decimal:2',
        'a_tax'      => 'decimal:2',
        'pur'        => 'decimal:2',
        'stock_qty'  => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (Product $product) {
            if (!array_key_exists('product_type', $product->attributes) || $product->attributes['product_type'] === null) {
                $result = app(ProductClassifier::class)->classify($product->name, $product->composition);
                $product->product_type = $result['type'];
                $product->classification_source = 'auto';
            }
        });
    }

    /**
     * Units a product can be ordered in.
     * Medicines / wellness: Box (a box of strips) or Strip. Home care: Piece or Bulk (a carton).
     */
    public function allowedUnits(): array
    {
        if ($this->product_type === self::TYPE_HOME_CARE) {
            return $this->bulk_pack_qty ? ['Piece', 'Bulk'] : ['Piece'];
        }

        return ['Box', 'Strip'];
    }

    public function defaultUnit(): string
    {
        return $this->allowedUnits()[0];
    }

    /**
     * How many base units (strips / pieces) one ordered unit contains.
     */
    public function unitFactor(string $unit): int
    {
        return match ($unit) {
            'Box'  => $this->stripsPerBox(),
            'Bulk' => max(1, (int) $this->bulk_pack_qty),
            default => 1,
        };
    }

    /**
     * Strips in one box, parsed from the packing text ("1*10*10", "10x10", "10's").
     * Mirrors the logic of the mobile app so both always agree on the price.
     */
    public function stripsPerBox(): int
    {
        $packing = trim((string) $this->packing);
        if ($packing === '') {
            return 1;
        }

        preg_match_all('/\d+/', $packing, $m);
        $numbers = array_values(array_filter(array_map('intval', $m[0]), fn ($n) => $n > 0));

        if (empty($numbers)) {
            return 1;
        }
        if (count($numbers) >= 3 && $numbers[0] === 1) {
            return $numbers[1] > 0 ? $numbers[1] : 10;
        }
        if (count($numbers) >= 2) {
            return $numbers[0] > 0 ? $numbers[0] : 10;
        }
        if ($numbers[0] > 1) {
            return $numbers[0];
        }

        return 10;
    }

    /** Products anyone may order (no Drug License needed). */
    public function scopeOpenSale($query)
    {
        return $query->where('product_type', '!=', self::TYPE_RX);
    }

    public function scopeRx($query)
    {
        return $query->where('product_type', self::TYPE_RX);
    }

    /** True when ordering this product needs a licensed retailer (Drug License). */
    public function requiresLicense(): bool
    {
        return $this->isRestrictedSchedule();
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }

    public function division()
    {
        return $this->belongsTo(Division::class);
    }

    public function salt()
    {
        return $this->belongsTo(Salt::class);
    }

    /**
     * Determine if product falls under Schedule H / H1 / X or requires Retail Drug License.
     */
    public function isRestrictedSchedule(): bool
    {
        $sched = $this->schedule ?? ($this->attributes['schedule'] ?? null);
        if (!empty($sched)) {
            $sched = strtoupper(trim((string) $sched));
            return in_array($sched, ['H', 'H1', 'X', 'SCHEDULE H', 'SCHEDULE H1', 'SCHEDULE X', 'NRX', 'RX'], true);
        }

        // Classified products: the stored type is authoritative.
        $type = $this->attributes['product_type'] ?? null;
        if ($type !== null) {
            return $type === self::TYPE_RX;
        }

        $saltText = '';
        if ($this->relationLoaded('salt') || $this->salt_id) {
            $saltText = ($this->salt?->name ?? '') . ' ' . ($this->salt?->description ?? '');
        }

        $haystack = strtolower(trim(($this->name ?? '') . ' ' . ($this->composition ?? '') . ' ' . ($this->packing ?? '') . ' ' . $saltText));

        // Check explicit schedule / prescription markings
        if (preg_match('/\b(nrx|sched(ule)?[\s\-_.]*(h1?|x)|sch[\s\-_.]*(h1?|x)|rx\b)/i', $haystack)) {
            return true;
        }

        // Common restricted Schedule H / H1 / X active ingredients (psychotropics, narcotics & critical antibiotics)
        $restrictedPatterns = [
            'clonazepam', 'alprazolam', 'diazepam', 'lorazepam', 'clobazam', 'chlordiazepoxide',
            'tramadol', 'pregabalin', 'gabapentin', 'zolpidem', 'etizolam', 'tapentadol',
            'paroxetine', 'duloxetine', 'sertraline', 'escitalopram', 'venlafaxine', 'fluoxetine',
            'olanzapine', 'quetiapine', 'risperidone', 'haloperidol', 'amisulpride',
            'divalproex', 'valproat', 'levetiracetam', 'carbamazepine', 'oxcarbazepine',
            'codeine', 'buprenorphine', 'nitrazepam', 'midazolam', 'ketamine',
            'azithromycin', 'amoxicillin', 'cefixime', 'ciprofloxacin', 'meropenem',
            'levofloxacin', 'ceftriaxone', 'clarithromycin', 'moxifloxacin', 'cefpodoxime',
            'piperacillin', 'linezolid', 'vancomycin', 'imipenem', 'colistin'
        ];

        foreach ($restrictedPatterns as $pattern) {
            if (str_contains($haystack, $pattern)) {
                return true;
            }
        }

        return false;
    }

    public function getIsRestrictedScheduleAttribute(): bool
    {
        return $this->isRestrictedSchedule();
    }
}

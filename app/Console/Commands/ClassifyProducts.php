<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\ProductClassifier;
use Illuminate\Console\Command;

class ClassifyProducts extends Command
{
    protected $signature = 'products:classify
                            {--dry-run : Show what would change without saving}
                            {--all : Also re-classify products already classified automatically (manual choices are never touched)}
                            {--show= : List products of this type after classification (rx, otc, home_care)}';

    protected $description = 'Auto-classify catalog products as Rx / OTC / home care (admin-set values are never overwritten)';

    public function handle(ProductClassifier $classifier): int
    {
        $dry = (bool) $this->option('dry-run');

        $query = Product::query()->with('salt')->where(function ($q) {
            $q->whereNull('classification_source');
            if ($this->option('all')) {
                $q->orWhere('classification_source', 'auto');
            }
        });

        $totals = ['rx' => 0, 'otc' => 0, 'home_care' => 0];
        $changed = 0;
        $listed = [];
        $show = $this->option('show');

        $query->orderBy('id')->chunkById(200, function ($products) use ($classifier, $dry, &$totals, &$changed, &$listed, $show) {
            foreach ($products as $product) {
                $result = $classifier->classify($product->name, $product->composition, $product->salt?->name);
                $totals[$result['type']]++;

                if ($show && $result['type'] === $show) {
                    $listed[] = [$product->id, $product->name, $result['reason']];
                }

                if ($product->product_type !== $result['type'] || $product->classification_source !== 'auto') {
                    $changed++;
                    if (!$dry) {
                        $product->forceFill([
                            'product_type' => $result['type'],
                            'classification_source' => 'auto',
                        ])->save();
                    }
                }
            }
        });

        $this->table(['Type', 'Products'], collect($totals)->map(fn ($n, $t) => [$t, $n])->values()->all());
        $this->info(($dry ? '[dry-run] Would update ' : 'Updated ') . $changed . ' product(s). Manual classifications untouched.');

        if ($listed) {
            $this->table(['ID', 'Name', 'Why'], $listed);
        }

        return self::SUCCESS;
    }
}

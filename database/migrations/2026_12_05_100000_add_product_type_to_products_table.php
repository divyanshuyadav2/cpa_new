<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * product_type: 'rx' (licensed retailers only, the safe default),
     *               'otc' (wellness / non-prescription, anyone may order),
     *               'home_care' (cleaners, detergents etc., anyone may order).
     * classification_source: 'auto' (set by ProductClassifier) or 'manual' (set by an admin;
     *               never overwritten by automatic re-classification).
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'product_type')) {
                $table->string('product_type', 20)->default('rx')->index();
            }
            if (!Schema::hasColumn('products', 'classification_source')) {
                $table->string('classification_source', 10)->nullable();
            }
            if (!Schema::hasColumn('products', 'schedule')) {
                $table->string('schedule', 20)->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            foreach (['product_type', 'classification_source', 'schedule'] as $col) {
                if (Schema::hasColumn('products', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - products.bulk_pack_qty : pieces in one bulk pack / carton (null = sold by piece only)
     * - users.mr_id            : the Medical Representative responsible for a medical store
     * - orders.placed_by_id    : the MR who placed the order on behalf of a store
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'bulk_pack_qty')) {
                $table->unsignedInteger('bulk_pack_qty')->nullable();
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'mr_id')) {
                $table->foreignId('mr_id')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'placed_by_id')) {
                $table->foreignId('placed_by_id')->nullable()->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'placed_by_id')) {
                $table->dropConstrainedForeignId('placed_by_id');
            }
        });
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'mr_id')) {
                $table->dropConstrainedForeignId('mr_id');
            }
        });
        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'bulk_pack_qty')) {
                $table->dropColumn('bulk_pack_qty');
            }
        });
    }
};

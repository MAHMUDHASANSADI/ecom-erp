<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sale_items', function (Blueprint $table): void {
            $table->decimal('unit_cost', 10, 2)->default(0)->after('unit_price')->comment('Cost price snapshot at time of sale');
        });

        // The original cost was never stored, so existing rows take today's cost price.
        DB::table('sale_items')->update([
            'unit_cost' => DB::raw('(SELECT cost_price FROM products WHERE products.id = sale_items.product_id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table): void {
            $table->dropColumn('unit_cost');
        });
    }
};

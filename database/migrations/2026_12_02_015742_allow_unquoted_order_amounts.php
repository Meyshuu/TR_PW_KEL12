<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('subtotal', 12, 2)->nullable()->change();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->decimal('unit_price', 10, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('subtotal', 12, 2)->nullable(false)->change();
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->decimal('unit_price', 10, 2)->nullable(false)->change();
        });
    }
};

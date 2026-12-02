<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_products_table_has_the_defined_product_fields(): void
    {
        $this->assertTrue(Schema::hasColumns('products', [
            'id',
            'name',
            'slug',
            'description',
            'price',
            'image_path',
            'availability',
            'stock_quantity',
            'preorder_note',
            'is_active',
            'created_at',
            'updated_at',
        ]));
    }

    public function test_database_seeder_creates_ready_stock_and_preorder_examples(): void
    {
        config([
            'admin.name' => 'Seed Test Admin',
            'admin.email' => 'seed-admin@example.test',
            'admin.password' => 'seed-test-password',
        ]);

        $this->seed();

        $this->assertTrue(Schema::hasTable('products'), 'The product migration must create the products table.');
        $this->assertDatabaseHas('products', ['availability' => 'ready_stock']);
        $this->assertDatabaseHas('products', ['availability' => 'preorder']);

        $readyStockProduct = DB::table('products')->where('availability', 'ready_stock')->first();
        $preorderProduct = DB::table('products')->where('availability', 'preorder')->first();

        $this->assertGreaterThanOrEqual(0, $readyStockProduct->stock_quantity);
        $this->assertNull($preorderProduct->stock_quantity);
        $this->assertNotEmpty($readyStockProduct->description);
        $this->assertNotEmpty($preorderProduct->preorder_note);
    }

    public function test_ready_stock_products_require_a_stock_quantity(): void
    {
        $this->expectException(QueryException::class);

        DB::table('products')->insert([
            'name' => 'Ready stock without quantity',
            'slug' => 'ready-stock-without-quantity',
            'description' => 'Invalid test product',
            'price' => 1000,
            'availability' => 'ready_stock',
            'stock_quantity' => null,
            'is_active' => true,
        ]);
    }

    public function test_ready_stock_products_reject_negative_quantities(): void
    {
        $this->expectException(QueryException::class);

        DB::table('products')->insert([
            'name' => 'Ready stock with negative quantity',
            'slug' => 'ready-stock-with-negative-quantity',
            'description' => 'Invalid test product',
            'price' => 1000,
            'availability' => 'ready_stock',
            'stock_quantity' => -1,
            'is_active' => true,
        ]);
    }
}

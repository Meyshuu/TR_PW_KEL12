<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_lists_active_products_with_explicit_availability_labels(): void
    {
        $readyStockProduct = $this->createProduct('Ready-stock bracelet', 'ready_stock');
        $preorderProduct = $this->createProduct('Pre-order necklace', 'preorder');
        $this->createProduct('Hidden bracelet', 'ready_stock', isActive: false);

        $this->get('/')
            ->assertOk()
            ->assertSeeText($readyStockProduct->name)
            ->assertDontSeeText($preorderProduct->name)
            ->assertSeeText('Ready stock')
            ->assertSeeText('Pre-order')
            ->assertSee(route('products.preorders'), false)
            ->assertSee('/products/'.$readyStockProduct->slug)
            ->assertDontSeeText('Hidden bracelet');
    }

    public function test_preorder_page_shows_a_custom_request_form_instead_of_products(): void
    {
        $activePreorder = $this->createProduct('Active preorder bracelet', 'preorder');
        $this->createProduct('Hidden preorder bracelet', 'preorder', isActive: false);
        $this->createProduct('Ready-stock necklace', 'ready_stock');

        $this->get('/preorder')
            ->assertOk()
            ->assertSeeText('Produk Custom')
            ->assertDontSeeText($activePreorder->name)
            ->assertDontSeeText('Hidden preorder bracelet')
            ->assertDontSeeText('Ready-stock necklace');
    }

    public function test_preorder_form_is_available_when_only_inactive_preorder_products_exist(): void
    {
        $this->createProduct('Hidden preorder bracelet', 'preorder', isActive: false);

        $this->get('/preorder')
            ->assertOk()
            ->assertSeeText('Produk Custom')
            ->assertDontSeeText('Belum ada produk pre-order.');
    }

    public function test_ready_stock_product_detail_shows_available_quantity(): void
    {
        $product = $this->createProduct('Ready-stock bracelet', 'ready_stock', stockQuantity: 3);

        $this->get('/products/'.$product->slug)
            ->assertOk()
            ->assertSeeText('Ready stock')
            ->assertSeeText('3 tersedia');
    }

    public function test_preorder_product_detail_shows_preorder_note(): void
    {
        $product = $this->createProduct('Pre-order necklace', 'preorder');

        $this->get('/products/'.$product->slug)
            ->assertOk()
            ->assertSeeText('Pre-order')
            ->assertSeeText('Made to order in five days.');
    }

    public function test_inactive_product_detail_returns_not_found(): void
    {
        $product = $this->createProduct('Hidden bracelet', 'ready_stock', isActive: false);

        $this->get('/products/'.$product->slug)->assertNotFound();
    }

    public function test_missing_product_image_has_an_accessible_visual_fallback(): void
    {
        $product = $this->createProduct('Missing image bracelet', 'ready_stock');

        $this->get('/products/'.$product->slug)
            ->assertOk()
            ->assertSee('role="img"', false)
            ->assertSee('aria-label="Foto Missing image bracelet tidak tersedia"', false)
            ->assertSeeText('Foto belum tersedia');
    }

    private function createProduct(
        string $name,
        string $availability,
        int $stockQuantity = 3,
        bool $isActive = true,
    ): Product {
        return Product::create([
            'name' => $name,
            'slug' => str($name)->slug(),
            'description' => 'A handmade beaded accessory.',
            'price' => '35000.00',
            'availability' => $availability,
            'stock_quantity' => $availability === 'ready_stock' ? $stockQuantity : null,
            'preorder_note' => $availability === 'preorder' ? 'Made to order in five days.' : null,
            'is_active' => $isActive,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_guest_cart_page_redirects_to_login_without_changing_the_cart(): void
    {
        auth()->logout();
        $product = $this->createProduct('Manik bracelet', 'ready_stock', stockQuantity: 5);
        $cart = [$product->id => 2];

        $this->withSession(['cart' => $cart])
            ->get(route('cart.index'))
            ->assertRedirect(route('login'));

        $this->assertSame($cart, session('cart'));
    }

    public function test_guest_cannot_add_a_product_to_the_cart(): void
    {
        auth()->logout();
        $product = $this->createProduct('Manik bracelet', 'ready_stock', stockQuantity: 5);

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('login'));

        $this->assertFalse(session()->has('cart'));
    }

    public function test_guest_cannot_update_a_cart_item(): void
    {
        auth()->logout();
        $product = $this->createProduct('Manik bracelet', 'ready_stock', stockQuantity: 5);
        $cart = [$product->id => 2];

        $this->withSession(['cart' => $cart])
            ->patch(route('cart.items.update', $product), ['quantity' => 3])
            ->assertRedirect(route('login'));

        $this->assertSame($cart, session('cart'));
    }

    public function test_guest_cannot_remove_a_cart_item(): void
    {
        auth()->logout();
        $product = $this->createProduct('Manik bracelet', 'ready_stock', stockQuantity: 5);
        $cart = [$product->id => 2];

        $this->withSession(['cart' => $cart])
            ->delete(route('cart.items.destroy', $product))
            ->assertRedirect(route('login'));

        $this->assertSame($cart, session('cart'));
    }

    public function test_adding_a_product_stores_only_its_id_and_quantity_and_uses_database_price(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', stockQuantity: 5);

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'price' => '1.00',
        ])->assertRedirect(route('cart.index'));

        $this->assertSame([$product->id => 2], session('cart'));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSeeText('Manik bracelet')
            ->assertSeeText('Rp 35.000')
            ->assertSeeText('Rp 70.000');
    }

    public function test_cart_items_can_be_updated_and_removed(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', stockQuantity: 5);
        $this->withSession(['cart' => [$product->id => 2]]);

        $this->patch(route('cart.items.update', $product), ['quantity' => 3])
            ->assertRedirect(route('cart.index'));
        $this->assertSame([$product->id => 3], session('cart'));

        $this->delete(route('cart.items.destroy', $product))
            ->assertRedirect(route('cart.index'));
        $this->assertSame([], session('cart'));
    }

    public function test_product_detail_has_a_csrf_protected_add_to_cart_form(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('action="'.route('cart.items.store').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="product_id"', false)
            ->assertSee('name="quantity"', false);
    }

    public function test_guest_product_detail_shows_login_links_instead_of_add_to_cart(): void
    {
        auth()->logout();
        $product = $this->createProduct('Manik bracelet', 'ready_stock');

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSeeText('Masuk atau daftar untuk menambahkan produk ke keranjang.')
            ->assertDontSee('action="'.route('cart.items.store').'"', false)
            ->assertDontSeeText('Tambahkan ke keranjang');
    }

    public function test_cart_rejects_non_positive_quantities(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock');

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 0,
        ])->assertSessionHasErrors('quantity');
    }

    public function test_cart_rejects_missing_and_inactive_products(): void
    {
        $inactiveProduct = $this->createProduct('Hidden bracelet', 'ready_stock', isActive: false);

        foreach ([999, $inactiveProduct->id] as $productId) {
            $this->post(route('cart.items.store'), [
                'product_id' => $productId,
                'quantity' => 1,
            ])->assertSessionHasErrors('product_id');
        }
    }

    public function test_adding_ready_stock_cannot_exceed_stock_across_combined_additions(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', stockQuantity: 3);

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])->assertRedirect(route('cart.index'));

        $this->from(route('products.show', $product))
            ->post(route('cart.items.store'), [
                'product_id' => $product->id,
                'quantity' => 2,
            ])
            ->assertSessionHasErrors('quantity');

        $this->assertSame([$product->id => 2], session('cart'));
    }

    public function test_ready_stock_quantity_cannot_be_updated_above_stock(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', stockQuantity: 3);
        $this->withSession(['cart' => [$product->id => 2]]);

        $this->patch(route('cart.items.update', $product), ['quantity' => 4])
            ->assertSessionHasErrors('quantity');

        $this->assertSame([$product->id => 2], session('cart'));
    }

    public function test_cart_flags_ready_stock_quantity_when_inventory_decreases(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', stockQuantity: 3);
        $this->withSession(['cart' => [$product->id => 3]]);
        $product->update(['stock_quantity' => 2]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSeeText('Stok berubah. Saat ini hanya 2 tersedia.')
            ->assertSeeText('Kurangi jumlah menjadi 2 atau kurang untuk melanjutkan.')
            ->assertSeeText('Rp 105.000')
            ->assertSee('role="alert"', false)
            ->assertSee('aria-describedby="stock-warning-'.$product->id.'"', false)
            ->assertSee('max="2"', false)
            ->assertSee('value="3"', false);

        $this->assertSame([$product->id => 3], session('cart'));
    }

    public function test_preorders_start_with_one_checkout_customization_unit(): void
    {
        $product = $this->createProduct('Preorder necklace', 'preorder');

        $this->post(route('cart.items.store'), [
            'product_id' => $product->id,
            'quantity' => 500,
        ])->assertRedirect(route('cart.index'));

        $this->assertSame([$product->id => 1], session('cart'));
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

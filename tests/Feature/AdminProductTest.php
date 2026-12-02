<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_update_and_deactivate_a_product(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin/products', $this->validProduct())
            ->assertRedirect('/admin/products');

        $product = Product::where('slug', 'gelang-pastel')->firstOrFail();
        $this->assertSame(4, $product->stock_quantity);

        $this->actingAs($admin)
            ->put('/admin/products/'.$product->id, [
                ...$this->validProduct(),
                'name' => 'Gelang Pastel Baru',
                'slug' => 'gelang-pastel-baru',
                'price' => '45000',
                'availability' => 'preorder',
                'stock_quantity' => '',
                'preorder_note' => 'Dibuat dalam 5 hari.',
            ])
            ->assertRedirect('/admin/products');

        $product->refresh();
        $this->assertSame('preorder', $product->availability);
        $this->assertNull($product->stock_quantity);

        $this->actingAs($admin)
            ->patch('/admin/products/'.$product->id.'/activation', ['is_active' => false])
            ->assertRedirect('/admin/products');

        $this->assertFalse($product->fresh()->is_active);
        $this->assertTrue(app('router')->has('admin.products.destroy'));
        $this->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('Hapus permanen')
            ->assertSee("return confirm('Hapus produk ini secara permanen?')", false);
    }

    public function test_admin_product_image_must_be_a_supported_image(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/admin/products/create')
            ->post('/admin/products', [
                ...$this->validProduct(),
                'image' => UploadedFile::fake()->create('payload.php', 10, 'text/php'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('products', 0);
    }

    public function test_admin_can_delete_product_and_preserve_order_snapshot(): void
    {
        Storage::fake('public');
        $admin = User::factory()->admin()->create();
        $product = $this->createProduct(['image_path' => 'products/bracelet.jpg']);
        Storage::disk('public')->put('products/bracelet.jpg', 'image contents');
        $order = Order::create([
            'order_number' => 'MM-DELETE-001',
            'customer_name' => 'Buyer',
            'whatsapp' => '08123456789',
            'address' => 'Buyer Street',
            'note' => null,
            'subtotal' => '35000.00',
            'status' => 'pending_confirmation',
        ]);
        $item = $order->items()->create([
            'product_id' => $product->id,
            'product_name' => 'Gelang Pastel Snapshot',
            'unit_price' => '35000.00',
            'quantity' => 1,
            'availability' => 'ready_stock',
        ]);

        $this->actingAs($admin)
            ->delete('/admin/products/'.$product->id)
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'product_id' => null,
            'product_name' => 'Gelang Pastel Snapshot',
            'unit_price' => '35000.00',
        ]);
        Storage::disk('public')->assertMissing('products/bracelet.jpg');
    }

    public function test_guest_cannot_delete_a_product(): void
    {
        $product = $this->createProduct();

        $this->delete('/admin/products/'.$product->id)
            ->assertRedirect('/login');

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_customer_cannot_delete_a_product(): void
    {
        $product = $this->createProduct();

        $this->actingAs(User::factory()->create())
            ->delete('/admin/products/'.$product->id)
            ->assertForbidden();

        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_admin_can_delete_product_without_an_image(): void
    {
        $admin = User::factory()->admin()->create();
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->delete('/admin/products/'.$product->id)
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    private function createProduct(array $overrides = []): Product
    {
        return Product::create([
            'name' => 'Gelang Pastel',
            'slug' => 'gelang-pastel',
            'description' => 'Gelang manik warna pastel.',
            'price' => '35000.00',
            'availability' => 'ready_stock',
            'stock_quantity' => 4,
            'preorder_note' => null,
            'is_active' => true,
            ...$overrides,
        ]);
    }

    private function validProduct(): array
    {
        return [
            'name' => 'Gelang Pastel',
            'slug' => 'gelang-pastel',
            'description' => 'Gelang manik warna pastel.',
            'price' => '35000',
            'availability' => 'ready_stock',
            'stock_quantity' => 4,
            'preorder_note' => '',
            'is_active' => '1',
        ];
    }
}

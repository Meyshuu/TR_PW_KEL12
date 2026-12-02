<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirming_ready_stock_order_decrements_stock_and_replay_is_rejected(): void
    {
        $product = $this->createProduct('Ready Bracelet', 'ready_stock', 5);
        $order = $this->createOrder('pending_confirmation', [[$product, 2]]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'confirmed'])
            ->assertRedirect('/admin/orders/'.$order->id);

        $this->assertSame(3, $product->fresh()->stock_quantity);

        $this->from('/admin/orders/'.$order->id)
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');

        $this->assertSame(3, $product->fresh()->stock_quantity);
    }

    public function test_confirmation_with_insufficient_product_stock_rolls_back_every_stock_change(): void
    {
        $available = $this->createProduct('Available Bracelet', 'ready_stock', 5);
        $short = $this->createProduct('Short Bracelet', 'ready_stock', 1);
        $order = $this->createOrder('pending_confirmation', [
            [$available, 2],
            [$short, 2],
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->from('/admin/orders/'.$order->id)
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending_confirmation', $order->fresh()->status);
        $this->assertSame(5, $available->fresh()->stock_quantity);
        $this->assertSame(1, $short->fresh()->stock_quantity);
    }

    public function test_cancellation_before_shipping_restores_ready_stock_only_once(): void
    {
        $product = $this->createProduct('Ready Bracelet', 'ready_stock', 5);
        $order = $this->createOrder('pending_confirmation', [[$product, 2]]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch('/admin/orders/'.$order->id.'/status', ['status' => 'confirmed']);
        $this->assertSame(3, $product->fresh()->stock_quantity);

        $this->actingAs($admin)
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'processing'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame('cancelled', $order->fresh()->status);

        $this->from('/admin/orders/'.$order->id)
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');
        $this->assertSame(5, $product->fresh()->stock_quantity);
    }

    public function test_preorder_items_do_not_change_stock_on_confirmation_or_cancellation(): void
    {
        $product = $this->createProduct('Custom Bracelet', 'preorder', null);
        $order = $this->createOrder('pending_confirmation', [[$product, 2]]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->patch('/admin/orders/'.$order->id.'/status', ['status' => 'confirmed']);
        $this->actingAs($admin)->patch('/admin/orders/'.$order->id.'/status', ['status' => 'cancelled']);

        $this->assertNull($product->fresh()->stock_quantity);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_only_allowed_status_transitions_are_accepted(): void
    {
        $order = $this->createOrder('pending_confirmation', []);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->from('/admin/orders/'.$order->id)
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'shipped'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending_confirmation', $order->fresh()->status);
    }

    public function test_shipped_order_can_be_completed_but_completed_order_is_terminal(): void
    {
        $order = $this->createOrder('shipped', []);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'completed'])
            ->assertRedirect('/admin/orders/'.$order->id);

        $this->assertSame('completed', $order->fresh()->status);

        $this->from('/admin/orders/'.$order->id)
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'processing'])
            ->assertSessionHasErrors('status');
    }

    public function test_cancelling_unconfirmed_ready_stock_order_does_not_change_stock(): void
    {
        $product = $this->createProduct('Ready Bracelet', 'ready_stock', 5);
        $order = $this->createOrder('pending_confirmation', [[$product, 2]]);

        $this->actingAs(User::factory()->admin()->create())
            ->patch('/admin/orders/'.$order->id.'/status', ['status' => 'cancelled'])
            ->assertRedirect('/admin/orders/'.$order->id);

        $this->assertSame(5, $product->fresh()->stock_quantity);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_admin_order_detail_shows_customer_contact_and_per_unit_customization(): void
    {
        $product = $this->createProduct('Custom Bracelet', 'preorder', null);
        $order = $this->createOrder('pending_confirmation', [[$product, 1]]);
        $item = $order->items()->firstOrFail();
        $item->customizations()->create([
            'unit_number' => 1,
            'description' => 'Use pastel blue and pearl beads.',
            'reference_photo_path' => 'order-references/reference.png',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/orders/'.$order->id)
            ->assertOk()
            ->assertSeeText('08123456789')
            ->assertSeeText('Customer Address')
            ->assertSeeText('Use pastel blue and pearl beads.')
            ->assertSeeText('Rp 10.000,00');
    }

    public function test_admin_order_detail_marks_unquoted_custom_requests_as_pending_price(): void
    {
        $order = Order::create([
            'order_number' => 'CUSTOMQUOTE1234',
            'customer_name' => 'Order Customer',
            'whatsapp' => '08123456789',
            'address' => 'Customer Address',
            'subtotal' => null,
        ]);
        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Produk Custom',
            'unit_price' => null,
            'quantity' => 1,
            'availability' => 'preorder',
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/orders/'.$order->id)
            ->assertOk()
            ->assertSeeText('Menunggu konfirmasi harga')
            ->assertDontSeeText('Rp 0,00');
    }

    private function createProduct(string $name, string $availability, ?int $stock): Product
    {
        return Product::create([
            'name' => $name,
            'slug' => str($name)->slug(),
            'description' => 'Handmade beads.',
            'price' => '10000.00',
            'availability' => $availability,
            'stock_quantity' => $stock,
            'preorder_note' => $availability === 'preorder' ? 'Made to order.' : null,
            'is_active' => true,
        ]);
    }

    private function createOrder(string $status, array $items): Order
    {
        $order = Order::create([
            'order_number' => strtoupper(str()->random(14)),
            'customer_name' => 'Order Customer',
            'whatsapp' => '08123456789',
            'address' => 'Customer Address',
            'subtotal' => '10000.00',
            'status' => $status,
        ]);

        foreach ($items as [$product, $quantity]) {
            $order->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit_price' => $product->price,
                'quantity' => $quantity,
                'availability' => $product->availability,
            ]);
        }

        return $order;
    }
}

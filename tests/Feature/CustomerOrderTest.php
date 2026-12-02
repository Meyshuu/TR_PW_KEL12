<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_only_list_and_open_their_own_orders(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $ownedOrder = $this->createOrder($owner, 'OWNORDER000001');
        $otherOrder = $this->createOrder($otherCustomer, 'OTHERORDER0001');

        $this->actingAs($owner)
            ->get('/account/orders')
            ->assertOk()
            ->assertSeeText($ownedOrder->order_number)
            ->assertSeeText('Rp 35.000,00')
            ->assertDontSeeText($otherOrder->order_number);

        $this->actingAs($owner)
            ->get('/account/orders/'.$ownedOrder->id)
            ->assertOk()
            ->assertSeeText($ownedOrder->order_number);

        $this->actingAs($owner)
            ->get('/account/orders/'.$otherOrder->id)
            ->assertNotFound();
    }

    public function test_account_order_pages_require_authentication_and_exclude_guest_orders(): void
    {
        $customer = User::factory()->create();
        $guestOrder = $this->createOrder(null, 'GUESTORDER0001');

        $this->get('/account/orders')->assertRedirect('/login');

        $this->actingAs($customer)
            ->get('/account/orders')
            ->assertOk()
            ->assertDontSeeText($guestOrder->order_number);
    }

    public function test_customer_order_detail_includes_customization_and_protected_photo_link(): void
    {
        $customer = User::factory()->create();
        $order = $this->createOrder($customer, 'CUSTOMERORDER001');
        $product = Product::create([
            'name' => 'Custom Bracelet',
            'slug' => 'custom-bracelet',
            'description' => 'Custom design.',
            'price' => '35000.00',
            'availability' => 'preorder',
            'stock_quantity' => null,
            'preorder_note' => 'Made to order.',
            'is_active' => true,
        ]);
        $item = $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'unit_price' => $product->price,
            'quantity' => 1,
            'availability' => 'preorder',
        ]);
        $customization = $item->customizations()->create([
            'unit_number' => 1,
            'description' => 'Please use pastel blue beads.',
            'reference_photo_path' => 'order-references/customer-reference.png',
        ]);

        $this->actingAs($customer)
            ->get('/account/orders/'.$order->id)
            ->assertOk()
            ->assertSeeText('Please use pastel blue beads.')
            ->assertSee(route('order-customizations.photo', $customization), false);
    }

    public function test_custom_orders_without_quotes_show_pending_price_in_account_pages(): void
    {
        $customer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'CUSTOMQUOTE1234',
            'user_id' => $customer->id,
            'customer_name' => 'Order Owner',
            'whatsapp' => '08123456789',
            'address' => 'Order Street',
            'subtotal' => null,
        ]);
        $order->items()->create([
            'product_id' => null,
            'product_name' => 'Produk Custom',
            'unit_price' => null,
            'quantity' => 1,
            'availability' => 'preorder',
        ]);

        $this->actingAs($customer)
            ->get('/account/orders')
            ->assertOk()
            ->assertSeeText('Menunggu konfirmasi harga')
            ->assertDontSeeText('Rp 0,00');

        $this->get('/account/orders/'.$order->id)
            ->assertOk()
            ->assertSeeText('Menunggu konfirmasi harga')
            ->assertDontSeeText('Rp 0,00');
    }

    private function createOrder(?User $user, string $orderNumber): Order
    {
        return Order::create([
            'order_number' => $orderNumber,
            'user_id' => $user?->id,
            'customer_name' => 'Order Owner',
            'whatsapp' => '08123456789',
            'address' => 'Order Street',
            'subtotal' => '35000.00',
        ]);
    }
}

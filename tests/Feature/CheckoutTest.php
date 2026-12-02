<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_guest_cannot_open_checkout_and_keeps_the_session_cart(): void
    {
        auth()->logout();
        $product = $this->createProduct('Manik bracelet', 'ready_stock', '35000.00');
        $cart = [$product->id => 1];

        $this->withSession(['cart' => $cart])
            ->get(route('checkout.create'))
            ->assertRedirect(route('login'));

        $this->assertSame($cart, session('cart'));
    }

    public function test_guest_cannot_submit_checkout_or_change_the_session_cart(): void
    {
        auth()->logout();
        $product = $this->createProduct('Manik bracelet', 'ready_stock', '35000.00');
        $cart = [$product->id => 1];

        $this->withSession(['cart' => $cart])
            ->post(route('checkout.store'), $this->validContactDetails())
            ->assertRedirect(route('login'));

        $this->assertSame($cart, session('cart'));
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_creates_pending_order_with_database_price_and_item_snapshots(): void
    {
        Storage::fake('local');
        $readyProduct = $this->createProduct('Manik bracelet', 'ready_stock', '35000.50');
        $preorderProduct = $this->createProduct('Preorder necklace', 'preorder', '42000.25');
        $this->withSession(['cart' => [
            $readyProduct->id => 2,
            $preorderProduct->id => 1,
        ]]);

        $this->post(route('checkout.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => [
                $preorderProduct->id => [
                    1 => ['description' => 'Blue beads', 'reference_photo' => UploadedFile::fake()->image('reference.png')],
                ],
            ],
            'price' => '1.00',
            'shipping' => '0.00',
        ])->assertRedirect();

        $order = DB::table('orders')->first();

        $this->assertNotNull($order);
        $this->assertSame('pending_confirmation', $order->status);
        $this->assertSame(112001.25, (float) $order->subtotal);
        $this->assertMatchesRegularExpression('/^[A-Z0-9]+$/', $order->order_number);
        $this->assertSame(2, DB::table('order_items')->count());
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $readyProduct->id,
            'product_name' => 'Manik bracelet',
            'unit_price' => '35000.50',
            'quantity' => 2,
        ]);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $preorderProduct->id,
            'product_name' => 'Preorder necklace',
            'unit_price' => '42000.25',
            'quantity' => 1,
            'availability' => 'preorder',
        ]);
        $readyProduct->update(['name' => 'Renamed bracelet', 'price' => '99000.00']);
        $this->assertSame(3, $readyProduct->fresh()->stock_quantity);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $readyProduct->id,
            'product_name' => 'Manik bracelet',
            'unit_price' => '35000.50',
        ]);
    }

    public function test_checkout_page_shows_contact_fields_and_is_reachable_from_the_cart(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', '35000.00');
        $this->withSession(['cart' => [$product->id => 1]]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee(route('checkout.create'));

        $this->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('name="customer_name"', false)
            ->assertSee('name="whatsapp"', false)
            ->assertSee('name="address"', false)
            ->assertSee('name="note"', false)
            ->assertSee('name="_token"', false);
    }

    public function test_fractional_rupiah_prices_remain_exact_across_the_purchase_flow(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', '35000.50');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Rp 35.000,50', false);
        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertSee('Rp 35.000,50', false);

        $this->withSession(['cart' => [$product->id => 2]])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertSee('Rp 35.000,50', false)
            ->assertSee('Rp 70.001,00', false);

        $this->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('Rp 70.001,00', false);

        $this->post(route('checkout.store'), $this->validContactDetails())
            ->assertRedirect();
        $orderNumber = DB::table('orders')->value('order_number');

        $this->get(route('orders.confirmation', $orderNumber))
            ->assertOk()
            ->assertSee('Rp 70.001,00', false);
    }

    public function test_legacy_preorder_cart_quantity_is_reduced_to_one_custom_unit(): void
    {
        Storage::fake('local');
        $product = $this->createProduct('Preorder necklace', 'preorder', '0.01');
        $this->withSession(['cart' => [$product->id => 4_294_967_296]]);

        $this->post(route('checkout.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => [
                $product->id => [
                    1 => ['description' => 'One custom unit', 'reference_photo' => UploadedFile::fake()->image('reference.png')],
                ],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('order_items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
    }

    public function test_checkout_rejects_an_empty_cart_without_creating_an_order(): void
    {
        $this->post(route('checkout.store'), $this->validContactDetails())
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_rejects_invalid_contact_fields_without_creating_an_order(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', '35000.00');

        foreach ([
            ['customer_name' => ''],
            ['whatsapp' => 'not-a-number'],
            ['whatsapp' => ['08123456789']],
            ['address' => ''],
        ] as $invalidField) {
            $this->withSession(['cart' => [$product->id => 1]])
                ->post(route('checkout.store'), [
                    ...$this->validContactDetails(),
                    ...$invalidField,
                ])
                ->assertSessionHasErrors(array_key_first($invalidField));

            $this->assertDatabaseCount('orders', 0);
        }
    }

    public function test_checkout_rejects_missing_or_inactive_products_without_creating_an_order(): void
    {
        $inactiveProduct = $this->createProduct('Hidden bracelet', 'ready_stock', '35000.00', false);

        foreach ([999, $inactiveProduct->id] as $productId) {
            $this->withSession(['cart' => [$productId => 1]])
                ->post(route('checkout.store'), $this->validContactDetails())
                ->assertSessionHasErrors('cart');

            $this->assertDatabaseCount('orders', 0);
        }
    }

    public function test_checkout_rejects_ready_stock_that_decreased_since_it_was_added(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', '35000.00', stockQuantity: 2);
        $this->withSession(['cart' => [$product->id => 2]]);
        $product->update(['stock_quantity' => 1]);

        $this->post(route('checkout.store'), $this->validContactDetails())
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_successful_checkout_clears_the_cart_and_replay_cannot_create_another_order(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', '35000.00');
        $this->withSession(['cart' => [$product->id => 1]]);

        $this->post(route('checkout.store'), $this->validContactDetails())
            ->assertRedirect();

        $this->assertFalse(session()->has('cart'));

        $this->post(route('checkout.store'), $this->validContactDetails())
            ->assertSessionHasErrors('cart');

        $this->assertDatabaseCount('orders', 1);
    }

    public function test_confirmation_shows_order_summary_without_customer_personal_information(): void
    {
        $product = $this->createProduct('Manik bracelet', 'ready_stock', '35000.00');
        $this->withSession(['cart' => [$product->id => 1]]);
        $this->post(route('checkout.store'), $this->validContactDetails());
        $orderNumber = DB::table('orders')->value('order_number');

        $this->get(route('orders.confirmation', $orderNumber))
            ->assertOk()
            ->assertSeeText($orderNumber)
            ->assertSeeText('Rp 35.000')
            ->assertSeeText('menunggu konfirmasi')
            ->assertDontSeeText('Buyer Secret Name')
            ->assertDontSeeText('08123456789')
            ->assertDontSeeText('Secret Street 123')
            ->assertSeeText('Biaya pengiriman belum termasuk dalam subtotal.');
    }

    private function validContactDetails(): array
    {
        return [
            'customer_name' => 'Buyer Secret Name',
            'whatsapp' => '08123456789',
            'address' => 'Secret Street 123',
            'note' => 'Please contact me first.',
        ];
    }

    private function createProduct(
        string $name,
        string $availability,
        string $price,
        bool $isActive = true,
        int $stockQuantity = 3,
    ): Product {
        return Product::create([
            'name' => $name,
            'slug' => str($name)->slug(),
            'description' => 'A handmade beaded accessory.',
            'price' => $price,
            'availability' => $availability,
            'stock_quantity' => $availability === 'ready_stock' ? $stockQuantity : null,
            'preorder_note' => $availability === 'preorder' ? 'Made to order in five days.' : null,
            'is_active' => $isActive,
        ]);
    }
}

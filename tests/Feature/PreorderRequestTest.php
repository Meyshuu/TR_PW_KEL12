<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PreorderRequestTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_unquoted_custom_order_can_store_null_amounts(): void
    {
        $order = Order::create([
            'order_number' => 'CUSTOMQUOTE1234',
            'customer_name' => 'Buyer Name',
            'whatsapp' => '08123456789',
            'address' => 'Buyer Street',
            'subtotal' => null,
        ]);

        $item = $order->items()->create([
            'product_name' => 'Produk Custom',
            'unit_price' => null,
            'quantity' => 1,
            'availability' => 'preorder',
        ]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'subtotal' => null,
        ]);
        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'unit_price' => null,
        ]);
    }

    public function test_guest_can_view_preorder_page_but_sees_login_links_instead_of_a_form(): void
    {
        auth()->logout();

        $this->get(route('products.preorders'))
            ->assertOk()
            ->assertSeeText('Produk Custom')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('href="'.route('register').'"', false)
            ->assertSeeText('Masuk atau daftar untuk mengirim permintaan pre-order.')
            ->assertDontSee('action="'.route('preorders.store').'"', false)
            ->assertDontSee('name="preorder_units[custom][1][reference_photo]"', false)
            ->assertDontSeeText('Belum ada produk pre-order.');
    }

    public function test_authenticated_customer_sees_the_direct_preorder_form(): void
    {
        $this->get(route('products.preorders'))
            ->assertOk()
            ->assertSeeText('Produk Custom')
            ->assertSee('action="'.route('preorders.store').'"', false)
            ->assertSee('name="preorder_units[custom][1][reference_photo]"', false)
            ->assertSee('name="preorder_units[custom][1][description]"', false)
            ->assertSee('name="customer_name"', false)
            ->assertSee('name="whatsapp"', false)
            ->assertSee('name="address"', false)
            ->assertDontSeeText('Belum ada produk pre-order.');
    }

    public function test_guest_cannot_submit_a_direct_preorder_request(): void
    {
        auth()->logout();
        Storage::fake('local');

        $this->post(route('preorders.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => ['custom' => [1 => $this->unit('Blue floral bracelet')]],
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_authenticated_customer_can_submit_custom_preorder_without_a_cart(): void
    {
        Storage::fake('local');
        $customer = User::factory()->create();

        $response = $this->actingAs($customer)->post(route('preorders.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => [
                'custom' => [
                    1 => $this->unit('Blue floral bracelet'),
                    2 => $this->unit('Green floral bracelet'),
                ],
            ],
        ]);

        $order = Order::with('items.customizations')->firstOrFail();
        $item = $order->items->sole();

        $response->assertRedirect(route('orders.confirmation', $order->order_number));
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'user_id' => $customer->id,
            'subtotal' => null,
        ]);
        $this->assertDatabaseHas('order_items', [
            'id' => $item->id,
            'product_id' => null,
            'product_name' => 'Produk Custom',
            'unit_price' => null,
            'quantity' => 2,
            'availability' => 'preorder',
        ]);
        $this->assertSame(['Blue floral bracelet', 'Green floral bracelet'], $item->customizations->pluck('description')->all());
        $this->assertCount(2, Storage::disk('local')->allFiles('order-references'));

        $this->get(route('orders.confirmation', $order->order_number))
            ->assertOk()
            ->assertSeeText('Admin akan menghubungi Anda melalui WhatsApp untuk mengonfirmasi harga.')
            ->assertSeeText('Menunggu konfirmasi harga')
            ->assertDontSeeText('Rp 0,00');
    }

    public function test_authenticated_preorder_request_keeps_user_and_does_not_change_cart(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();
        $cart = ['existing-item' => 3];

        $response = $this->actingAs($user)
            ->withSession(['cart' => $cart])
            ->post(route('preorders.store'), [
                ...$this->validContactDetails(),
                'preorder_units' => ['custom' => [1 => $this->unit('Custom bracelet design')]],
            ]);

        $order = Order::firstOrFail();

        $response->assertRedirect(route('orders.confirmation', $order->order_number));
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame($cart, session('cart'));
    }

    public function test_preorder_request_rejects_missing_unit_description_and_photo(): void
    {
        Storage::fake('local');

        $this->post(route('preorders.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => [
                'custom' => [
                    1 => ['description' => '', 'reference_photo' => null],
                ],
            ],
        ])->assertSessionHasErrors([
            'preorder_units.custom.1.description',
            'preorder_units.custom.1.reference_photo',
        ]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_preorder_request_rejects_non_image_reference_photos(): void
    {
        Storage::fake('local');

        $this->post(route('preorders.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => [
                'custom' => [
                    1 => [
                        'description' => 'Blue floral bracelet',
                        'reference_photo' => UploadedFile::fake()->create('reference.txt', 10, 'text/plain'),
                    ],
                ],
            ],
        ])->assertSessionHasErrors('preorder_units.custom.1.reference_photo');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_preorder_request_rejects_non_sequential_units(): void
    {
        Storage::fake('local');

        $this->post(route('preorders.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => [
                'custom' => [
                    1 => $this->unit('First unit'),
                    3 => $this->unit('Third unit'),
                ],
            ],
        ])->assertSessionHasErrors('preorder_units.custom');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_preorder_request_rejects_units_over_the_php_upload_limit(): void
    {
        Storage::fake('local');
        $maxUnits = max(0, (int) ini_get('max_file_uploads'));
        $this->assertGreaterThan(0, $maxUnits);

        $units = [];
        for ($unitNumber = 1; $unitNumber <= $maxUnits + 1; $unitNumber++) {
            $units[$unitNumber] = $this->unit('Custom design '.$unitNumber);
        }

        $this->post(route('preorders.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => ['custom' => $units],
        ])->assertSessionHasErrors('preorder_units');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    private function validContactDetails(): array
    {
        return [
            'customer_name' => 'Buyer Name',
            'whatsapp' => '08123456789',
            'address' => 'Buyer Street',
            'note' => '',
        ];
    }

    private function unit(string $description): array
    {
        return [
            'description' => $description,
            'reference_photo' => UploadedFile::fake()->image('reference.png'),
        ];
    }
}

<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CheckoutPreorderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_preorder_checkout_starts_with_one_required_customization_card(): void
    {
        $product = $this->createPreorder();
        $this->withSession(['cart' => [$product->id => 4]]);

        $this->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('name="preorder_units['.$product->id.'][1][description]"', false)
            ->assertSee('name="preorder_units['.$product->id.'][1][reference_photo]"', false)
            ->assertSee('Tambah unit')
            ->assertDontSee('name="quantity"', false);
    }

    public function test_checkout_displays_the_php_upload_limit_for_preorder_units(): void
    {
        $product = $this->createPreorder();
        $this->withSession(['cart' => [$product->id => 1]]);
        $maxUnits = max(0, (int) ini_get('max_file_uploads'));

        $this->get(route('checkout.create'))
            ->assertOk()
            ->assertSee('data-max-preorder-units="'.$maxUnits.'"', false)
            ->assertSeeText('1 dari '.$maxUnits.' unit per checkout');
    }

    public function test_checkout_saves_each_custom_preorder_unit_with_its_own_photo_and_description(): void
    {
        Storage::fake('local');
        $product = $this->createPreorder();
        $this->withSession(['cart' => [$product->id => 1]]);

        $this->post(route('checkout.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => [
                $product->id => [
                    1 => ['description' => 'First blue design', 'reference_photo' => UploadedFile::fake()->image('first.png')],
                    2 => ['description' => 'Second green design', 'reference_photo' => UploadedFile::fake()->image('second.png')],
                ],
            ],
        ])->assertRedirect();

        $order = Order::with('items.customizations')->firstOrFail();
        $item = $order->items->firstOrFail();

        $this->assertSame(2, $item->quantity);
        $this->assertSame(['First blue design', 'Second green design'], $item->customizations->pluck('description')->all());
        $this->assertSame([1, 2], $item->customizations->pluck('unit_number')->all());
        foreach ($item->customizations as $customization) {
            $this->assertStringStartsWith('order-references/', $customization->reference_photo_path);
            Storage::disk('local')->assertExists($customization->reference_photo_path);
        }
    }

    public function test_checkout_rejects_preorder_units_above_the_total_php_upload_limit(): void
    {
        Storage::fake('local');
        $firstProduct = $this->createPreorder();
        $secondProduct = Product::create([
            'name' => 'Custom Necklace',
            'slug' => 'custom-necklace',
            'description' => 'Custom made beaded necklace.',
            'price' => '50000.00',
            'availability' => 'preorder',
            'stock_quantity' => null,
            'preorder_note' => 'Made to order.',
            'is_active' => true,
        ]);
        $this->withSession(['cart' => [$firstProduct->id => 1, $secondProduct->id => 1]]);

        $maxUnits = max(0, (int) ini_get('max_file_uploads'));
        $submittedUnitCount = $maxUnits + 1;
        $firstProductUnitCount = intdiv($submittedUnitCount + 1, 2);
        $units = [$firstProduct->id => [], $secondProduct->id => []];

        for ($unit = 1; $unit <= $submittedUnitCount; $unit++) {
            $productId = $unit <= $firstProductUnitCount ? $firstProduct->id : $secondProduct->id;
            $unitNumber = count($units[$productId]) + 1;
            $units[$productId][$unitNumber] = [
                'description' => 'Custom bead pattern '.$unit,
                'reference_photo' => UploadedFile::fake()->image('unit-'.$unit.'.png'),
            ];
        }

        $this->post(route('checkout.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => $units,
        ])->assertSessionHasErrors('preorder_units');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_each_preorder_unit_requires_a_description_and_reference_photo(): void
    {
        Storage::fake('local');
        $product = $this->createPreorder();
        $this->withSession(['cart' => [$product->id => 1]]);

        $this->post(route('checkout.store'), [
            ...$this->validContactDetails(),
            'preorder_units' => [
                $product->id => [
                    1 => ['description' => '', 'reference_photo' => null],
                ],
            ],
        ])->assertSessionHasErrors([
            'preorder_units.'.$product->id.'.1.description',
            'preorder_units.'.$product->id.'.1.reference_photo',
        ]);

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_preorder_photo_rejects_non_images_and_files_over_five_megabytes(): void
    {
        Storage::fake('local');
        $product = $this->createPreorder();
        $this->withSession(['cart' => [$product->id => 1]]);

        foreach ([
            UploadedFile::fake()->create('script.php', 10, 'text/php'),
            UploadedFile::fake()->image('too-large.png')->size(5121),
        ] as $photo) {
            $this->post(route('checkout.store'), [
                ...$this->validContactDetails(),
                'preorder_units' => [
                    $product->id => [
                        1 => ['description' => 'Custom bead pattern', 'reference_photo' => $photo],
                    ],
                ],
            ])->assertSessionHasErrors('preorder_units.'.$product->id.'.1.reference_photo');

            $this->assertDatabaseCount('orders', 0);
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_successful_confirmation_shows_admin_whatsapp_and_order_message(): void
    {
        $product = $this->createPreorder();
        StoreSetting::setValue('whatsapp_number', '+62 812-3456-7890');
        $this->withSession(['cart' => [$product->id => 1]])
            ->post(route('checkout.store'), [
                ...$this->validContactDetails(),
                'preorder_units' => [
                    $product->id => [
                        1 => ['description' => 'Custom bead pattern', 'reference_photo' => UploadedFile::fake()->image('reference.png')],
                    ],
                ],
            ]);

        $order = Order::firstOrFail();
        $this->get(route('orders.confirmation', $order->order_number))
            ->assertOk()
            ->assertSeeText($order->order_number)
            ->assertSeeText('+62 812-3456-7890')
            ->assertSee('https://wa.me/6281234567890', false)
            ->assertSee(rawurlencode($order->order_number), false);
    }

    public function test_authenticated_checkout_attaches_order_to_the_customer_account(): void
    {
        $product = $this->createPreorder();
        $customer = User::factory()->create();
        $this->actingAs($customer)->withSession(['cart' => [$product->id => 1]])
            ->post(route('checkout.store'), [
                ...$this->validContactDetails(),
                'preorder_units' => [
                    $product->id => [
                        1 => ['description' => 'Custom bead pattern', 'reference_photo' => UploadedFile::fake()->image('reference.png')],
                    ],
                ],
            ])->assertRedirect();

        $this->assertSame($customer->id, Order::firstOrFail()->user_id);
    }

    public function test_private_customization_photo_is_only_available_to_owner_or_admin(): void
    {
        Storage::fake('local');
        $product = $this->createPreorder();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($owner)->withSession(['cart' => [$product->id => 1]])
            ->post(route('checkout.store'), [
                ...$this->validContactDetails(),
                'preorder_units' => [
                    $product->id => [
                        1 => ['description' => 'Custom bead pattern', 'reference_photo' => UploadedFile::fake()->image('private.png')],
                    ],
                ],
            ]);

        $customization = OrderItem::firstOrFail()->customizations()->firstOrFail();

        $this->get(route('order-customizations.photo', $customization))->assertOk();
        $this->actingAs($other)->get(route('order-customizations.photo', $customization))->assertForbidden();
        auth()->logout();
        $this->get(route('order-customizations.photo', $customization))->assertRedirect('/login');
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('order-customizations.photo', $customization))
            ->assertOk();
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

    private function createPreorder(): Product
    {
        return Product::create([
            'name' => 'Custom Bracelet',
            'slug' => 'custom-bracelet',
            'description' => 'Custom made beaded bracelet.',
            'price' => '40000.00',
            'availability' => 'preorder',
            'stock_quantity' => null,
            'preorder_note' => 'Made to order.',
            'is_active' => true,
        ]);
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StoreSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderDataModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_users_default_to_customer_role(): void
    {
        $user = User::factory()->create();

        $this->assertTrue(Schema::hasColumn('users', 'role'));
        $this->assertSame('customer', $user->fresh()->role);
    }

    public function test_order_schema_keeps_legacy_guest_orders_and_items_valid(): void
    {
        $this->assertTrue(Schema::hasColumn('orders', 'user_id'));
        $this->assertTrue(Schema::hasColumn('order_items', 'availability'));

        $order = Order::create([
            'order_number' => 'LEGACYORDER1234',
            'customer_name' => 'Legacy Buyer',
            'whatsapp' => '08123456789',
            'address' => 'Legacy Street',
            'subtotal' => '100.00',
        ]);
        $item = $order->items()->create([
            'product_id' => null,
            'product_name' => 'Legacy Product',
            'unit_price' => '100.00',
            'quantity' => 1,
        ]);

        $this->assertNull($order->fresh()->user_id);
        $this->assertNull($item->fresh()->availability);
    }

    public function test_store_settings_can_be_saved_and_retrieved_by_key(): void
    {
        StoreSetting::setValue('whatsapp_number', '+628123456789');

        $this->assertSame('+628123456789', StoreSetting::valueFor('whatsapp_number'));
        $this->assertNull(StoreSetting::valueFor('missing'));
    }

    public function test_user_order_and_order_item_customization_relationships_round_trip(): void
    {
        $user = User::factory()->create();
        $order = Order::create([
            'order_number' => 'CUSTOMORDER1234',
            'user_id' => $user->id,
            'customer_name' => 'Custom Buyer',
            'whatsapp' => '08123456789',
            'address' => 'Custom Street',
            'subtotal' => '100.00',
        ]);
        $item = $order->items()->create([
            'product_id' => null,
            'product_name' => 'Custom Product',
            'unit_price' => '100.00',
            'quantity' => 1,
        ]);
        $item->customizations()->create([
            'unit_number' => 1,
            'description' => 'Blue and white beads',
            'reference_photo_path' => 'order-references/example.jpg',
        ]);

        $this->assertTrue($user->orders()->whereKey($order->id)->exists());
        $this->assertSame($user->id, $order->user->id);
        $this->assertSame('Blue and white beads', $item->customizations->first()->description);
    }

    public function test_customization_and_store_setting_tables_exist(): void
    {
        $this->assertTrue(Schema::hasTable('order_item_customizations'));
        $this->assertTrue(Schema::hasTable('store_settings'));
        $this->assertTrue(Schema::hasColumn('order_item_customizations', 'unit_number'));
        $this->assertTrue(Schema::hasColumn('order_item_customizations', 'reference_photo_path'));
    }
}

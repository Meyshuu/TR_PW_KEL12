<?php

namespace Tests\Feature;

use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_save_a_valid_whatsapp_number_and_dashboard_warns_when_missing(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSeeText('Atur nomor WhatsApp toko');

        $this->actingAs($admin)
            ->put('/admin/settings', ['whatsapp_number' => '+62 812-3456-7890'])
            ->assertRedirect('/admin/settings');

        $this->assertSame('+62 812-3456-7890', StoreSetting::valueFor('whatsapp_number'));

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertDontSeeText('Atur nomor WhatsApp toko');
    }

    public function test_admin_cannot_save_an_invalid_whatsapp_number(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->from('/admin/settings')
            ->put('/admin/settings', ['whatsapp_number' => 'call me maybe'])
            ->assertSessionHasErrors('whatsapp_number');

        $this->assertNull(StoreSetting::valueFor('whatsapp_number'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_creates_a_customer_even_if_admin_role_is_submitted(): void
    {
        $this->post('/register', [
            'name' => 'New Customer',
            'email' => 'customer@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => 'admin',
        ])->assertRedirect('/account/orders');

        $this->assertDatabaseHas('users', [
            'email' => 'customer@example.test',
            'role' => 'customer',
        ]);
        $this->assertAuthenticatedAs(User::where('email', 'customer@example.test')->firstOrFail());
    }

    public function test_login_regenerates_the_session_and_logout_invalidates_authentication(): void
    {
        $user = User::factory()->create(['password' => Hash::make('secure-password')]);
        $this->get('/login')->assertOk();
        $originalSessionId = session()->getId();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secure-password',
        ])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($originalSessionId, session()->getId());

        $this->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_login_throttles_repeated_invalid_credentials(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'missing@example.test',
                'password' => 'incorrect',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'missing@example.test',
            'password' => 'incorrect',
        ])->assertTooManyRequests();
    }

    public function test_admin_seeder_requires_all_credentials(): void
    {
        config([
            'admin.name' => null,
            'admin.email' => null,
            'admin.password' => null,
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_NAME, ADMIN_EMAIL, and ADMIN_PASSWORD');

        app(AdminSeeder::class)->run();
    }

    public function test_admin_seeder_hashes_password_and_updates_the_configured_identity(): void
    {
        config([
            'admin.name' => 'Store Admin',
            'admin.email' => 'admin@example.test',
            'admin.password' => 'admin-secret-password',
        ]);

        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertTrue(Hash::check('admin-secret-password', $admin->password));
        $this->assertSame(1, User::where('email', 'admin@example.test')->count());
    }

    public function test_public_navigation_offers_registration_and_login(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Daftar')
            ->assertSee('Masuk');
    }
}

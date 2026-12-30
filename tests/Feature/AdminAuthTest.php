<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_with_remember_me_checkbox(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('name="username"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="remember"', false);
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'admin',
            'password' => Hash::make('edric_ganteng'),
        ]);

        $response = $this->post('/login', [
            'username' => 'admin',
            'password' => 'edric_ganteng',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_customer_login_redirects_to_client_or_mitra_dashboard_and_blocks_admin_routes(): void
    {
        $client = User::factory()->customer()->create([
            'username' => 'pelanggan_biasa',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'username' => 'pelanggan_biasa',
            'password' => 'secret123',
        ])->assertRedirect(route('portal.client.dashboard'));
        $this->assertAuthenticatedAs($client);
        $this->actingAs($client)->get(route('admin.dashboard'))->assertForbidden();

        $this->post('/logout');

        $mitra = User::factory()->mitra()->create([
            'username' => 'mitra_pt',
            'password' => Hash::make('secret123'),
        ]);

        $this->post('/login', [
            'username' => 'mitra_pt',
            'password' => 'secret123',
        ])->assertRedirect(route('portal.mitra.dashboard'));
        $this->assertAuthenticatedAs($mitra);
        $this->actingAs($mitra)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_turnstile_enforces_server_side_verification_when_enabled(): void
    {
        config([
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => 'test-site-key',
            'services.turnstile.secret_key' => 'test-secret-key',
        ]);

        $admin = User::factory()->admin()->create([
            'username' => 'admin_turnstile',
            'password' => Hash::make('secret123'),
        ]);

        // Missing token rejected
        $this->from('/login')->post('/login', [
            'username' => 'admin_turnstile',
            'password' => 'secret123',
        ])->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();

        Http::fake([
            'challenges.cloudflare.com/*' => Http::sequence()
                ->push(['success' => false], 200)
                ->push(['success' => true], 200),
        ]);

        // Failed remote verification rejected
        $this->from('/login')->post('/login', [
            'username' => 'admin_turnstile',
            'password' => 'secret123',
            'cf-turnstile-response' => 'invalid-token',
        ])->assertSessionHasErrors('cf-turnstile-response');
        $this->assertGuest();

        // Successful remote verification passes
        $this->post('/login', [
            'username' => 'admin_turnstile',
            'password' => 'secret123',
            'cf-turnstile-response' => 'valid-token',
        ])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_authenticated_user_can_log_out(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/logout')->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_admin_user_seeder_is_idempotent(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $admin = User::where('username', 'admin@kardiputramotor.com')->firstOrFail();
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('password', $admin->password));

        $mitra = User::where('username', 'mitra_logistik')->firstOrFail();
        $this->assertSame(UserRole::Customer, $mitra->role);
    }
}

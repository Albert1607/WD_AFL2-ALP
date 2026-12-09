<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_do_not_display_a_login_button(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee(route('login'), false);
    }

    public function test_login_page_renders_successfully(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Masuk ke Panel Admin');
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
    }

    public function test_admin_can_log_in_and_is_redirected_to_intended_admin_page(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
        ]);

        // Visit an admin route first to store intended URL
        $this->get('/admin/layanan/create')->assertRedirect(route('login'));

        $response = $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'secret123',
        ]);

        $response->assertRedirect(route('admin.layanan.create'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Email atau kata sandi yang Anda masukkan salah.',
        ]);
        $this->assertGuest();
    }

    public function test_login_validates_required_and_email_format_fields(): void
    {
        $emptyResponse = $this->from('/login')->post('/login', []);

        $emptyResponse->assertRedirect('/login');
        $emptyResponse->assertSessionHasErrors([
            'email' => 'Email wajib diisi.',
            'password' => 'Kata sandi wajib diisi.',
        ]);

        $invalidEmailResponse = $this->from('/login')->post('/login', [
            'email' => 'not-an-email',
            'password' => 'secret123',
        ]);

        $invalidEmailResponse->assertRedirect('/login');
        $invalidEmailResponse->assertSessionHasErrors([
            'email' => 'Format email tidak valid.',
        ]);
    }

    public function test_login_is_rate_limited_after_too_many_attempts(): void
    {
        User::factory()->admin()->create([
            'email' => 'throttle@example.com',
            'password' => Hash::make('secret123'),
        ]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'throttle@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(302);
        }

        $this->post('/login', [
            'email' => 'throttle@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_authenticated_user_can_log_out(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post('/logout');

        $response->assertRedirect(route('home'));
        $this->assertGuest();
    }

    public function test_authenticated_user_cannot_visit_guest_login_route(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->get('/login');

        $response->assertRedirect();
    }

    public function test_is_admin_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => 'secret123',
            'is_admin' => true,
        ]);

        $this->assertFalse($user->fresh()->isAdmin());
    }

    public function test_admin_user_seeder_creates_admin_account_idempotently(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::where('email', 'admin@kardiputramotor.com')->count());
        $this->assertSame(1, User::where('email', 'admin')->count());

        $defaultAdmin = User::where('email', 'admin@kardiputramotor.com')->firstOrFail();

        $this->assertTrue($defaultAdmin->isAdmin());
        $this->assertTrue(Hash::check('password', $defaultAdmin->password));

        $secondAdmin = User::where('email', 'admin')->firstOrFail();

        $this->assertTrue($secondAdmin->isAdmin());
        $this->assertTrue(Hash::check('edric_ganteng', $secondAdmin->password));
    }
}

<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthAndRegisterTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_clicking_booking_is_redirected_to_login_and_returned_after_register(): void
    {
        $service = Product::factory()->service()->create(['slug' => 'servis-berkala-test']);
        $bookingUrl = route('portal.bookings.create', ['product_id' => $service->product_id]);

        // Guest hits booking URL -> redirected to login with intended URL saved
        $this->get($bookingUrl)->assertRedirect(route('login'));

        // Guest sees contextual booking prompt on /login
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertSee('lanjutkan booking servis');

        // Guest registers -> created as CUSTOMER and redirected back to intended booking URL
        $response = $this->post(route('register.store'), [
            'name' => 'Andi Wijaya',
            'email' => 'andi@example.com',
            'phone_number' => '08123450000',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect($bookingUrl);
        $user = User::where('email', 'andi@example.com')->firstOrFail();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_redirect_fails_gracefully_when_credentials_are_not_configured(): void
    {
        config([
            'services.google.client_id' => '',
            'services.google.client_secret' => '',
        ]);

        $this->get(route('auth.google.redirect'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
    }

    public function test_google_callback_creates_customer_account_and_returns_to_intended_booking(): void
    {
        $service = Product::factory()->service()->create();
        $bookingUrl = route('portal.bookings.create', ['product_id' => $service->product_id]);

        // Save intended booking URL in session
        $this->get($bookingUrl)->assertRedirect(route('login'));

        $socialiteUser = (new SocialiteUser)->map([
            'id' => 'google-uid-999111',
            'name' => 'Dewi Lestari',
            'email' => 'dewi.lestari@gmail.com',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect($bookingUrl);
        $user = User::where('google_id', 'google-uid-999111')->firstOrFail();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertSame('dewi.lestari@gmail.com', $user->email);
        $this->assertNull($user->phone_number);
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_callback_links_existing_email_preserving_role_and_blocks_soft_deleted_users(): void
    {
        $existingAdmin = User::factory()->admin()->create([
            'email' => 'owner@kardiputramotor.com',
            'google_id' => null,
        ]);

        $adminGoogle = (new SocialiteUser)->map([
            'id' => 'google-admin-1',
            'name' => 'Owner KPM',
            'email' => 'owner@kardiputramotor.com',
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($adminGoogle);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $this->get(route('auth.google.callback'))->assertRedirect(route('admin.dashboard'));
        $this->assertSame('google-admin-1', $existingAdmin->fresh()->google_id);
        $this->assertSame(UserRole::Admin, $existingAdmin->fresh()->role);

        $this->post(route('logout'));

        // Soft-deleted user cannot log in via Google
        $deletedUser = User::factory()->customer()->create([
            'email' => 'archived@gmail.com',
            'google_id' => 'google-archived-1',
        ]);
        $deletedUser->delete();

        $deletedGoogle = (new SocialiteUser)->map([
            'id' => 'google-archived-1',
            'name' => 'Archived User',
            'email' => 'archived@gmail.com',
        ]);

        $provider2 = Mockery::mock(Provider::class);
        $provider2->shouldReceive('user')->once()->andReturn($deletedGoogle);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider2);

        $this->get(route('auth.google.callback'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_google_user_can_update_whatsapp_in_profile_or_inline_during_booking(): void
    {
        $user = User::factory()->customer()->create(['phone_number' => null]);

        // Update via /portal/profile
        $this->actingAs($user)
            ->put(route('portal.profile.update'), [
                'name' => 'Dewi Updated',
                'phone_number' => '081234567899',
            ])
            ->assertRedirect(route('portal.profile.edit'));

        $this->assertSame('081234567899', $user->fresh()->phone_number);

        // Inline phone save during booking for another Google user without phone
        $user2 = User::factory()->customer()->create(['phone_number' => null]);
        $vehicle = Vehicle::factory()->create(['user_id' => $user2->user_id]);
        $service = Product::factory()->service()->create();

        $this->actingAs($user2)
            ->post(route('portal.bookings.store'), [
                'vehicle_id' => $vehicle->vehicle_id,
                'booking_date' => now()->addDay()->toDateString(),
                'phone_number' => '085511223344',
                'items' => [['product_id' => $service->product_id, 'quantity' => 1]],
            ])
            ->assertRedirect();

        $this->assertSame('085511223344', $user2->fresh()->phone_number);
    }
}

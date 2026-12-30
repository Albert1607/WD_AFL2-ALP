<?php

namespace App\Http\Controllers\Auth;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;
use Throwable;

class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect()
                ->route('login')
                ->withErrors(['username' => 'Login dengan Google belum dikonfigurasi pada server. Silakan masuk menggunakan email/username atau hubungi Admin.']);
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable) {
            return redirect()
                ->route('login')
                ->withErrors(['username' => 'Proses masuk dengan Google dibatalkan atau gagal. Silakan coba lagi.']);
        }

        $googleId = (string) $googleUser->getId();
        $email = $googleUser->getEmail();
        $name = trim((string) ($googleUser->getName() ?: $googleUser->getNickname() ?: 'Pelanggan Google'));
        $avatar = $googleUser->getAvatar();

        $user = User::withTrashed()->where('google_id', $googleId)->first();

        if (! $user && $email) {
            $user = User::withTrashed()->where('email', $email)->first();
        }

        if ($user && $user->trashed()) {
            return redirect()
                ->route('login')
                ->withErrors(['username' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi Admin Kardi Putra Motor.']);
        }

        if ($user && $user->isMitra()) {
            return redirect()
                ->route('login')
                ->withErrors(['username' => 'Akun Mitra Perusahaan wajib masuk menggunakan Email dan Kata Sandi manual (tidak menggunakan login Google).']);
        }

        if ($user) {
            $user->google_id = $googleId;
            if ($avatar) {
                $user->avatar = $avatar;
            }
            $user->email_verified_at ??= now();
            $user->save();
        } else {
            $user = new User([
                'name' => Str::limit($name, 100, ''),
                'username' => $this->generateUniqueUsername($email ?: $name),
                'email' => $email,
                'google_id' => $googleId,
                'avatar' => $avatar,
                'password' => Hash::make(Str::random(32)),
            ]);
            $user->role = UserRole::Customer;
            $user->customer_type = CustomerType::Personal;
            $user->email_verified_at = now();
            $user->save();
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        $redirect = redirect()->intended(route('portal.client.dashboard'));

        if (! $user->phone_number) {
            $redirect->with('success', 'Berhasil masuk dengan Google! Lengkapi Nomor WhatsApp Anda di Profil atau saat booking agar notifikasi servis terkirim lancar.');
        }

        return $redirect;
    }

    private function generateUniqueUsername(string $seed): string
    {
        $base = Str::of($seed)->before('@')->slug('_')->limit(70, '')->toString();
        if ($base === '') {
            $base = 'customer';
        }

        $candidate = $base;
        $counter = 1;

        while (User::withTrashed()->where('username', $candidate)->exists()) {
            $candidate = "{$base}_{$counter}";
            $counter++;
        }

        return $candidate;
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\TurnstileToken;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'cf-turnstile-response' => [new TurnstileToken],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk ke akun Anda.',
            'phone_number.required' => 'Nomor WhatsApp wajib diisi untuk notifikasi servis.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user = new User([
            'name' => $validated['name'],
            'username' => $this->generateUniqueUsername($validated['email']),
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'],
            'password' => $validated['password'],
        ]);
        $user->role = UserRole::Customer;
        $user->email_verified_at = now();
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->intended(route('portal.orders.index'))
            ->with('success', "Selamat datang, {$user->name}! Akun Anda berhasil dibuat.");
    }

    private function generateUniqueUsername(string $email): string
    {
        $base = Str::of($email)->before('@')->slug('_')->limit(70, '')->toString();
        if ($base === '') {
            $base = 'pelanggan';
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

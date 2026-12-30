<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\TurnstileToken;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
            'cf-turnstile-response' => [new TurnstileToken],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.string' => 'Username harus berupa teks.',
            'username.max' => 'Username maksimal 255 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.string' => 'Kata sandi harus berupa teks.',
        ]);

        $remember = $request->boolean('remember');
        $login = $validated['username'];

        $attempted = Auth::attempt([
            'username' => $login,
            'password' => $validated['password'],
        ], $remember);

        if (! $attempted && filter_var($login, FILTER_VALIDATE_EMAIL)) {
            $attempted = Auth::attempt([
                'email' => $login,
                'password' => $validated['password'],
            ], $remember);
        }

        if (! $attempted) {
            return back()
                ->withErrors(['username' => 'Username atau kata sandi yang Anda masukkan salah.'])
                ->onlyInput('username');
        }

        $request->session()->regenerate();

        /** @var User $user */
        $user = Auth::user();

        if ($user->isAdmin()) {
            return redirect()->intended(route('admin.dashboard'));
        }

        if ($user->isMitra()) {
            return redirect()->intended(route('portal.mitra.dashboard'));
        }

        return redirect()->intended(route('portal.client.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

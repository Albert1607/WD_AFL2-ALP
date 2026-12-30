<?php

namespace App\Http\Controllers\Auth;

use App\Enums\CustomerType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\TurnstileToken;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function create(Request $request): View
    {
        $activeType = strtoupper((string) $request->query('type', 'PERSONAL')) === 'MITRA'
            ? CustomerType::Mitra
            : CustomerType::Personal;

        return view('auth.register', compact('activeType'));
    }

    public function store(Request $request): RedirectResponse
    {
        $isMitra = strtoupper((string) $request->input('account_type', 'PERSONAL')) === CustomerType::Mitra->value;

        $validated = $request->validate([
            'account_type' => ['nullable', Rule::in([CustomerType::Personal->value, CustomerType::Mitra->value])],
            'name' => [$isMitra ? 'nullable' : 'required', 'string', 'max:100'],
            'company_name' => [$isMitra ? 'required' : 'nullable', 'string', 'max:150'],
            'company_address' => [$isMitra ? 'required' : 'nullable', 'string', 'max:255'],
            'company_pic_name' => [$isMitra ? 'required' : 'nullable', 'string', 'max:100'],
            'company_npwp' => ['nullable', 'string', 'max:50'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'cf-turnstile-response' => [new TurnstileToken],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'company_name.required' => 'Nama perusahaan wajib diisi untuk akun Mitra.',
            'company_address.required' => 'Alamat perusahaan wajib diisi untuk akun Mitra.',
            'company_pic_name.required' => 'Nama PIC / Akuntan perusahaan wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk ke akun Anda.',
            'phone_number.required' => 'Nomor WhatsApp wajib diisi untuk notifikasi servis.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $displayName = $isMitra
            ? (string) $validated['company_name']
            : (string) $validated['name'];

        $user = new User([
            'name' => Str::limit($displayName, 100, ''),
            'username' => $this->generateUniqueUsername($validated['email']),
            'email' => $validated['email'],
            'phone_number' => $validated['phone_number'],
            'company_name' => $isMitra ? $validated['company_name'] : null,
            'company_address' => $isMitra ? $validated['company_address'] : null,
            'company_pic_name' => $isMitra ? $validated['company_pic_name'] : null,
            'company_npwp' => $isMitra ? ($validated['company_npwp'] ?? null) : null,
            'password' => $validated['password'],
        ]);
        $user->role = UserRole::Customer;
        $user->customer_type = $isMitra ? CustomerType::Mitra : CustomerType::Personal;
        $user->email_verified_at = now();
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        $defaultRoute = $isMitra ? route('portal.mitra.dashboard') : route('portal.client.dashboard');

        return redirect()
            ->intended($defaultRoute)
            ->with('success', "Selamat datang, {$user->displayCompanyOrName()}! Akun Anda berhasil dibuat.");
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

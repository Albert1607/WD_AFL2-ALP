<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

class TurnstileToken implements ValidationRule
{
    public bool $implicit = true;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! config('services.turnstile.enabled', false)) {
            return;
        }

        if (! is_string($value) || trim($value) === '') {
            $fail('Verifikasi anti-bot Cloudflare Turnstile wajib diselesaikan.');

            return;
        }

        $secret = (string) config('services.turnstile.secret_key', '');
        if ($secret === '') {
            $fail('Konfigurasi Cloudflare Turnstile belum lengkap.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => $secret,
                    'response' => $value,
                    'remoteip' => request()->ip(),
                ]);

            if (! $response->successful() || ! (bool) $response->json('success', false)) {
                $fail('Verifikasi Cloudflare Turnstile gagal atau kedaluwarsa. Silakan coba lagi.');
            }
        } catch (Throwable) {
            $fail('Tidak dapat memverifikasi Cloudflare Turnstile saat ini. Silakan coba lagi.');
        }
    }
}

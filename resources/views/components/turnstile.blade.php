{{-- Reusable Cloudflare Turnstile anti-bot widget --}}
@if(config('services.turnstile.enabled') && config('services.turnstile.site_key'))
    @once
        @push('head')
            <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
        @endpush
    @endonce

    <div class="flex flex-col gap-2">
        <div class="cf-turnstile"
             data-sitekey="{{ config('services.turnstile.site_key') }}"
             data-theme="dark"></div>
        @error('cf-turnstile-response')
            <p class="text-xs text-red-400" role="alert">{{ $message }}</p>
        @enderror
    </div>
@else
    @error('cf-turnstile-response')
        <p class="text-xs text-red-400" role="alert">{{ $message }}</p>
    @enderror
@endif

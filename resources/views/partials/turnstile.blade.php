@php
    $turnstileService = app(\App\Services\TurnstileService::class);
    $turnstileField = \App\Services\TurnstileService::RESPONSE_FIELD;
@endphp
@if($turnstileService->isActive())
    <div class="space-y-1.5">
        <div class="cf-turnstile flex justify-center"
             data-sitekey="{{ $turnstileService->siteKey() }}"
             data-action="{{ $action }}"
             data-theme="{{ $theme ?? 'light' }}"
             data-language="id"
             data-response-field-name="{{ $turnstileField }}"></div>
        @error($turnstileField)
            <p class="text-[11px] font-semibold text-rose-600 text-center">{{ $message }}</p>
        @enderror
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer nonce="{{ $cspNonce }}"></script>
    </div>
@endif

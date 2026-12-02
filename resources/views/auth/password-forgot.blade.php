<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple heading="Reset your password" subheading="Verify your account using your registered email and authenticator app." :logo="true" />
            @if ($errors->any())
                <div class="mb-4 rounded-lg bg-danger-50 p-3 text-sm text-danger-700 dark:bg-danger-400/10 dark:text-danger-300">
                    {{ $errors->first() }}
                </div>
            @endif
            <form method="POST" action="{{ route('password-management.reset', ['panel' => $panel]) }}" class="space-y-4">
                @csrf
                <div><label for="email" class="fi-fo-field-wrp-label">Registered email address</label><input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" class="fi-input w-full" /></div>
                <div><label for="code" class="fi-fo-field-wrp-label">Authenticator code</label><input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" class="fi-input w-full" /></div>
                <div><label for="password" class="fi-fo-field-wrp-label">New password</label><input id="password" name="password" type="password" minlength="12" required autocomplete="new-password" class="fi-input w-full" /></div>
                <div><label for="password_confirmation" class="fi-fo-field-wrp-label">Confirm new password</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required autocomplete="new-password" class="fi-input w-full" /></div>
                <x-filament::button type="submit" class="w-full">Reset password</x-filament::button>
            </form>
            <div class="mt-5 text-center text-sm"><a class="fi-link" href="{{ $panel === 'admin' ? url('/login') : url('/developer/login') }}">Back to sign in</a></div>
        </div>
    </div>
</x-filament-panels::layout.simple>

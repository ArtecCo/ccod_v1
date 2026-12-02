@push('scripts')
    <script>
        document.title = @js('Reset your password - ' . trim(strip_tags(filament()->getBrandName())));
    </script>
@endpush

<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple heading="Reset your password" subheading="Verify your account using your registered email and authenticator app." :logo="true" />

            @if ($errors->any())
                <div class="fi-alert mb-4 rounded-lg p-3 text-sm">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password-management.reset.'.$panel) }}" class="fi-sc-form space-y-5">
                @csrf

                <div class="fi-fo-field-wrp">
                    <label for="email" class="fi-fo-field-wrp-label">Registered email address</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email" />
                    </x-filament::input.wrapper>
                </div>

                <div class="fi-fo-field-wrp">
                    <label for="code" class="fi-fo-field-wrp-label">Authenticator code</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="code" name="code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autocomplete="one-time-code" />
                    </x-filament::input.wrapper>
                </div>

                <div class="fi-fo-field-wrp">
                    <label for="password" class="fi-fo-field-wrp-label">New password</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="password" name="password" type="password" minlength="12" required autocomplete="new-password" />
                    </x-filament::input.wrapper>
                </div>

                <div class="fi-fo-field-wrp">
                    <label for="password_confirmation" class="fi-fo-field-wrp-label">Confirm new password</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="password_confirmation" name="password_confirmation" type="password" minlength="12" required autocomplete="new-password" />
                    </x-filament::input.wrapper>
                </div>

                <x-filament::button type="submit" class="w-full">Reset password</x-filament::button>
            </form>

            <div class="mt-5 text-center text-sm">
                <a class="fi-link" href="{{ $panel === 'admin' ? url('/login') : url('/developer/login') }}">Back to sign in</a>
            </div>
        </div>
    </div>
</x-filament-panels::layout.simple>

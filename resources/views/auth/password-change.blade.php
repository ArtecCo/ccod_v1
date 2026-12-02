@push('scripts')
    <script>
        document.title = @js('Change your password - ' . trim(strip_tags(filament()->getBrandName())));
    </script>
@endpush

<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple heading="Change your password" subheading="Confirm your current password and verify with your authenticator app." :logo="true" />

            @if (session('status'))
                <div class="fi-alert mb-4 rounded-lg p-3 text-sm">{{ session('status') }}</div>
            @endif

            @if ($errors->any())
                <div class="fi-alert mb-4 rounded-lg p-3 text-sm">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password-management.update.'.$panel) }}" class="fi-sc-form space-y-5">
                @csrf

                <div class="fi-fo-field-wrp">
                    <label for="current_password" class="fi-fo-field-wrp-label">Current password</label>
                    <x-filament::input.wrapper>
                        <x-filament::input id="current_password" name="current_password" type="password" required autocomplete="current-password" />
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

                <x-filament::button type="submit" class="w-full">Update password</x-filament::button>
            </form>
        </div>
    </div>
</x-filament-panels::layout.simple>

<x-filament-panels::page.simple
    heading="Complete your registration"
    subheading="Set up your CCOD account using the invitation sent to you."
>
    <form method="POST" action="{{ route('invitations.register.store', ['token' => $token]) }}" class="fi-sc-form">
        @csrf

        <div class="space-y-6">
            <div class="fi-fo-field-wrp">
                <label for="email" class="fi-fo-field-wrp-label">
                    <span class="fi-fo-field-wrp-label-text">Invited email address</span>
                </label>
                <div class="fi-fo-field-wrp-input">
                    <x-filament::input.wrapper>
                        <x-filament::input id="email" type="email" value="{{ $invitation->email }}" readonly disabled />
                    </x-filament::input.wrapper>
                </div>
                <p class="fi-fo-field-wrp-hint">This email address is linked to your invitation and cannot be changed.</p>
            </div>

            <div class="fi-fo-field-wrp">
                <label for="name" class="fi-fo-field-wrp-label">
                    <span class="fi-fo-field-wrp-label-text">Full name</span>
                </label>
                <div class="fi-fo-field-wrp-input">
                    <x-filament::input.wrapper :valid="! $errors->has('name')">
                        <x-filament::input id="name" name="name" type="text" :value="old('name')" maxlength="255" autocomplete="name" required autofocus />
                    </x-filament::input.wrapper>
                </div>
                @error('name') <p class="fi-fo-field-wrp-error-message">{{ $message }}</p> @enderror
            </div>

            <div class="fi-fo-field-wrp">
                <label for="password" class="fi-fo-field-wrp-label">
                    <span class="fi-fo-field-wrp-label-text">Password</span>
                </label>
                <div class="fi-fo-field-wrp-input">
                    <x-filament::input.wrapper :valid="! $errors->has('password')">
                        <x-filament::input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required />
                    </x-filament::input.wrapper>
                </div>
                <p class="fi-fo-field-wrp-hint">Use at least 12 characters.</p>
                @error('password') <p class="fi-fo-field-wrp-error-message">{{ $message }}</p> @enderror
            </div>

            <div class="fi-fo-field-wrp">
                <label for="password_confirmation" class="fi-fo-field-wrp-label">
                    <span class="fi-fo-field-wrp-label-text">Confirm password</span>
                </label>
                <div class="fi-fo-field-wrp-input">
                    <x-filament::input.wrapper>
                        <x-filament::input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required />
                    </x-filament::input.wrapper>
                </div>
            </div>
        </div>

        <div class="fi-sc-form-actions mt-6">
            <x-filament::button type="submit" class="w-full">
                Create account
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page.simple>

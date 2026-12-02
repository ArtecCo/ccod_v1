<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple
                heading="Complete your registration"
                subheading="Set up your CCOD account using the invitation sent to you."
                :logo="true"
            />

            <form method="POST" action="{{ route('invitations.register.store', ['token' => $token]) }}" class="fi-sc-form">
                @csrf

                <div class="grid gap-y-6">
                    <div class="fi-fo-field">
                        <div class="fi-fo-field-label-col">
                            <div class="fi-fo-field-label-ctn">
                                <label for="email" class="fi-fo-field-label">
                                    <span class="fi-fo-field-label-content">Invited email address</span>
                                </label>
                            </div>
                        </div>
                        <div class="fi-fo-field-content-col">
                            <div class="fi-fo-field-content">
                                <x-filament::input.wrapper>
                                    <x-filament::input id="email" type="email" :value="$invitation->email" readonly disabled />
                                </x-filament::input.wrapper>
                            </div>
                            <p class="fi-fo-field-wrp-hint" style="font-size: 0.75rem !important; line-height: 1rem !important;">
                                This email address is linked to your invitation and cannot be changed.
                            </p>
                        </div>
                    </div>

                    <div class="fi-fo-field">
                        <div class="fi-fo-field-label-col">
                            <div class="fi-fo-field-label-ctn">
                                <label for="name" class="fi-fo-field-label">
                                    <span class="fi-fo-field-label-content">Full name</span>
                                </label>
                            </div>
                        </div>
                        <div class="fi-fo-field-content-col">
                            <div class="fi-fo-field-content">
                                <x-filament::input.wrapper :valid="! $errors->has('name')">
                                    <x-filament::input id="name" name="name" type="text" :value="old('name')" maxlength="255" autocomplete="name" required autofocus />
                                </x-filament::input.wrapper>
                            </div>
                            @error('name')
                                <p class="fi-fo-field-wrp-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="fi-fo-field">
                        <div class="fi-fo-field-label-col">
                            <div class="fi-fo-field-label-ctn">
                                <label for="password" class="fi-fo-field-label">
                                    <span class="fi-fo-field-label-content">Password</span>
                                </label>
                            </div>
                        </div>
                        <div class="fi-fo-field-content-col">
                            <div class="fi-fo-field-content">
                                <x-filament::input.wrapper :valid="! $errors->has('password')">
                                    <x-filament::input id="password" name="password" type="password" minlength="12" autocomplete="new-password" required />
                                </x-filament::input.wrapper>
                            </div>
                            <p class="fi-fo-field-wrp-hint" style="font-size: 0.75rem !important; line-height: 1rem !important;">Use at least 12 characters.</p>
                            @error('password')
                                <p class="fi-fo-field-wrp-error-message">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="fi-fo-field">
                        <div class="fi-fo-field-label-col">
                            <div class="fi-fo-field-label-ctn">
                                <label for="password_confirmation" class="fi-fo-field-label">
                                    <span class="fi-fo-field-label-content">Confirm password</span>
                                </label>
                            </div>
                        </div>
                        <div class="fi-fo-field-content-col">
                            <div class="fi-fo-field-content">
                                <x-filament::input.wrapper>
                                    <x-filament::input id="password_confirmation" name="password_confirmation" type="password" minlength="12" autocomplete="new-password" required />
                                </x-filament::input.wrapper>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="fi-sc-form-actions mt-6">
                    <x-filament::button type="submit" style="width: 100%">
                        Create account
                    </x-filament::button>
                </div>
            </form>
        </div>
    </div>
</x-filament-panels::layout.simple>

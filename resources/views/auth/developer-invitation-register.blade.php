@push('scripts')
    <script>
        document.title = @js('Create your Developer account - ' . trim(strip_tags(filament()->getBrandName())));
    </script>
@endpush

<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple heading="Create your Developer account" subheading="Complete registration using your CCOD Developer invitation." :logo="true" />
            <form method="POST" action="{{ route('developer-invitations.register.store', ['token' => $token]) }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="fi-fo-field-wrp-label">Invited email address</label>
                    <input id="email" type="email" value="{{ $invitation->email }}" disabled class="fi-input w-full" />
                </div>
                <div>
                    <label for="name" class="fi-fo-field-wrp-label">Full name</label>
                    <input id="name" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name" autofocus class="fi-input w-full" />
                    @error('name')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="fi-fo-field-wrp-label">Password</label>
                    <input id="password" name="password" type="password" required minlength="12" autocomplete="new-password" class="fi-input w-full" />
                    <p class="text-xs text-gray-500">Use at least 12 characters.</p>
                    @error('password')<p class="text-sm text-danger-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="fi-fo-field-wrp-label">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" autocomplete="new-password" class="fi-input w-full" />
                </div>
                <x-filament::button type="submit" class="w-full">Create Developer account</x-filament::button>
            </form>
        </div>
    </div>
</x-filament-panels::layout.simple>

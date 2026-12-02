@push('scripts')
    <script>
        document.title = @js('Developer account created - ' . trim(strip_tags(filament()->getBrandName())));
    </script>
@endpush

<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple heading="Developer account created" subheading="Your CCOD Developer account is ready." :logo="true" />
            <div class="space-y-4 text-sm text-gray-600 dark:text-gray-400">
                <p>Your Developer account has been created successfully.</p>
                <p>On your first sign-in, you must enrol an authenticator app and verify a code before accessing the Developer portal.</p>
            </div>
            <div class="mt-6"><x-filament::button tag="a" :href="url('/developer/login')" class="w-full">Continue to Developer sign in</x-filament::button></div>
        </div>
    </div>
</x-filament-panels::layout.simple>

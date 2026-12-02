<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple heading="Account created successfully" subheading="Your CCOD account is ready." :logo="true" />
            <div class="space-y-4 text-sm text-gray-600 dark:text-gray-400">
                <p>Your account has been created successfully.</p>
                <p>On your first sign-in, you must set up an authenticator app and verify a code before accessing CCOD.</p>
                <p>Your team and role access will be assigned separately by an authorized administrator.</p>
            </div>
            <div class="mt-6"><x-filament::button tag="a" :href="url('/login')" class="w-full">Continue to sign in</x-filament::button></div>
        </div>
    </div>
</x-filament-panels::layout.simple>

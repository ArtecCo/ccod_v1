<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple heading="Invitation unavailable" subheading="This invitation can no longer be used." :logo="true" />
            <div class="space-y-4 text-sm text-gray-600 dark:text-gray-400">
                <p>This invitation is invalid, has expired, has already been used, or has been revoked.</p>
                <p>Please contact the person who invited you and request a new invitation.</p>
            </div>
            <div class="mt-6"><x-filament::button tag="a" :href="url('/admin/login')" color="gray" outlined class="w-full">Return to sign in</x-filament::button></div>
        </div>
    </div>
</x-filament-panels::layout.simple>

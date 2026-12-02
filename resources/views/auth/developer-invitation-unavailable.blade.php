<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple heading="Invitation unavailable" subheading="This Developer invitation can no longer be used." :logo="true" />
            <p class="text-sm text-gray-600 dark:text-gray-400">This invitation is invalid, expired, already used, or revoked. Contact the person who invited you to request a new invitation.</p>
            <div class="mt-6"><x-filament::button tag="a" :href="url('/developer/login')" color="gray" outlined class="w-full">Return to Developer sign in</x-filament::button></div>
        </div>
    </div>
</x-filament-panels::layout.simple>

@push('scripts')
    <script>
        document.title = @js('Account created successfully - ' . trim(strip_tags(filament()->getBrandName())));
    </script>
@endpush

<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <style>
                .fi-simple-page-content .fi-simple-header-heading {
                    font-size: 1.35rem;
                    font-weight: 700;
                    letter-spacing: -0.035em;
                    line-height: 1.25;
                }

                .fi-simple-page-content .fi-simple-header-subheading {
                    margin-top: 0.45rem;
                    color: rgb(161 161 170);
                    font-size: 0.875rem;
                    font-weight: 500;
                    letter-spacing: 0.005em;
                    line-height: 1.6;
                }

                .fi-simple-page-content .invitation-success-copy {
                    color: rgb(212 212 216);
                    font-size: 0.925rem;
                    line-height: 1.75;
                    letter-spacing: 0.002em;
                }

                .fi-simple-page-content .invitation-success-copy p + p {
                    margin-top: 0.8rem;
                }

                .fi-simple-page-content .invitation-success-copy p:first-child {
                    color: rgb(244 244 245);
                    font-weight: 600;
                }
            </style>

            <x-filament-panels::header.simple heading="Account created successfully" subheading="Your CCOD account is ready." :logo="true" />

            <div class="invitation-success-copy mt-5">
                <p>Your account has been created successfully.</p>
                <p>On your first sign-in, you must set up an authenticator app and verify a code before accessing CCOD.</p>
                <p>Your team and role access will be assigned separately by an authorized administrator.</p>
            </div>

            <div class="mt-6"><x-filament::button tag="a" :href="url('/login')" class="w-full">Continue to sign in</x-filament::button></div>
        </div>
    </div>
</x-filament-panels::layout.simple>

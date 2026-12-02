@push('scripts')
    <script>
        document.title = @js('Complete your registration - ' . trim(strip_tags(filament()->getBrandName())));
    </script>
@endpush

<x-filament-panels::layout.simple>
    <div class="fi-simple-page">
        <div class="fi-simple-page-content">
            <x-filament-panels::header.simple
                heading="Complete your registration"
                subheading="Set up your CCOD account using the invitation sent to you."
                :logo="true"
            />
            @livewire(\App\Livewire\Auth\RegisterInvitation::class, ['token' => $token])
        </div>
    </div>
</x-filament-panels::layout.simple>

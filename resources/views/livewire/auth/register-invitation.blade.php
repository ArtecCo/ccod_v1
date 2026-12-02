<div>
    <form wire:submit="register" class="fi-sc-form">
        {{ $this->form }}

        <div class="fi-sc-form-actions">
            <x-filament::button type="submit" class="w-full">
                Create account
            </x-filament::button>
        </div>
    </form>
</div>

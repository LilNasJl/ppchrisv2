<x-filament-panels::page>
    @include('filament.pages.partials.employee-profile-shell-styles')

    <form wire:submit="save" class="employee-details-page-shell">
        {{ $this->form }}

        <div class="employee-details-save-actions">
            <x-filament::button
                type="submit"
                icon="heroicon-o-check"
                wire:loading.attr="disabled"
                wire:target="save"
            >
                Save Changes
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>

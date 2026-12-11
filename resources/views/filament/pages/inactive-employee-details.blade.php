<x-filament-panels::page>
    @include('filament.pages.partials.compact-management-table-styles')
    @include('filament.pages.partials.master-data-theme-styles')

    <div class="master-data-page">
        @livewire(\App\Filament\Widgets\EmployeeDetailsTable::class, [
            'inactiveOnly' => true,
            'returnPageUrl' => \App\Filament\Pages\InactiveEmployeeDetails::getUrl(),
        ], key('inactive-employees-table'))
    </div>
</x-filament-panels::page>

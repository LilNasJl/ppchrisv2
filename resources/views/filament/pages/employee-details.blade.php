<x-filament-panels::page>
    @php
        $summary = $this->getSummaryMetrics();
    @endphp

    @include('filament.pages.partials.compact-management-table-styles')
    @include('filament.pages.partials.master-data-theme-styles')

    <div @class(['master-data-page', 'master-data-branches' => ! $branch && $viewMode === 'branches'])>
        <section class="master-data-kpi-grid" aria-label="Employee summary">
            <div class="master-data-kpi-card">
                <div class="master-data-kpi-top">
                    <span class="master-data-kpi-label">Active Employees</span>
                    <span class="master-data-kpi-icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-s-users" />
                    </span>
                </div>
                <div class="master-data-kpi-value">{{ number_format($summary['active']) }}</div>
            </div>

            <div class="master-data-kpi-card master-data-kpi-card--emerald">
                <div class="master-data-kpi-top">
                    <span class="master-data-kpi-label">Regular / Permanent</span>
                    <span class="master-data-kpi-icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-s-check-badge" />
                    </span>
                </div>
                <div class="master-data-kpi-value">{{ number_format($summary['regular']) }}</div>
            </div>

            <div class="master-data-kpi-card master-data-kpi-card--amber">
                <div class="master-data-kpi-top">
                    <span class="master-data-kpi-label">Probationary</span>
                    <span class="master-data-kpi-icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-s-clock" />
                    </span>
                </div>
                <div class="master-data-kpi-value">{{ number_format($summary['probationary']) }}</div>
            </div>

            <a href="{{ $summary['inactive_url'] }}" class="master-data-kpi-card master-data-kpi-card--slate" title="View Inactive Employees">
                <div class="master-data-kpi-top">
                    <span class="master-data-kpi-label">Inactive Records</span>
                    <span class="master-data-kpi-icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-s-user-minus" />
                    </span>
                </div>
                <div class="master-data-kpi-value">{{ number_format($summary['inactive']) }}</div>
            </a>
        </section>

        @if ($branch)
            @livewire(\App\Filament\Widgets\EmployeeDetailsTable::class, ['branchId' => $branchId])
        @elseif ($viewMode === 'all')
            @livewire(\App\Filament\Widgets\EmployeeDetailsTable::class, [], key('masterdata-all-employees'))
        @else
            @livewire(\App\Filament\Widgets\EmployeeManagementBranchTable::class, ['context' => 'records'])
        @endif
    </div>
</x-filament-panels::page>

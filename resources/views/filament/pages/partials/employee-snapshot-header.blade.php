<header class="ppc-dashboard-group-header {{ $title === 'Attendance & Leave Overview' ? 'ppc-dashboard-group-header-attendance' : '' }} {{ (isset($dashboardActionUrl) || isset($secondaryActionUrl)) ? 'ppc-dashboard-group-header--with-action' : '' }}">
    <div class="ppc-dashboard-group-copy">
        <div class="ppc-dashboard-group-eyebrow-wrap">
            <span class="ppc-dashboard-group-eyebrow">{{ $eyebrow }}</span>
        </div>
        <h2>{{ $title }}</h2>
        @if (filled($description ?? null))
            <p class="ppc-dashboard-group-description">{{ $description }}</p>
        @endif
    </div>
    @if (filled($secondaryActionUrl ?? null) || filled($dashboardActionUrl ?? null))
        <div class="ppc-dashboard-header-actions">
            @if (filled($secondaryActionUrl ?? null))
                <a href="{{ $secondaryActionUrl }}" class="ppc-dashboard-header-action ppc-dashboard-header-action--subtle">
                    <x-filament::icon :icon="$secondaryActionIcon ?? 'heroicon-m-arrow-top-right-on-square'" class="h-4 w-4" />
                    <span class="ppc-dashboard-header-action-text">{{ $secondaryActionLabel ?? 'Open' }}</span>
                </a>
            @endif
            @if (filled($dashboardActionUrl ?? null))
                <a href="{{ $dashboardActionUrl }}" class="ppc-dashboard-header-action" aria-label="{{ $dashboardActionLabel ?? 'Dashboard Analytics' }}" title="{{ $dashboardActionLabel ?? 'View Workforce Analytics' }}">
                    <x-filament::icon :icon="$dashboardActionIcon ?? 'heroicon-m-chart-bar'" class="h-4 w-4" />
                    <span class="ppc-dashboard-header-action-text">{{ $dashboardActionLabel ?? 'Analytics' }}</span>
                </a>
            @endif
        </div>
    @endif
</header>

<section class="ppc-holiday-highlights" aria-labelledby="ppc-holiday-highlights-title">
    <header class="ppc-holiday-highlights-header">
        <div class="ppc-holiday-highlights-title-wrap">
            <span class="ppc-highlight-icon-badge" aria-hidden="true">
                <x-filament::icon icon="heroicon-m-calendar-days" />
            </span>
            <h3 id="ppc-holiday-highlights-title">Holiday Calendar Highlights</h3>
            @if ($holidays->isEmpty())
                <span class="ppc-highlight-inline-dot" aria-hidden="true">&middot;</span>
                <p class="ppc-highlight-inline-empty">No holiday is scheduled for today.</p>
            @endif
        </div>

        <div class="ppc-holiday-highlights-title-wrap">
            <time datetime="{{ $today->toDateString() }}">{{ $today->format('D, M j, Y') }}</time>
            @if (!empty($calendarUrl))
                <a href="{{ $calendarUrl }}" class="ppc-birthday-highlights-link" title="Open Holiday Calendar">
                    <x-filament::icon icon="heroicon-m-calendar" />
                    <span>Calendar</span>
                </a>
            @endif
        </div>
    </header>

    @foreach ($holidays as $holiday)
        <div class="ppc-holiday-highlight-row">
            <div>
                <strong>{{ $holiday->title }}</strong>
                <p>{{ $holiday->type?->type ?? 'Holiday' }} <span aria-hidden="true">&middot;</span> {{ $holiday->branch?->branch_name ?? 'All branches' }}</p>
            </div>
            <span class="ppc-holiday-today">Today</span>
        </div>
    @endforeach
</section>

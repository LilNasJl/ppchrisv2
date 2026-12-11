<section class="ppc-birthday-highlights" aria-labelledby="ppc-birthday-highlights-title" data-dashboard-birthday="true">
    <header class="ppc-birthday-highlights-header">
        <div class="ppc-birthday-highlights-title-wrap">
            <span class="ppc-highlight-icon-badge ppc-highlight-icon-badge--amber" aria-hidden="true">
                <x-filament::icon icon="heroicon-s-cake" />
            </span>
            <h3 id="ppc-birthday-highlights-title">
                @if ($birthdayEmployees->isNotEmpty())
                    Today's Birthday Celebrant{{ $birthdayEmployees->count() > 1 ? 's' : '' }}
                @else
                    Birthday Highlights
                @endif
            </h3>
            @if ($birthdayEmployees->isEmpty())
                <span class="ppc-highlight-inline-dot" aria-hidden="true">&middot;</span>
                <p class="ppc-highlight-inline-empty">No employee birthdays today.</p>
            @else
                <span class="ppc-birthday-highlights-tag">{{ $today->format('M j, Y') }}</span>
            @endif
        </div>

        @if ($calendarUrl)
            <a href="{{ $calendarUrl }}" class="ppc-birthday-highlights-link" title="Open Birthday Calendar">
                <x-filament::icon icon="heroicon-m-calendar" />
                <span>Calendar</span>
            </a>
        @endif
    </header>

    @if ($birthdayEmployees->isNotEmpty())
        <div class="ppc-birthday-cards-grid">
            @foreach ($birthdayEmployees as $celebrant)
                <div class="ppc-birthday-card">
                    <div class="ppc-birthday-person">
                        <div class="ppc-birthday-avatar" aria-hidden="true">
                            @if (!empty($celebrant['avatar']) && !str_contains($celebrant['avatar'], 'default-profile'))
                                <img src="{{ $celebrant['avatar'] }}" alt="{{ $celebrant['name'] }}" />
                            @else
                                <span>{{ $celebrant['initials'] }}</span>
                            @endif
                        </div>
                        <div class="ppc-birthday-meta">
                            <div class="ppc-birthday-name-wrap">
                                <strong>{{ $celebrant['name'] }}</strong>
                                @if ($celebrant['age'])
                                    <span class="ppc-birthday-age-pill">Turning {{ $celebrant['age'] }} today</span>
                                @endif
                            </div>
                            <p>
                                {{ $celebrant['designation'] }}
                                <span aria-hidden="true">&middot;</span>
                                {{ $celebrant['branch'] }}
                            </p>
                        </div>
                    </div>
                    <div class="ppc-birthday-badge-today">
                        <x-filament::icon icon="heroicon-s-sparkles" />
                        <span>Happy Birthday!</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($upcomingBirthdays->isNotEmpty())
        <div class="ppc-birthday-upcoming-strip">
            <span class="ppc-birthday-upcoming-title">Upcoming</span>
            @foreach ($upcomingBirthdays as $upcoming)
                <span class="ppc-birthday-upcoming-pill" title="{{ ($upcoming['full_name'] ?? $upcoming['name']) }} — {{ $upcoming['designation'] }} ({{ $upcoming['branch'] }})">
                    <strong>{{ $upcoming['name'] }}</strong>
                    <span>{{ $upcoming['date'] }}</span>
                </span>
            @endforeach
        </div>
    @endif
</section>

@php
    $initials = $employee
        ? collect([$employee->firstname, $employee->lastname])
            ->filter()
            ->map(fn (string $part): string => strtoupper(substr($part, 0, 1)))
            ->take(2)
            ->implode('')
        : 'EM';
    $employmentType = trim((string) ($employee?->employment_type ?? ''));
    $statusClass = match (true) {
        (bool) $employee?->hasEndedEmployment() => 'is-ended',
        strtoupper($employmentType) === 'PROBATIONARY' => 'is-probationary',
        default => '',
    };
    $subtitleParts = array_values(array_filter([
        $employee?->designation?->title,
        $employee?->department?->name,
        $employee?->branch?->branch_name,
    ]));
@endphp

<header class="employee-record-header">
    <div class="employee-record-header-copy">
        <p class="employee-record-eyebrow">{{ $eyebrow ?? 'WORKFORCE RECORDS' }}</p>

        <div class="employee-record-identity">
            <span class="employee-record-avatar" aria-hidden="true">
                @if ($employee?->user?->profile_photo_url)
                    <img src="{{ $employee->user->profile_photo_url }}" alt="{{ $employee->full_name }}" />
                @else
                    <span>{{ $initials ?: 'EM' }}</span>
                @endif
            </span>

            <div class="employee-record-title-block">
                <div class="employee-record-name-row">
                    <h1>{{ $employee?->full_name ?? 'Employee Details' }}</h1>
                    @if ($employee?->company_id)
                        <span class="employee-record-id-pill">{{ $employee->company_id }}</span>
                    @endif
                    @if ($employmentType !== '')
                        <span class="employee-record-status-pill {{ $statusClass }}">{{ $employmentType }}</span>
                    @endif
                </div>

                @if (! empty($subtitleParts))
                    <div class="employee-record-subtitle">
                        @foreach ($subtitleParts as $index => $part)
                            @if ($index > 0)
                                <span class="employee-record-dot" aria-hidden="true">&middot;</span>
                            @endif
                            <span>{{ $part }}</span>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="employee-record-header-actions">
        <x-filament::actions :actions="$headerActions" />
    </div>
</header>

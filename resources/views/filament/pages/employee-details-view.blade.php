<x-filament-panels::page>
    @php
        $employee = $this->employeeRecord;
        $incompleteCount = $employee ? app(\App\Services\EmployeeProfileCompletionService::class)->total($employee) : 0;
        $accountState = match (true) {
            $employee?->user === null => 'No Account',
            (bool) $employee->user->is_disabled => 'Account Disabled',
            default => 'Account Active',
        };
        $leaveCredits = number_format((float) ($employee?->leave_credits ?? 0), 2);
        $bdayCredits = number_format((float) ($employee?->birthday_leave_credits ?? 0), 2);
    @endphp

    @include('filament.pages.partials.employee-profile-shell-styles')

    <div class="employee-details-page-shell">
        @if ($employee)
            <section class="employee-profile-kpi-grid" aria-label="Employee profile overview">
                <div class="employee-profile-kpi-card">
                    <div class="employee-profile-kpi-top">
                        <span class="employee-profile-kpi-label">Position &amp; Dept</span>
                        <span class="employee-profile-kpi-icon" aria-hidden="true">
                            <x-filament::icon icon="heroicon-s-briefcase" />
                        </span>
                    </div>
                    <div class="employee-profile-kpi-value" title="{{ $employee->designation?->title ?? 'Not assigned' }}">
                        {{ $employee->designation?->title ?? 'Not assigned' }}
                    </div>
                    <div class="employee-profile-kpi-meta" title="{{ $employee->department?->name ?? 'No department' }}">
                        {{ $employee->department?->name ?? 'No department' }}
                    </div>
                </div>

                <div class="employee-profile-kpi-card employee-profile-kpi-card--sky">
                    <div class="employee-profile-kpi-top">
                        <span class="employee-profile-kpi-label">Branch &amp; Tenure</span>
                        <span class="employee-profile-kpi-icon" aria-hidden="true">
                            <x-filament::icon icon="heroicon-s-building-office-2" />
                        </span>
                    </div>
                    <div class="employee-profile-kpi-value" title="{{ $employee->branch?->branch_name ?? 'Unassigned' }}">
                        {{ $employee->branch?->branch_name ?? 'Unassigned' }}
                    </div>
                    <div class="employee-profile-kpi-meta">
                        {{ $employee->tenure ?: ($employee->hired_date ? 'Hired '.$employee->hired_date->format('M d, Y') : 'Hire date not set') }}
                    </div>
                </div>

                <div class="employee-profile-kpi-card employee-profile-kpi-card--emerald">
                    <div class="employee-profile-kpi-top">
                        <span class="employee-profile-kpi-label">Leave Balance</span>
                        <span class="employee-profile-kpi-icon" aria-hidden="true">
                            <x-filament::icon icon="heroicon-s-calendar-days" />
                        </span>
                    </div>
                    <div class="employee-profile-kpi-value">{{ $leaveCredits }} Credits</div>
                    <div class="employee-profile-kpi-meta">{{ $bdayCredits }} Birthday Leave</div>
                </div>

                <div class="employee-profile-kpi-card {{ $incompleteCount > 0 ? 'employee-profile-kpi-card--amber' : 'employee-profile-kpi-card--emerald' }}">
                    <div class="employee-profile-kpi-top">
                        <span class="employee-profile-kpi-label">Record Status</span>
                        <span class="employee-profile-kpi-icon" aria-hidden="true">
                            <x-filament::icon :icon="$incompleteCount > 0 ? 'heroicon-s-exclamation-triangle' : 'heroicon-s-check-badge'" />
                        </span>
                    </div>
                    <div class="employee-profile-kpi-value">
                        {{ $incompleteCount > 0 ? $incompleteCount.' Field'.($incompleteCount === 1 ? '' : 's').' Missing' : 'Profile Complete' }}
                    </div>
                    <div class="employee-profile-kpi-meta">{{ $accountState }}</div>
                </div>
            </section>
        @endif

        {{ $this->form }}
    </div>
</x-filament-panels::page>

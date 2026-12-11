<x-filament-panels::page>
    @php
        $periods = $this->payrollPeriods();
        $branches = $this->branches();
        $selectedPeriod = $this->selectedPeriod();
        $selectedBranch = $this->selectedBranch();
        $rows = $this->filteredEmployeeRows();
        $employeeCount = $rows->count();
        $totalGross = (float) $rows->sum(fn (array $row): float => (float) ($row['gross_pay'] ?? 0));
        $totalDeductions = (float) $rows->sum(fn (array $row): float => (float) ($row['total_deductions'] ?? 0));
        $totalNet = (float) $rows->sum(fn (array $row): float => (float) ($row['net_pay'] ?? 0));
        $adjustedCount = $rows->filter(fn (array $row): bool => (bool) ($row['is_adjusted'] ?? false))->count();
    @endphp

    <style>
        .payroll-workspace {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            width: 100%;
        }

        /* Header Banner (Matching HR Dashboard & DTR) */
        .payroll-topbar {
            position: relative;
            z-index: 20;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem 1.25rem;
            padding: 0.9rem 1.25rem;
            border-radius: 12px;
            border: 1px solid rgba(59, 130, 246, 0.45);
            background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%);
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
            color: #ffffff;
        }

        .payroll-topbar-copy {
            display: flex;
            flex-direction: column;
            gap: 0.18rem;
            min-width: 0;
        }

        .payroll-eyebrow {
            margin: 0;
            color: #93c5fd;
            font-size: 0.65rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            line-height: 1.1;
            text-transform: uppercase;
        }

        .payroll-title {
            margin: 0;
            color: #ffffff;
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -0.015em;
            line-height: 1.2;
        }

        .payroll-actions-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
        }

        .payroll-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            height: 2.1rem;
            padding: 0 0.8rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 700;
            text-decoration: none;
            color: #ffffff;
            background: #2563eb;
            border: 1px solid rgba(147, 197, 253, 0.45);
            transition: background-color 150ms ease, border-color 150ms ease, transform 150ms ease;
            cursor: pointer;
            white-space: nowrap;
        }

        .payroll-btn:hover {
            background: #1d4ed8;
            border-color: #93c5fd;
            transform: translateY(-1px);
        }

        .payroll-btn.outline,
        .payroll-btn.secondary {
            color: #f8fafc;
            background: rgba(15, 23, 42, 0.58);
            border: 1px solid rgba(147, 197, 253, 0.35);
        }

        .payroll-btn.outline:hover,
        .payroll-btn.secondary:hover {
            color: #ffffff;
            background: rgba(15, 23, 42, 0.85);
            border-color: rgba(191, 219, 254, 0.65);
        }

        .payroll-btn-icon {
            width: 0.95rem;
            height: 0.95rem;
            flex: none;
            color: #93c5fd;
        }

        /* Filter Card */
        .payroll-filter-card {
            display: grid;
            grid-template-columns: minmax(12rem, 1.15fr) minmax(11rem, 1fr) minmax(12rem, 1.25fr) auto;
            gap: 0.65rem 0.75rem;
            align-items: end;
            padding: 0.85rem 1rem;
            border-radius: 12px;
            border: 1px solid #1e293b;
            background: #0f172a;
            box-shadow: 0 2px 10px -3px rgba(2, 6, 23, 0.4);
        }

        .payroll-field {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }

        .payroll-label {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.675rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #94a3b8;
        }

        .payroll-label-icon {
            width: 0.75rem;
            height: 0.75rem;
            color: #64748b;
        }

        .payroll-input,
        .payroll-select {
            width: 100%;
            height: 2.25rem;
            padding: 0.3rem 0.65rem;
            border-radius: 8px;
            border: 1px solid #233554;
            background: #132038;
            color: #f8fafc;
            color-scheme: dark;
            font-size: 0.8rem;
            font-weight: 500;
            outline: none;
            transition: border-color 150ms ease, box-shadow 150ms ease;
        }

        .payroll-input::placeholder {
            color: #64748b;
        }

        .payroll-select option {
            background: #0f172a;
            color: #f8fafc;
        }

        .payroll-input:focus,
        .payroll-select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.22);
        }

        .payroll-filter-card .payroll-btn.outline {
            height: 2.25rem;
            background: #132038;
            border: 1px solid #334155;
            color: #e2e8f0;
        }

        .payroll-filter-card .payroll-btn.outline:hover {
            background: rgba(37, 99, 235, 0.22);
            border-color: rgba(96, 165, 250, 0.5);
            color: #ffffff;
        }

        /* 4-Card KPI Summary Strip (Matching HR Dashboard & DTR) */
        .payroll-summary-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .payroll-stat-card {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.35rem;
            padding: 0.8rem 0.95rem 0.8rem 1.05rem;
            border-radius: 12px;
            border: 1px solid #1e293b;
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            box-shadow: 0 2px 8px -2px rgba(2, 6, 23, 0.35);
            overflow: hidden;
            transition: border-color 150ms ease, transform 150ms ease;
        }

        .payroll-stat-card:hover {
            border-color: rgba(96, 165, 250, 0.45);
            transform: translateY(-1px);
        }

        .payroll-stat-card::before {
            content: '';
            position: absolute;
            inset: 0 auto 0 0;
            width: 3.5px;
            background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
        }

        .payroll-stat-card.theme-sky::before {
            background: linear-gradient(180deg, #38bdf8 0%, #0284c7 100%);
        }

        .payroll-stat-card.theme-emerald::before {
            background: linear-gradient(180deg, #10b981 0%, #059669 100%);
        }

        .payroll-stat-card.theme-amber::before {
            background: linear-gradient(180deg, #f59e0b 0%, #d97706 100%);
        }

        .payroll-stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .payroll-stat-label {
            font-size: 0.675rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #94a3b8;
        }

        .payroll-stat-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 8px;
            background: rgba(37, 99, 235, 0.2);
            color: #60a5fa;
            flex-shrink: 0;
        }

        .payroll-stat-card.theme-sky .payroll-stat-icon {
            background: rgba(2, 132, 199, 0.2);
            color: #38bdf8;
        }

        .payroll-stat-card.theme-emerald .payroll-stat-icon {
            background: rgba(5, 150, 105, 0.2);
            color: #34d399;
        }

        .payroll-stat-card.theme-amber .payroll-stat-icon {
            background: rgba(217, 119, 6, 0.2);
            color: #fbbf24;
        }

        .payroll-stat-value {
            color: #ffffff;
            font-size: 1.2rem;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.015em;
            font-variant-numeric: tabular-nums;
        }

        .payroll-stat-meta {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.7rem;
            color: #94a3b8;
            font-weight: 500;
            margin-top: 0.15rem;
        }

        /* Slate-Navy Table Card */
        .payroll-table-card {
            border-radius: 12px;
            border: 1px solid #1e293b;
            border-top: 3px solid #2563eb;
            background: #0f172a;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
            overflow: hidden;
        }

        .payroll-table-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.65rem 1rem;
            background: #132038;
            border-bottom: 1px solid #1e293b;
        }

        .payroll-table-card-title {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.8rem;
            font-weight: 750;
            color: #f8fafc;
            text-transform: uppercase;
            letter-spacing: 0.025em;
        }

        .payroll-table-card-count {
            font-size: 0.72rem;
            color: #94a3b8;
        }

        .table-wrapper {
            overflow-x: auto;
            max-inline-size: 100%;
            max-block-size: min(640px, 78vh);
            background: #0f172a;
        }

        .payroll-table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
            font-size: 0.775rem;
            background: #0f172a;
        }

        .payroll-table thead {
            position: sticky;
            inset-block-start: 0;
            z-index: 5;
            background: #16243d;
        }

        .payroll-table th,
        .payroll-table td {
            padding: 0.48rem 0.6rem;
            text-align: left;
            vertical-align: middle;
            border-bottom: 1px solid rgba(51, 65, 85, 0.55);
            white-space: nowrap;
        }

        .payroll-table thead th {
            font-size: 0.675rem;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #93c5fd;
            background: #16243d;
            border-bottom: 1px solid #233554;
            line-height: 1.2;
        }

        .payroll-table tbody tr {
            background: #0f172a;
            transition: background-color 120ms ease;
        }

        .payroll-table tbody tr:nth-child(even) {
            background: #121d33;
        }

        .payroll-table tbody tr:hover {
            background: rgba(37, 99, 235, 0.16);
        }

        .payroll-col-idx {
            width: 2.25rem;
            min-width: 2.25rem;
            text-align: center !important;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-weight: 700;
            font-size: 0.7rem;
            color: #94a3b8;
        }

        .payroll-emp-name {
            font-weight: 700;
            color: #f8fafc;
        }

        .payroll-cell-muted {
            color: #94a3b8;
            font-size: 0.72rem;
        }

        .payroll-branch-text {
            color: #cbd5e1;
            display: inline-block;
            max-width: 9.5rem;
            overflow: hidden;
            text-overflow: ellipsis;
            vertical-align: middle;
        }

        .payroll-id-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.12rem 0.4rem;
            border-radius: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.685rem;
            font-weight: 700;
            background: rgba(37, 99, 235, 0.2);
            border: 1px solid rgba(96, 165, 250, 0.38);
            color: #93c5fd;
            white-space: nowrap;
        }

        .payroll-pill {
            display: inline-flex;
            align-items: center;
            padding: 0.12rem 0.45rem;
            border-radius: 9999px;
            font-size: 0.685rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .payroll-pill.success {
            background: rgba(16, 185, 129, 0.18);
            color: #6ee7b7;
            border: 1px solid rgba(52, 211, 153, 0.35);
        }

        .payroll-pill.neutral {
            background: #16243d;
            color: #94a3b8;
            border: 1px solid #233554;
        }

        .payroll-pill.warning {
            background: rgba(245, 158, 11, 0.18);
            color: #fcd34d;
            border: 1px solid rgba(251, 191, 36, 0.35);
        }

        .payroll-num {
            text-align: right !important;
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            color: #e2e8f0;
        }

        .payroll-num.gross {
            color: #34d399 !important;
        }

        .payroll-num.deductions {
            color: #fb7185 !important;
        }

        .payroll-num.net {
            color: #60a5fa !important;
            font-weight: 800;
        }

        .payroll-row-actions {
            display: inline-flex;
            flex-direction: row;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: flex-end;
            gap: 0.35rem;
            white-space: nowrap;
        }

        .payroll-table-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            padding: 0.24rem 0.55rem;
            border-radius: 6px;
            font-size: 0.7rem;
            font-weight: 700;
            line-height: 1.2;
            text-decoration: none;
            white-space: nowrap;
            transition: all 120ms ease;
            cursor: pointer;
        }

        .payroll-table-btn.primary {
            background: #2563eb;
            color: #ffffff;
            border: 1px solid transparent;
        }

        .payroll-table-btn.primary:hover {
            background: #1d4ed8;
        }

        .payroll-table-btn.outline {
            background: #132038;
            color: #e2e8f0;
            border: 1px solid #334155;
        }

        .payroll-table-btn.outline:hover {
            background: rgba(37, 99, 235, 0.22);
            border-color: rgba(96, 165, 250, 0.5);
            color: #ffffff;
        }

        @media (max-width: 1024px) {
            .payroll-filter-card {
                grid-template-columns: 1fr 1fr;
            }
            .payroll-summary-strip {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .payroll-topbar {
                align-items: stretch;
                padding: 0.9rem 1rem;
            }

            .payroll-title {
                font-size: 1.15rem;
            }

            .payroll-actions-row {
                justify-content: flex-start;
                width: 100%;
            }

            .payroll-filter-card {
                grid-template-columns: 1fr;
            }

            .payroll-summary-strip {
                gap: 0.55rem;
            }

            .payroll-stat-card {
                padding: 0.65rem 0.75rem 0.65rem 0.85rem;
            }

            .payroll-stat-value {
                font-size: 1rem;
            }
        }
    </style>

    <div class="payroll-workspace">
        <header class="payroll-topbar">
            <div class="payroll-topbar-copy">
                <span class="payroll-eyebrow">WORKFORCE RECORDS</span>
                <h2 class="payroll-title">Payroll Processing</h2>
            </div>

            <div class="payroll-actions-row">
                @if ($this->payrollByBranchUrl())
                    <a href="{{ $this->payrollByBranchUrl() }}" class="payroll-btn outline">
                        <x-filament::icon icon="heroicon-o-building-storefront" class="payroll-btn-icon" />
                        Payroll Branch/Department
                    </a>
                @endif

                @if ($this->payrollSummaryUrl())
                    <a href="{{ $this->payrollSummaryUrl() }}" class="payroll-btn outline">
                        <x-filament::icon icon="heroicon-o-chart-bar" class="payroll-btn-icon" />
                        Summary
                    </a>
                @endif

                <x-filament::dropdown placement="bottom-end" teleport>
                    <x-slot name="trigger">
                        <button type="button" class="payroll-btn secondary">
                            <x-filament::icon icon="heroicon-o-cog-6-tooth" class="payroll-btn-icon" />
                            <span>Settings</span>
                            <x-filament::icon icon="heroicon-m-chevron-down" class="payroll-btn-icon" />
                        </button>
                    </x-slot>

                    <x-filament::dropdown.list>
                        @if ($this->payrollRosterUrl())
                            <x-filament::dropdown.list.item
                                :href="$this->payrollRosterUrl()"
                                tag="a"
                                icon="heroicon-o-clipboard-document-list"
                            >
                                Payroll Roster
                            </x-filament::dropdown.list.item>
                        @endif

                        @if ($this->payrollCalculationUrl())
                            <x-filament::dropdown.list.item
                                :href="$this->payrollCalculationUrl()"
                                tag="a"
                                icon="heroicon-o-calculator"
                            >
                                Period Calculation Rules
                            </x-filament::dropdown.list.item>
                        @endif

                        <x-filament::dropdown.list.item
                            :href="$this->managePayrollPeriodsUrl()"
                            tag="a"
                            icon="heroicon-o-calendar-days"
                        >
                            Manage Payroll Periods
                        </x-filament::dropdown.list.item>

                        <x-filament::dropdown.list.item
                            :href="$this->payrollVisibilityUrl()"
                            tag="a"
                            icon="heroicon-o-eye"
                        >
                            Payroll Visibility
                        </x-filament::dropdown.list.item>
                    </x-filament::dropdown.list>
                </x-filament::dropdown>
            </div>
        </header>

        <section class="payroll-filter-card" aria-label="Payroll Filters">
            <div class="payroll-field">
                <label class="payroll-label" for="payroll-period-filter">
                    <x-filament::icon icon="heroicon-m-calendar" class="payroll-label-icon" />
                    Period
                </label>
                <select id="payroll-period-filter" wire:model.live="periodId" class="payroll-select">
                    <option value="">Select Period</option>
                    @foreach ($periods as $periodOption)
                        <option value="{{ $periodOption->id }}">
                            {{ $periodOption->title }} ({{ $periodOption->is_locked ? 'Locked' : 'Open' }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="payroll-field">
                <label class="payroll-label" for="payroll-branch-filter">
                    <x-filament::icon icon="heroicon-m-building-storefront" class="payroll-label-icon" />
                    Branch
                </label>
                <select id="payroll-branch-filter" wire:model.live="branchId" class="payroll-select">
                    <option value="">All Branches</option>
                    @foreach ($branches as $branchOption)
                        <option value="{{ $branchOption->id }}">{{ $branchOption->branch_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="payroll-field">
                <label class="payroll-label" for="payroll-employee-search">
                    <x-filament::icon icon="heroicon-m-magnifying-glass" class="payroll-label-icon" />
                    Search
                </label>
                <input
                    id="payroll-employee-search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Name, ID, or role..."
                    class="payroll-input"
                />
            </div>

            <div>
                <button type="button" wire:click="resetFilters" class="payroll-btn outline">
                    Reset
                </button>
            </div>
        </section>

        <section class="payroll-summary-strip" aria-label="Payroll Summary">
            <div class="payroll-stat-card">
                <div class="payroll-stat-top">
                    <span class="payroll-stat-label">Period</span>
                    <span class="payroll-stat-icon">
                        <x-filament::icon icon="heroicon-o-calendar-days" class="w-3.5 h-3.5" />
                    </span>
                </div>
                <div>
                    <div class="payroll-stat-value">{{ $selectedPeriod?->title ?? 'None' }}</div>
                    <div class="payroll-stat-meta">
                        @if ($selectedPeriod)
                            @if ($selectedPeriod->is_locked)
                                <span class="payroll-pill warning" style="font-size: 0.625rem; padding: 0.08rem 0.35rem;">Locked</span>
                            @else
                                <span class="payroll-pill success" style="font-size: 0.625rem; padding: 0.08rem 0.35rem;">Open</span>
                            @endif
                            <span>{{ $selectedBranch ? $selectedBranch->branch_name : 'All Branches' }}</span>
                        @else
                            <span>Select period</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="payroll-stat-card theme-sky">
                <div class="payroll-stat-top">
                    <span class="payroll-stat-label">Employees</span>
                    <span class="payroll-stat-icon">
                        <x-filament::icon icon="heroicon-o-users" class="w-3.5 h-3.5" />
                    </span>
                </div>
                <div>
                    <div class="payroll-stat-value">{{ number_format($employeeCount) }}</div>
                    <div class="payroll-stat-meta">
                        <span>{{ $adjustedCount > 0 ? $adjustedCount.' adjusted' : 'All auto' }}</span>
                    </div>
                </div>
            </div>

            <div class="payroll-stat-card theme-emerald">
                <div class="payroll-stat-top">
                    <span class="payroll-stat-label">Total Gross</span>
                    <span class="payroll-stat-icon">
                        <x-filament::icon icon="heroicon-o-banknotes" class="w-3.5 h-3.5" />
                    </span>
                </div>
                <div>
                    <div class="payroll-stat-value">₱{{ number_format($totalGross, 2) }}</div>
                    <div class="payroll-stat-meta">
                        <span>Deductions: ₱{{ number_format($totalDeductions, 2) }}</span>
                    </div>
                </div>
            </div>

            <div class="payroll-stat-card theme-amber">
                <div class="payroll-stat-top">
                    <span class="payroll-stat-label">Net Payout</span>
                    <span class="payroll-stat-icon">
                        <x-filament::icon icon="heroicon-o-check-circle" class="w-3.5 h-3.5" />
                    </span>
                </div>
                <div>
                    <div class="payroll-stat-value" style="color: #60a5fa;">₱{{ number_format($totalNet, 2) }}</div>
                    <div class="payroll-stat-meta">
                        <span>Net total</span>
                    </div>
                </div>
            </div>
        </section>

        <div class="payroll-table-card">
            <div class="payroll-table-card-header">
                <div class="payroll-table-card-title">
                    <x-filament::icon icon="heroicon-m-table-cells" class="w-3.5 h-3.5 text-blue-400" />
                    <span>Payroll Overview</span>
                </div>
                <div class="payroll-table-card-count">
                    <strong>{{ $employeeCount }}</strong> {{ Str::plural('employee', $employeeCount) }}
                </div>
            </div>

            <div class="table-wrapper">
                <table class="payroll-table">
                    <thead>
                        <tr>
                            <th scope="col" class="payroll-col-idx">#</th>
                            <th scope="col">Employee</th>
                            <th scope="col">ID</th>
                            <th scope="col">Branch</th>
                            <th scope="col">Rate</th>
                            <th scope="col">DTR</th>
                            <th scope="col" class="payroll-num">Days</th>
                            <th scope="col" class="payroll-num">Gross</th>
                            <th scope="col" class="payroll-num">Deductions</th>
                            <th scope="col" class="payroll-num">Net Pay</th>
                            <th scope="col">Status</th>
                            <th scope="col" style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            @php
                                /** @var \App\Models\Employee $emp */
                                $emp = $row['employee'];
                            @endphp
                            <tr>
                                <td class="payroll-col-idx">{{ $loop->iteration }}</td>
                                <td>
                                    <span class="payroll-emp-name">{{ $emp->full_name }}</span>
                                    @if ($emp->designation?->title)
                                        <div class="payroll-cell-muted">{{ $emp->designation->title }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="payroll-id-pill">{{ $emp->company_id ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    <span class="payroll-branch-text" title="{{ $emp->branch?->branch_name ?? 'Unassigned' }}">{{ $emp->branch?->branch_name ?? 'Unassigned' }}</span>
                                </td>
                                <td>
                                    <span class="payroll-cell-muted">{{ ucfirst((string) ($emp->rate_type ?: 'Monthly')) }}</span>
                                </td>
                                <td>
                                    @if ($row['dtr_count'] > 0)
                                        <span class="payroll-pill success">{{ $row['dtr_count'] }}</span>
                                    @else
                                        <span class="payroll-pill neutral">0</span>
                                    @endif
                                </td>
                                <td class="payroll-num">
                                    {{ $row['days_worked'] !== null ? rtrim(rtrim(number_format((float) $row['days_worked'], 2, '.', ''), '0'), '.') : '—' }}
                                </td>
                                <td class="payroll-num gross">
                                    {{ $row['gross_pay'] !== null ? '₱' . number_format((float) $row['gross_pay'], 2) : '—' }}
                                </td>
                                <td class="payroll-num deductions">
                                    {{ $row['total_deductions'] !== null ? '₱' . number_format((float) $row['total_deductions'], 2) : '—' }}
                                </td>
                                <td class="payroll-num net">
                                    {{ $row['net_pay'] !== null ? '₱' . number_format((float) $row['net_pay'], 2) : '—' }}
                                </td>
                                <td>
                                    @if ($row['is_adjusted'] ?? false)
                                        <span class="payroll-pill warning" title="Has manual calculation overrides or adjustments">
                                            Adjusted @if (($row['overridden_count'] ?? 0) > 0) ({{ $row['overridden_count'] }}) @endif
                                        </span>
                                    @else
                                        <span class="payroll-pill neutral">Auto</span>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <div class="payroll-row-actions">
                                        @if ($selectedPeriod)
                                            <a href="{{ $row['view_payroll_url'] }}" class="payroll-table-btn primary">
                                                Manage
                                            </a>
                                            @if ($row['payslip_url'])
                                                <a href="{{ $row['payslip_url'] }}" target="_blank" class="payroll-table-btn outline">
                                                    Payslip
                                                </a>
                                            @endif
                                        @else
                                            <span class="payroll-cell-muted">Select period</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" style="text-align: center; padding: 2rem 1rem; color: #94a3b8;">
                                    No matching employees.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>

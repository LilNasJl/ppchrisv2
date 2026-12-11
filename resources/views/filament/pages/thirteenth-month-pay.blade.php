@php
    $rows = $this->rows;
    $summaryRows = $this->summaryRows;
    $periodColumns = $this->periodColumns;
    $periodColumnGroups = collect($periodColumns)->groupBy('month');
    $money = fn ($value) => number_format((float) $value, 2);
    $releasedTotal = $rows->sum('released_amount');
    $pendingTotal = $rows->sum('pending_amount');
@endphp

<x-filament-panels::page>
    <style>
        .fi-page-header-main-ctn > header.fi-header {
            display: none !important;
        }

        .thirteenth-page {
            display: grid;
            gap: 0.85rem;
            min-width: 0;
        }

        /* ── Hero Header ── */
        .thirteenth-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem 1.25rem;
            padding: 0.95rem 1.25rem;
            border: 1px solid rgba(59, 130, 246, 0.45);
            border-radius: 12px;
            background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%);
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
            color: #ffffff;
        }

        .thirteenth-header-copy {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 0.18rem;
        }

        .thirteenth-header-eyebrow {
            margin: 0;
            color: #93c5fd;
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .thirteenth-header-title {
            margin: 0;
            color: #ffffff;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.015em;
            line-height: 1.2;
        }

        .thirteenth-header-subtitle {
            margin: 0;
            color: #cbd5e1;
            font-size: 0.78rem;
            line-height: 1.35;
        }

        .thirteenth-header-actions {
            flex: 1 1 320px;
            min-width: 0;
        }

        .thirteenth-header-actions > div {
            justify-content: flex-end;
            gap: 0.5rem !important;
        }

        .thirteenth-header-actions .fi-btn {
            min-height: 2.15rem;
            border-radius: 8px;
            font-size: 0.76rem;
            font-weight: 700;
        }

        /* ── Filters Card ── */
        .thirteenth-filters {
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            border: 1px solid #1e293b;
            border-top: 3px solid #2563eb;
            border-radius: 12px;
            padding: 0.85rem 1rem;
            box-shadow: 0 4px 14px -4px rgba(2, 6, 23, 0.4);
        }

        .thirteenth-filters .fi-fo-field-wrp-label span {
            color: #cbd5e1 !important;
            font-size: 0.74rem !important;
            font-weight: 650 !important;
        }

        .thirteenth-filters .fi-input-wrp {
            background: #132038 !important;
            border: 1px solid #233554 !important;
            border-radius: 8px !important;
        }

        .thirteenth-filters .fi-input-wrp:focus-within {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2) !important;
        }

        .thirteenth-filters .fi-select-input,
        .thirteenth-filters input,
        .thirteenth-filters select {
            color: #f8fafc !important;
            font-size: 0.82rem !important;
        }

        /* ── Controls & Basis Strip ── */
        .thirteenth-controls-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem 1rem;
        }

        .thirteenth-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.25rem;
            padding: 0.25rem;
            background: #132038;
            border: 1px solid #1e293b;
            border-radius: 10px;
        }

        .thirteenth-tab {
            align-items: center;
            background: transparent;
            border: 0;
            border-radius: 7px;
            color: #94a3b8;
            cursor: pointer;
            display: inline-flex;
            font-size: 0.76rem;
            font-weight: 700;
            gap: 6px;
            padding: 0.4rem 0.85rem;
            transition: all 0.14s ease;
        }

        .thirteenth-tab:hover {
            color: #f8fafc;
            background: rgba(59, 130, 246, 0.12);
        }

        .thirteenth-tab.active {
            background: #2563eb;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.35);
        }

        .thirteenth-basis-pills {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.45rem;
        }

        .thirteenth-basis-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.3rem 0.65rem;
            border-radius: 999px;
            background: #132038;
            border: 1px solid #233554;
            color: #cbd5e1;
            font-size: 0.72rem;
            font-weight: 600;
        }

        .thirteenth-basis-pill strong {
            color: #93c5fd;
            font-weight: 700;
        }

        /* ── Warning Banner ── */
        .thirteenth-warning {
            background: rgba(245, 158, 11, 0.12);
            border: 1px solid rgba(251, 191, 36, 0.35);
            border-left: 3.5px solid #f59e0b;
            border-radius: 8px;
            color: #fde68a;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.65rem 0.9rem;
        }

        /* ── KPI Summary Cards ── */
        .thirteenth-metrics {
            display: grid;
            gap: 0.75rem;
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .thirteenth-metric {
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            border: 1px solid #1e293b;
            border-left: 3.5px solid #3b82f6;
            border-radius: 10px;
            padding: 0.85rem 1rem;
            box-shadow: 0 2px 10px -3px rgba(2, 6, 23, 0.4);
            transition: transform 0.14s ease, border-color 0.14s ease;
        }

        .thirteenth-metric:hover {
            transform: translateY(-1px);
            border-color: rgba(59, 130, 246, 0.4);
        }

        .thirteenth-metric.entitlement {
            border-left-color: #10b981;
        }

        .thirteenth-metric.paid {
            border-left-color: #38bdf8;
        }

        .thirteenth-metric.balance {
            border-left-color: #f59e0b;
        }

        .thirteenth-metric span {
            color: #94a3b8;
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .thirteenth-metric strong {
            color: #f8fafc;
            display: block;
            font-size: 1.25rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            margin-top: 0.2rem;
            line-height: 1.2;
        }

        .thirteenth-metric.entitlement strong {
            color: #34d399;
        }

        .thirteenth-metric.paid strong {
            color: #7dd3fc;
        }

        .thirteenth-metric.balance strong {
            color: #fbbf24;
        }

        /* ── Table Container & Data Table ── */
        .thirteenth-table-wrap {
            background: #0f172a;
            border: 1px solid #1e293b;
            border-top: 3px solid #2563eb;
            border-radius: 12px;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
            overflow-x: auto;
        }

        .thirteenth-table {
            border-collapse: collapse;
            font-size: 0.75rem;
            min-width: 1650px;
            width: 100%;
            color: #e2e8f0;
        }

        .thirteenth-table.summary {
            min-width: 820px;
        }

        .thirteenth-table th,
        .thirteenth-table td {
            border-bottom: 1px solid rgba(51, 65, 85, 0.55);
            padding: 0.55rem 0.65rem;
            white-space: nowrap;
        }

        .thirteenth-table th {
            background: #16243d;
            border-bottom: 1px solid #233554;
            color: #93c5fd;
            font-size: 0.69rem;
            font-weight: 750;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            text-align: center;
        }

        .thirteenth-table th.period-locked {
            background: rgba(16, 185, 129, 0.14);
            color: #6ee7b7;
        }

        .thirteenth-table th.period-open {
            background: rgba(245, 158, 11, 0.14);
            color: #fcd34d;
        }

        .thirteenth-table th.period-missing {
            background: #132038;
            color: #64748b;
        }

        .period-heading {
            display: block;
            font-size: 0.69rem;
            font-weight: 800;
        }

        .period-state {
            display: block;
            font-size: 0.6rem;
            font-weight: 700;
            margin-top: 2px;
            opacity: 0.9;
        }

        .thirteenth-table tbody tr {
            background: #0f172a;
            transition: background 0.12s ease;
        }

        .thirteenth-table tbody tr:nth-child(even) {
            background: #121d33;
        }

        .thirteenth-table tbody tr:hover {
            background: rgba(37, 99, 235, 0.14);
        }

        .thirteenth-table td.period-unavailable {
            color: #475569;
        }

        .thirteenth-table td.numeric {
            font-variant-numeric: tabular-nums;
            text-align: right;
            font-weight: 600;
        }

        .thirteenth-table tfoot td {
            background: #132038;
            border-top: 1px solid #233554;
            color: #f8fafc;
            font-weight: 800;
        }

        .release-badge {
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 2px 9px;
            border: 1px solid transparent;
        }

        .release-badge.released {
            background: rgba(16, 185, 129, 0.16);
            border-color: rgba(52, 211, 153, 0.35);
            color: #6ee7b7;
        }

        .release-badge.pending {
            background: rgba(245, 158, 11, 0.16);
            border-color: rgba(251, 191, 36, 0.35);
            color: #fcd34d;
        }

        .release-badge.partial {
            background: rgba(59, 130, 246, 0.18);
            border-color: rgba(96, 165, 250, 0.4);
            color: #93c5fd;
        }

        .thirteenth-history-details {
            margin-top: 4px;
            font-size: 0.68rem;
            color: #94a3b8;
        }

        .thirteenth-history-details summary {
            cursor: pointer;
            color: #93c5fd;
            font-weight: 650;
        }

        .thirteenth-history-item {
            margin-top: 2px;
            color: #cbd5e1;
        }

        .thirteenth-empty {
            color: #94a3b8;
            padding: 32px !important;
            text-align: center;
            font-size: 0.82rem;
        }

        @media (max-width: 960px) {
            .thirteenth-metrics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .thirteenth-header {
                align-items: stretch;
                padding: 0.9rem 1rem;
            }
            .thirteenth-header-title {
                font-size: 1.2rem;
            }
            .thirteenth-header-actions {
                flex-basis: 100%;
            }
            .thirteenth-header-actions > div {
                justify-content: flex-start;
            }
        }

        @media (max-width: 480px) {
            .thirteenth-metrics {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="thirteenth-page">
        <header class="thirteenth-header" aria-labelledby="thirteenth-header-title">
            <div class="thirteenth-header-copy">
                <p class="thirteenth-header-eyebrow">COMPENSATION &amp; BENEFITS</p>
                <h1 class="thirteenth-header-title" id="thirteenth-header-title">13th Month Pay</h1>
                <p class="thirteenth-header-subtitle">Annual accrual and payout tracking by payroll period</p>
            </div>
            <div class="thirteenth-header-actions">
                <x-filament::actions :actions="$this->getCachedHeaderActions()" />
            </div>
        </header>

        <section class="thirteenth-filters">
            {{ $this->form }}
        </section>

        <div class="thirteenth-controls-bar">
            <div class="thirteenth-tabs">
                <button type="button" class="thirteenth-tab {{ $this->view_mode === 'details' ? 'active' : '' }}" wire:click="showDetails">
                    Employee Details
                </button>
                <button type="button" class="thirteenth-tab {{ $this->view_mode === 'summary' ? 'active' : '' }}" wire:click="showSummary">
                    Branch Summary
                </button>
            </div>

            <div class="thirteenth-basis-pills">
                <span class="thirteenth-basis-pill"><strong>Scope:</strong> {{ $this->periodLabel }}</span>
                <span class="thirteenth-basis-pill"><strong>Formula:</strong> Locked Pay ÷ {{ $this->divisor }}</span>
                <span class="thirteenth-basis-pill"><strong>Open/Missing Slots:</strong> {{ collect($periodColumns)->where('status', 'Not Created')->count() }}</span>
            </div>
        </div>

        @if ($rows->sum('overpaid_amount') > 0)
            <div class="thirteenth-warning">Payments above selected accrual: ₱{{ $money($rows->sum('overpaid_amount')) }}. Existing payments are preserved for reconciliation.</div>
        @endif

        @if ($this->releaseConflict)
            <div class="thirteenth-warning">{{ $this->releaseConflict }}</div>
        @endif

        <section class="thirteenth-metrics" wire:key="thirteenth-metrics-{{ $this->results_version }}">
            <div class="thirteenth-metric"><span>Employees</span><strong>{{ $rows->count() }}</strong></div>
            <div class="thirteenth-metric entitlement"><span>Accrued Entitlement</span><strong>₱{{ $money($rows->sum('calculated_amount')) }}</strong></div>
            <div class="thirteenth-metric paid"><span>Previously Paid</span><strong>₱{{ $money($releasedTotal) }}</strong></div>
            <div class="thirteenth-metric balance"><span>Remaining Balance</span><strong>₱{{ $money($pendingTotal) }}</strong></div>
        </section>

        @if ($this->view_mode === 'summary')
            <div class="thirteenth-table-wrap" wire:key="thirteenth-summary-{{ $this->results_version }}">
                <table class="thirteenth-table summary">
                    <thead><tr><th>#</th><th>Branch</th><th>Employees</th><th>Eligible Basic Pay</th><th>Calculated Pay</th><th>Released</th><th>Pending</th></tr></thead>
                    <tbody>
                        @forelse ($summaryRows as $row)
                            <tr>
                                <td>{{ $row['number'] }}</td><td>{{ $row['branch'] }}</td>
                                <td class="numeric">{{ $row['employees'] }}</td><td class="numeric">{{ $money($row['basis_total']) }}</td>
                                <td class="numeric">{{ $money($row['calculated_total']) }}</td>
                                <td class="numeric">{{ $row['released_count'] }} released{{ $row['partial_count'] ? ', '.$row['partial_count'].' partial' : '' }} / {{ $money($row['released_total']) }}</td>
                                <td class="numeric">{{ $row['pending_count'] }} / {{ $money($row['pending_total']) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="thirteenth-empty">No locked payroll data is available for the selected period.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($summaryRows->isNotEmpty())
                        <tfoot><tr><td colspan="2">GRAND TOTAL</td><td class="numeric">{{ $summaryRows->sum('employees') }}</td><td class="numeric">{{ $money($summaryRows->sum('basis_total')) }}</td><td class="numeric">{{ $money($summaryRows->sum('calculated_total')) }}</td><td class="numeric">{{ $money($summaryRows->sum('released_total')) }}</td><td class="numeric">{{ $money($summaryRows->sum('pending_total')) }}</td></tr></tfoot>
                    @endif
                </table>
            </div>
        @else
            <div class="thirteenth-table-wrap" wire:key="thirteenth-details-{{ $this->results_version }}">
                <table class="thirteenth-table">
                    <thead>
                        <tr>
                            <th rowspan="2">#</th><th rowspan="2">Name</th><th rowspan="2">Date Hired</th><th rowspan="2">Branch</th><th rowspan="2">Designation</th>
                            @foreach ($periodColumnGroups as $columns)
                                <th colspan="{{ $columns->count() }}">{{ $columns->first()['month_label'] }}</th>
                            @endforeach
                            <th rowspan="2">Eligible Total</th><th rowspan="2">Accrued Entitlement</th><th rowspan="2">Paid</th><th rowspan="2">Balance</th><th rowspan="2">Status / History</th>
                        </tr>
                        <tr>
                            @foreach ($periodColumns as $column)
                                <th
                                    class="{{ $column['status'] === 'Locked' ? 'period-locked' : ($column['status'] === 'Open' ? 'period-open' : 'period-missing') }}"
                                    title="{{ $column['title'] }}"
                                >
                                    <span class="period-heading">{{ $column['period_label'] }}</span>
                                    <span class="period-state">{{ $column['status'] }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ $row['number'] }}</td><td>{{ $row['employee_name'] }}</td>
                                <td>{{ $row['date_hired'] }}</td><td>{{ $row['branch'] }}</td><td>{{ $row['designation'] }}</td>
                                @foreach ($periodColumns as $key => $column)
                                    <td class="numeric {{ $column['is_locked'] ? '' : 'period-unavailable' }}">{{ $money($row['period_amounts'][$key] ?? 0) }}</td>
                                @endforeach
                                <td class="numeric">{{ $money($row['basis_total']) }}</td><td class="numeric">{{ $money($row['calculated_amount']) }}</td>
                                <td class="numeric">{{ $money($row['released_amount']) }}</td><td class="numeric">{{ $money($row['pending_amount']) }}</td>
                                <td><span class="release-badge {{ $row['released'] ? 'released' : ($row['partially_released'] ? 'partial' : 'pending') }}">{{ $row['release_status'] }}</span>
                                    @if ($row['release_history'])
                                        <details class="thirteenth-history-details"><summary>Payment History</summary>@foreach ($row['release_history'] as $payment)<div class="thirteenth-history-item">{{ $payment['segment'] }} · ₱{{ $money($payment['amount']) }} · {{ $payment['date'] }}</div>@endforeach</details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ 10 + count($periodColumns) }}" class="thirteenth-empty">No locked payroll data is available for the selected period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</x-filament-panels::page>

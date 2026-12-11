<x-filament-panels::page class="departments-page">
    @include('filament.pages.partials.system-gradient-page-header-styles')
    @include('filament.pages.partials.compact-management-table-styles')
    @include('filament.pages.partials.payroll-slate-theme-styles')
    <style>
        .fi-page-header-main-ctn > header.fi-header .fi-header-heading::before {
            content: "ORGANIZATIONAL SETUP";
        }

        .departments-page .fi-breadcrumbs {
            display: none !important;
        }

        .departments-page .fi-ta-cell {
            padding-block: 0.35rem !important;
        }

        .departments-page .fi-ta-text {
            min-height: 2.3rem !important;
            padding: 0.45rem 0.75rem !important;
        }

        /* Thematic Stat Cards Strip */
        .department-stats-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.75rem;
            margin-bottom: 1.15rem;
        }

        @media (max-width: 1024px) {
            .department-stats-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 640px) {
            .department-stats-grid {
                grid-template-columns: 1fr;
            }
        }

        .dept-stat-card {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.45rem;
            padding: 0.85rem 1.05rem;
            border-radius: 12px;
            border: 1px solid #1e293b;
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            box-shadow: 0 2px 10px -3px rgba(2, 6, 23, 0.4);
            overflow: hidden;
            transition: transform 140ms ease, border-color 140ms ease;
        }

        .dept-stat-card:hover {
            transform: translateY(-2px);
            border-color: rgba(59, 130, 246, 0.4);
        }

        .dept-stat-card::before {
            content: "";
            position: absolute;
            inset-inline-start: 0;
            inset-block-start: 0;
            inset-block-end: 0;
            inline-size: 3.5px;
        }

        .dept-stat-card.theme-blue::before {
            background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
        }
        .dept-stat-card.theme-emerald::before {
            background: linear-gradient(180deg, #10b981 0%, #059669 100%);
        }
        .dept-stat-card.theme-purple::before {
            background: linear-gradient(180deg, #a855f7 0%, #7c3aed 100%);
        }
        .dept-stat-card.theme-amber::before {
            background: linear-gradient(180deg, #f59e0b 0%, #d97706 100%);
        }

        .dept-stat-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }

        .dept-stat-label {
            font-size: 0.68rem;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #94a3b8;
        }

        .dept-stat-icon-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 0.45rem;
            flex-shrink: 0;
        }

        .theme-blue .dept-stat-icon-wrapper {
            background: rgba(37, 99, 235, 0.18);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.25);
        }

        .theme-emerald .dept-stat-icon-wrapper {
            background: rgba(16, 185, 129, 0.18);
            color: #34d399;
            border: 1px solid rgba(16, 185, 129, 0.25);
        }

        .theme-purple .dept-stat-icon-wrapper {
            background: rgba(168, 85, 247, 0.18);
            color: #c084fc;
            border: 1px solid rgba(168, 85, 247, 0.25);
        }

        .theme-amber .dept-stat-icon-wrapper {
            background: rgba(245, 158, 11, 0.18);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.25);
        }

        .dept-stat-value {
            font-size: 1.3rem;
            font-weight: 800;
            line-height: 1.2;
            color: #f8fafc;
        }

        .dept-stat-meta {
            font-size: 0.72rem;
            color: #94a3b8;
            margin-top: 0.2rem;
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }
    </style>

    @php
        $metrics = $this->getDepartmentMetrics();
    @endphp

    <div class="department-stats-grid">
        {{-- Card 1: Total Departments --}}
        <div class="dept-stat-card theme-blue">
            <div class="dept-stat-header">
                <span class="dept-stat-label">Total Departments</span>
                <div class="dept-stat-icon-wrapper">
                    <x-filament::icon icon="heroicon-o-building-office" class="w-4 h-4" />
                </div>
            </div>
            <div>
                <div class="dept-stat-value">{{ number_format($metrics['total_departments']) }}</div>
                <div class="dept-stat-meta">
                    <x-filament::icon icon="heroicon-m-check-circle" class="w-3.5 h-3.5 text-blue-500" />
                    <span>Active company divisions</span>
                </div>
            </div>
        </div>

        {{-- Card 2: Total Assigned Staff --}}
        <div class="dept-stat-card theme-emerald">
            <div class="dept-stat-header">
                <span class="dept-stat-label">Assigned Headcount</span>
                <div class="dept-stat-icon-wrapper">
                    <x-filament::icon icon="heroicon-o-users" class="w-4 h-4" />
                </div>
            </div>
            <div>
                <div class="dept-stat-value">{{ number_format($metrics['total_employees']) }} Staff</div>
                <div class="dept-stat-meta">
                    <x-filament::icon icon="heroicon-m-user-group" class="w-3.5 h-3.5 text-emerald-500" />
                    <span>Employees with assigned dept</span>
                </div>
            </div>
        </div>

        {{-- Card 3: Top Staffed Department --}}
        <div class="dept-stat-card theme-purple">
            <div class="dept-stat-header">
                <span class="dept-stat-label">Largest Department</span>
                <div class="dept-stat-icon-wrapper">
                    <x-filament::icon icon="heroicon-o-sparkles" class="w-4 h-4" />
                </div>
            </div>
            <div>
                <div class="dept-stat-value" style="font-size: 1.15rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $metrics['top_department_name'] }}">
                    {{ $metrics['top_department_name'] }}
                </div>
                <div class="dept-stat-meta">
                    <x-filament::icon icon="heroicon-m-chart-bar" class="w-3.5 h-3.5 text-purple-500" />
                    <span>{{ number_format($metrics['top_department_count']) }} employees allocated</span>
                </div>
            </div>
        </div>

        {{-- Card 4: Vacant / Unassigned Departments --}}
        <div class="dept-stat-card theme-amber">
            <div class="dept-stat-header">
                <span class="dept-stat-label">{{ $metrics['unassigned'] > 0 ? 'Vacant Departments' : 'Department Coverage' }}</span>
                <div class="dept-stat-icon-wrapper">
                    <x-filament::icon icon="{{ $metrics['unassigned'] > 0 ? 'heroicon-o-exclamation-triangle' : 'heroicon-o-shield-check' }}" class="w-4 h-4" />
                </div>
            </div>
            <div>
                <div class="dept-stat-value">{{ $metrics['unassigned'] > 0 ? number_format($metrics['unassigned']) . ' Depts' : $metrics['total_departments'] . ' of ' . $metrics['total_departments'] . ' Active' }}</div>
                <div class="dept-stat-meta">
                    <x-filament::icon icon="heroicon-m-check-badge" class="w-3.5 h-3.5 text-amber-500" />
                    <span>{{ $metrics['unassigned'] > 0 ? 'No staff currently assigned' : '100% staffed divisions' }}</span>
                </div>
            </div>
        </div>
    </div>

    {{ $this->content }}
</x-filament-panels::page>

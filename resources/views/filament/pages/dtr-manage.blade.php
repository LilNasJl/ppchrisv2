<x-filament-panels::page>
    @include('filament.pages.partials.payroll-slate-theme-styles')

    @php
        $employee = $this->getEmployee();
        $branch = $this->getBranch();
        $period = $this->getSelectedPayrollPeriod();
        $periods = $this->getPayrollPeriods();
        $metrics = $this->getSummaryMetrics();
        $returnUrl = $this->getReturnUrl();
        $printUrl = $this->getPrintUrl();
        $exportUrl = $this->getExportUrl();

        $initials = $employee
            ? strtoupper(substr((string) ($employee->firstname ?? 'E'), 0, 1) . substr((string) ($employee->lastname ?? 'M'), 0, 1))
            : 'EM';

        $absentDaysLabel = rtrim(rtrim(number_format((float) ($metrics['absent_days'] ?? 0), 1), '0'), '.');
    @endphp

    <style>
        .fi-page-header-main-ctn > header.fi-header {
            display: none !important;
        }

        .dtr-manage-workspace {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            width: 100%;
            min-width: 0;
            margin-bottom: 0.25rem;
        }

        /* ── Hero Header with Inline Period Switcher ── */
        .dtr-topbar {
            position: relative;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem 1.25rem;
            padding: 0.9rem 1.2rem;
            border-radius: 12px;
            border: 1px solid rgba(59, 130, 246, 0.45);
            background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%);
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
            color: #ffffff;
            overflow: hidden;
        }

        .dtr-emp-profile {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            min-width: 0;
        }

        .dtr-emp-avatar {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 2.55rem;
            height: 2.55rem;
            border-radius: 10px;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            border: 1px solid rgba(147, 197, 253, 0.45);
            color: #ffffff;
            font-size: 0.84rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            flex-shrink: 0;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.35);
        }

        .dtr-emp-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .dtr-emp-details {
            display: flex;
            flex-direction: column;
            gap: 0.16rem;
            min-width: 0;
        }

        .dtr-eyebrow {
            color: #93c5fd;
            font-size: 0.64rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            line-height: 1.15;
            margin: 0;
        }

        .dtr-emp-name-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.4rem 0.55rem;
        }

        .dtr-title {
            color: #ffffff;
            font-size: 1.28rem;
            font-weight: 800;
            letter-spacing: -0.015em;
            line-height: 1.2;
            margin: 0;
        }

        .dtr-badge-code {
            display: inline-flex;
            align-items: center;
            padding: 0.12rem 0.42rem;
            border-radius: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.69rem;
            font-weight: 700;
            background: rgba(15, 23, 42, 0.55);
            color: #dbeafe;
            border: 1px solid rgba(147, 197, 253, 0.38);
            white-space: nowrap;
        }

        .dtr-emp-subtitle {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.3rem 0.45rem;
            font-size: 0.77rem;
            color: #cbd5e1;
            line-height: 1.3;
        }

        .dtr-meta-dot {
            color: rgba(147, 197, 253, 0.55);
            font-size: 0.7rem;
        }

        /* ── Right Controls: Payroll Period Selector + Actions ── */
        .dtr-controls-cluster {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 0.5rem;
            min-width: 0;
        }

        .dtr-period-picker {
            display: inline-flex;
            align-items: center;
            gap: 0.42rem;
            height: 2.15rem;
            padding: 0 0.55rem 0 0.65rem;
            border-radius: 8px;
            background: rgba(15, 23, 42, 0.72);
            border: 1px solid rgba(147, 197, 253, 0.4);
            transition: border-color 140ms ease, box-shadow 140ms ease;
        }

        .dtr-period-picker:focus-within {
            border-color: #60a5fa;
            box-shadow: 0 0 0 2px rgba(96, 165, 250, 0.25);
        }

        .dtr-period-picker-icon {
            width: 0.88rem;
            height: 0.88rem;
            color: #93c5fd;
            flex-shrink: 0;
        }

        .dtr-period-select {
            appearance: none;
            -webkit-appearance: none;
            background: transparent;
            border: 0;
            color: #f8fafc;
            font-size: 0.76rem;
            font-weight: 700;
            line-height: 1.2;
            padding: 0.2rem 1.15rem 0.2rem 0.1rem;
            cursor: pointer;
            outline: none;
            min-width: 10.5rem;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2393c5fd'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z' clip-rule='evenodd'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0 center;
            background-size: 0.95rem 0.95rem;
        }

        .dtr-period-select option {
            background: #0f172a;
            color: #f8fafc;
            font-weight: 600;
        }

        .dtr-period-status {
            display: inline-flex;
            align-items: center;
            padding: 0.1rem 0.42rem;
            border-radius: 9999px;
            font-size: 0.62rem;
            font-weight: 800;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .dtr-period-status.open {
            background: rgba(16, 185, 129, 0.2);
            color: #6ee7b7;
            border: 1px solid rgba(52, 211, 153, 0.35);
        }

        .dtr-period-status.locked {
            background: rgba(245, 158, 11, 0.2);
            color: #fcd34d;
            border: 1px solid rgba(251, 191, 36, 0.35);
        }

        .dtr-actions-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.42rem;
        }

        .dtr-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.32rem;
            height: 2.15rem;
            padding: 0 0.72rem;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 700;
            text-decoration: none;
            color: #ffffff;
            background: rgba(15, 23, 42, 0.55);
            border: 1px solid rgba(147, 197, 253, 0.35);
            transition: all 130ms ease;
            cursor: pointer;
            white-space: nowrap;
        }

        .dtr-btn:hover {
            background: rgba(37, 99, 235, 0.45);
            border-color: rgba(191, 219, 254, 0.65);
            transform: translateY(-1px);
        }

        .dtr-btn.return-btn {
            background: rgba(15, 23, 42, 0.78);
            border-color: rgba(148, 163, 184, 0.38);
        }

        .dtr-btn.return-btn:hover {
            background: #1e293b;
            border-color: #60a5fa;
        }

        .dtr-btn-icon {
            width: 0.85rem;
            height: 0.85rem;
            flex-shrink: 0;
        }

        /* ── Compact, Clean 5-Card KPI Strip ── */
        .dtr-summary-strip {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 0.65rem;
        }

        .dtr-stat-card {
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.72rem;
            padding: 0.72rem 0.9rem;
            border-radius: 10px;
            border: 1px solid #1e293b;
            border-left-width: 3.5px;
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            box-shadow: 0 2px 10px -3px rgba(2, 6, 23, 0.4);
            min-width: 0;
            transition: transform 130ms ease, border-color 130ms ease;
        }

        .dtr-stat-card:hover {
            transform: translateY(-1px);
        }

        .dtr-stat-card.theme-blue { border-left-color: #3b82f6; }
        .dtr-stat-card.theme-emerald { border-left-color: #10b981; }
        .dtr-stat-card.theme-amber { border-left-color: #f59e0b; }
        .dtr-stat-card.theme-purple { border-left-color: #a855f7; }
        .dtr-stat-card.theme-red { border-left-color: #f43f5e; }

        .dtr-stat-icon-wrapper {
            display: grid;
            place-items: center;
            width: 2.1rem;
            height: 2.1rem;
            border-radius: 8px;
            flex-shrink: 0;
        }

        .theme-blue .dtr-stat-icon-wrapper {
            background: rgba(37, 99, 235, 0.18);
            border: 1px solid rgba(59, 130, 246, 0.28);
            color: #60a5fa;
        }

        .theme-emerald .dtr-stat-icon-wrapper {
            background: rgba(16, 185, 129, 0.18);
            border: 1px solid rgba(52, 211, 153, 0.28);
            color: #34d399;
        }

        .theme-amber .dtr-stat-icon-wrapper {
            background: rgba(245, 158, 11, 0.18);
            border: 1px solid rgba(251, 191, 36, 0.28);
            color: #fbbf24;
        }

        .theme-purple .dtr-stat-icon-wrapper {
            background: rgba(168, 85, 247, 0.18);
            border: 1px solid rgba(192, 132, 252, 0.28);
            color: #c084fc;
        }

        .theme-red .dtr-stat-icon-wrapper {
            background: rgba(244, 63, 94, 0.18);
            border: 1px solid rgba(251, 113, 133, 0.28);
            color: #fb7185;
        }

        .dtr-stat-copy {
            display: flex;
            flex-direction: column;
            gap: 0.08rem;
            min-width: 0;
        }

        .dtr-stat-label {
            font-size: 0.64rem;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #94a3b8;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dtr-stat-value {
            font-size: 1.12rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #f8fafc;
            line-height: 1.2;
            letter-spacing: -0.01em;
            white-space: nowrap;
        }

        .dtr-stat-meta {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.69rem;
            color: #94a3b8;
            font-weight: 500;
            line-height: 1.2;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .dtr-stat-meta .pending-tag {
            color: #fbbf24;
            font-weight: 700;
        }

        /* ── Table Refinements, Typography & Semantic Color Coding ── */
        .fi-page .fi-wi-table {
            margin-top: 0 !important;
        }

        .fi-page .fi-ta-ctn {
            border-radius: 12px !important;
            border: 1px solid rgba(59, 130, 246, 0.24) !important;
            border-top: 2px solid #2563eb !important;
            background: #0f172a !important;
            box-shadow: 0 8px 24px -10px rgba(2, 6, 23, 0.65) !important;
            overflow-x: auto;
        }

        .fi-page .fi-ta-header {
            background: linear-gradient(90deg, #13213c 0%, #0f1b33 100%) !important;
            border-bottom: 1px solid rgba(148, 163, 184, 0.14) !important;
            padding: 0.72rem 1rem !important;
        }

        .fi-page .fi-ta-header-heading {
            font-size: 0.92rem !important;
            font-weight: 700 !important;
            color: #f8fafc !important;
            letter-spacing: -0.01em;
        }

        .fi-page .fi-ta-header-toolbar {
            background: #101c34 !important;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12) !important;
            padding: 0.32rem 0.75rem !important;
            min-height: 0 !important;
        }

        .fi-page .fi-ta-ctn,
        .fi-page .fi-ta-content-ctn,
        .fi-page .fi-ta-content {
            scrollbar-width: thin;
            scrollbar-color: #334155 #0f172a;
        }

        .fi-page .fi-ta-ctn::-webkit-scrollbar,
        .fi-page .fi-ta-content-ctn::-webkit-scrollbar,
        .fi-page .fi-ta-content::-webkit-scrollbar {
            height: 7px;
            width: 7px;
        }

        .fi-page .fi-ta-ctn::-webkit-scrollbar-track,
        .fi-page .fi-ta-content-ctn::-webkit-scrollbar-track,
        .fi-page .fi-ta-content::-webkit-scrollbar-track {
            background: #0f172a;
        }

        .fi-page .fi-ta-ctn::-webkit-scrollbar-thumb,
        .fi-page .fi-ta-content-ctn::-webkit-scrollbar-thumb,
        .fi-page .fi-ta-content::-webkit-scrollbar-thumb {
            background: #334155;
            border-radius: 9999px;
        }

        .fi-page .fi-ta-ctn::-webkit-scrollbar-thumb:hover,
        .fi-page .fi-ta-content-ctn::-webkit-scrollbar-thumb:hover,
        .fi-page .fi-ta-content::-webkit-scrollbar-thumb:hover {
            background: #475569;
        }

        .fi-page .fi-ta table {
            font-size: 0.785rem !important;
            line-height: 1.3;
            border-collapse: collapse;
        }

        .fi-page .fi-ta-header-cell {
            background: #15233e !important;
            color: #93c5fd !important;
            font-size: 0.69rem !important;
            font-weight: 700 !important;
            letter-spacing: 0.045em;
            text-transform: uppercase;
            padding: 0.56rem 0.65rem !important;
            min-width: 0 !important;
            border-bottom: 1px solid rgba(59, 130, 246, 0.22) !important;
        }

        .fi-panel-hr .fi-page .fi-ta-header-cell-index {
            width: 2.4rem !important;
            min-width: 2.4rem !important;
            max-width: 2.4rem !important;
            text-align: center !important;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row {
            background: #0f172a !important;
            border-bottom: 1px solid rgba(148, 163, 184, 0.09) !important;
            transition: background-color 120ms ease;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row:nth-child(even) {
            background: rgba(19, 32, 56, 0.55) !important;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row:hover {
            background: rgba(30, 58, 138, 0.28) !important;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row.dtr-row-absent {
            background: rgba(136, 19, 55, 0.2) !important;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row.dtr-row-absent:hover {
            background: rgba(136, 19, 55, 0.3) !important;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row.dtr-row-absent td:first-child {
            box-shadow: inset 3px 0 0 #fb7185;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row.dtr-row-attention {
            background: rgba(120, 53, 15, 0.18) !important;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row.dtr-row-attention:hover {
            background: rgba(120, 53, 15, 0.28) !important;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row.dtr-row-attention td:first-child {
            box-shadow: inset 3px 0 0 #fbbf24;
        }

        .fi-panel-hr .fi-page .fi-ta table tbody tr.fi-ta-row.dtr-row-special td:first-child {
            box-shadow: inset 3px 0 0 #38bdf8;
        }

        .fi-page .fi-ta-cell {
            padding: 0.46rem 0.65rem !important;
            vertical-align: middle;
        }

        .fi-page .fi-ta-text {
            padding: 0.1rem 0.2rem !important;
            min-height: 0 !important;
        }

        .fi-page .fi-ta-cell-index {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            text-align: center !important;
            width: 2.4rem !important;
            min-width: 2.4rem !important;
            max-width: 2.4rem !important;
        }

        .dtr-date-wrap {
            display: inline-flex;
            align-items: center;
            gap: 0.42rem;
            white-space: nowrap;
        }

        .dtr-date-main {
            color: #f8fafc;
            font-weight: 600;
            font-size: 0.79rem;
        }

        .dtr-day-chip {
            display: inline-block;
            padding: 0.08rem 0.36rem;
            border-radius: 5px;
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: #94a3b8;
            background: rgba(148, 163, 184, 0.12);
        }

        .dtr-day-chip.is-weekend {
            color: #7dd3fc;
            background: rgba(56, 189, 248, 0.14);
        }

        .dtr-time-main {
            color: #f1f5f9;
            font-weight: 600;
            font-size: 0.77rem;
            letter-spacing: 0.01em;
        }

        .dtr-time-sep {
            color: #64748b;
        }

        .dtr-time-missing {
            color: #fbbf24;
            font-weight: 700;
            padding: 0.06rem 0.35rem;
            border-radius: 5px;
            background: rgba(245, 158, 11, 0.14);
        }

        .dtr-sched-cell .fi-ta-text-item {
            color: #cbd5e1 !important;
            font-size: 0.74rem !important;
        }

        .dtr-sched-cell p.text-xs,
        .dtr-sched-cell .fi-ta-description {
            color: #64748b !important;
            font-size: 0.66rem !important;
        }

        .dtr-day-full .fi-ta-text-item {
            color: #e2e8f0 !important;
            font-weight: 700 !important;
        }

        .dtr-day-half .fi-ta-text-item {
            color: #7dd3fc !important;
            font-weight: 700 !important;
        }

        .dtr-day-merged .fi-ta-text-item {
            color: #94a3b8 !important;
            font-weight: 600 !important;
        }

        .dtr-hrs-credited .fi-ta-text-item {
            color: #34d399 !important;
            font-weight: 700 !important;
            font-size: 0.8rem !important;
        }

        .dtr-hrs-merged .fi-ta-text-item {
            color: #94a3b8 !important;
            font-weight: 600 !important;
        }

        .dtr-hrs-raw .fi-ta-text-item {
            color: #cbd5e1 !important;
            font-weight: 600 !important;
        }

        .dtr-muted-dash,
        .dtr-muted-dash .fi-ta-text-item {
            color: #475569 !important;
            font-weight: 500 !important;
        }

        .fi-page .fi-ta .fi-badge {
            padding: 0.14rem 0.5rem;
            font-size: 0.675rem;
            font-weight: 700;
            border-radius: 9999px;
            white-space: nowrap;
        }

        .fi-page .fi-ta-actions {
            display: flex;
            flex-direction: row;
            flex-wrap: nowrap;
            align-items: center;
            justify-content: flex-end;
            gap: 0.35rem;
            padding: 0.25rem 0.55rem !important;
            white-space: nowrap;
        }

        .fi-page .dtr-ot-pill-btn {
            display: inline-flex !important;
            align-items: center;
            gap: 0.25rem;
            padding: 0.2rem 0.52rem !important;
            border-radius: 9999px !important;
            font-size: 0.685rem !important;
            font-weight: 700 !important;
            line-height: 1.2 !important;
            transition: background-color 120ms ease, border-color 120ms ease;
        }

        .fi-page .dtr-ot-approve {
            background: rgba(16, 185, 129, 0.14) !important;
            border: 1px solid rgba(52, 211, 153, 0.35) !important;
            color: #34d399 !important;
        }

        .fi-page .dtr-ot-approve:hover {
            background: rgba(16, 185, 129, 0.25) !important;
            border-color: rgba(52, 211, 153, 0.6) !important;
        }

        .fi-page .dtr-ot-reject {
            background: rgba(244, 63, 94, 0.14) !important;
            border: 1px solid rgba(251, 113, 133, 0.35) !important;
            color: #fb7185 !important;
        }

        .fi-page .dtr-ot-reject:hover {
            background: rgba(244, 63, 94, 0.25) !important;
            border-color: rgba(251, 113, 133, 0.6) !important;
        }

        /* Keep the row-action column (Approve OT / Reject OT / ⋮ menu) pinned and always reachable,
           even when optional columns are toggled on and the table scrolls horizontally. */
        .fi-page .fi-ta-content-ctn,
        .fi-page .fi-ta-content {
            overflow-x: auto;
        }

        .fi-panel-hr .fi-page .fi-ta-table thead th.fi-ta-header-cell:last-child,
        .fi-panel-hr .fi-page .fi-ta-table tbody td.fi-ta-cell:last-child {
            position: sticky;
            right: 0;
            z-index: 5;
            width: 1%;
            min-width: 3rem;
            white-space: nowrap;
            background: #111d34 !important;
            box-shadow: -10px 0 12px -10px rgba(2, 6, 23, 0.88);
        }

        /* Lift the row/cell above sibling sticky cells only while its dropdown is open,
           keeping z-index well below Filament modals (z-40). */
        .fi-panel-hr .fi-page .fi-ta-table tbody tr.fi-ta-row:has([aria-expanded="true"]),
        .fi-panel-hr .fi-page .fi-ta-table tbody tr.fi-ta-row:has(.fi-dropdown-panel:not([style*="display: none"])) {
            position: relative;
            z-index: 15 !important;
        }

        .fi-panel-hr .fi-page .fi-ta-table tbody td.fi-ta-cell:last-child:has([aria-expanded="true"]),
        .fi-panel-hr .fi-page .fi-ta-table tbody td.fi-ta-cell:last-child:has(.fi-dropdown-panel:not([style*="display: none"])) {
            z-index: 18 !important;
        }

        .fi-panel-hr .fi-page .fi-ta-actions .fi-dropdown-panel {
            z-index: 20 !important;
        }

        .fi-panel-hr .fi-page .fi-ta-table thead th.fi-ta-header-cell:last-child {
            z-index: 6;
            background: #15233e !important;
        }

        .fi-panel-hr .fi-page .fi-ta-table tbody tr.fi-ta-row:nth-child(even) td.fi-ta-cell:last-child {
            background: #122039 !important;
        }

        .fi-panel-hr .fi-page .fi-ta-table tbody tr.fi-ta-row.dtr-row-absent td.fi-ta-cell:last-child {
            background: #24172b !important;
        }

        .fi-panel-hr .fi-page .fi-ta-table tbody tr.fi-ta-row.dtr-row-attention td.fi-ta-cell:last-child {
            background: #221d23 !important;
        }

        .fi-panel-hr .fi-page .fi-ta-table tbody tr.fi-ta-row:hover td.fi-ta-cell:last-child {
            background: #162849 !important;
        }

        @media (max-width: 1200px) {
            .dtr-summary-strip {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 820px) {
            .dtr-controls-cluster {
                width: 100%;
                justify-content: space-between;
            }
            .dtr-summary-strip {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .dtr-topbar {
                padding: 0.85rem 1rem;
            }
            .dtr-title {
                font-size: 1.15rem;
            }
            .dtr-period-picker {
                width: 100%;
                justify-content: space-between;
            }
            .dtr-period-select {
                flex: 1 1 auto;
            }
            .dtr-actions-row {
                width: 100%;
            }
            .dtr-actions-row .dtr-btn {
                flex: 1 1 auto;
            }
        }

        @media (max-width: 420px) {
            .dtr-summary-strip {
                grid-template-columns: 1fr;
            }
        }
    </style>

    <div class="dtr-manage-workspace">
        {{-- Hero Header with Inline Period Switcher --}}
        <header class="dtr-topbar">
            <div class="dtr-emp-profile">
                <div class="dtr-emp-avatar">
                    @if ($employee?->user?->profile_photo_url)
                        <img src="{{ $employee->user->profile_photo_url }}" alt="{{ $employee->full_name }}" />
                    @else
                        <span>{{ $initials }}</span>
                    @endif
                </div>

                <div class="dtr-emp-details">
                    <p class="dtr-eyebrow">DAILY TIME RECORD</p>
                    <div class="dtr-emp-name-row">
                        <h1 class="dtr-title">{{ $employee?->full_name ?? 'Employee DTR' }}</h1>
                        <span class="dtr-badge-code">{{ $employee?->company_id ?? $employee?->uid ?? 'N/A' }}</span>
                    </div>

                    <div class="dtr-emp-subtitle">
                        @if ($branch)
                            <span>{{ $branch->branch_name }}</span>
                        @endif

                        @if ($employee?->designation)
                            <span class="dtr-meta-dot">&bull;</span>
                            <span>{{ $employee->designation->title }}</span>
                        @endif

                        @if ($employee?->department)
                            <span class="dtr-meta-dot">&bull;</span>
                            <span>{{ $employee->department->name }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="dtr-controls-cluster">
                <div class="dtr-period-picker" title="Select Payroll Period">
                    <x-filament::icon icon="heroicon-m-calendar-days" class="dtr-period-picker-icon" />
                    <label for="dtr-manage-period-select" class="sr-only">Payroll Period</label>
                    <select
                        id="dtr-manage-period-select"
                        class="dtr-period-select"
                        wire:change="changePayrollPeriod($event.target.value)"
                    >
                        @forelse ($periods as $periodOption)
                            <option
                                value="{{ $periodOption->publicKey() }}"
                                @selected($period && (int) $period->id === (int) $periodOption->id)
                            >
                                {{ $periodOption->title }}
                            </option>
                        @empty
                            <option value="">No payroll periods</option>
                        @endforelse
                    </select>
                    @if ($period)
                        <span class="dtr-period-status {{ $period->is_locked ? 'locked' : 'open' }}">
                            {{ $period->is_locked ? 'Locked' : 'Open' }}
                        </span>
                    @endif
                </div>

                <div class="dtr-actions-row">
                    @if ($printUrl)
                        <a href="{{ $printUrl }}" target="_blank" class="dtr-btn" title="Print D.T.R">
                            <x-filament::icon icon="heroicon-m-printer" class="dtr-btn-icon" />
                            <span>Print</span>
                        </a>
                    @endif

                    @if ($exportUrl)
                        <a href="{{ $exportUrl }}" target="_blank" class="dtr-btn" title="Export D.T.R to Excel">
                            <x-filament::icon icon="heroicon-m-arrow-down-tray" class="dtr-btn-icon" />
                            <span>Export</span>
                        </a>
                    @endif

                    <a href="{{ $returnUrl }}" class="dtr-btn return-btn" title="Return to HR Daily Time Record">
                        <x-filament::icon icon="heroicon-m-arrow-left" class="dtr-btn-icon" />
                        <span>Return</span>
                    </a>
                </div>
            </div>
        </header>

        {{-- Compact 5-Card KPI Summary --}}
        <section class="dtr-summary-strip" aria-label="Employee DTR Period Summary">
            <div class="dtr-stat-card theme-blue">
                <div class="dtr-stat-icon-wrapper">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="w-4 h-4" />
                </div>
                <div class="dtr-stat-copy">
                    <span class="dtr-stat-label">Days Worked</span>
                    <div class="dtr-stat-value">{{ number_format($metrics['total_days_work'], 1) }} d</div>
                    <div class="dtr-stat-meta">
                        <span>{{ number_format($metrics['total_entries']) }} {{ \Illuminate\Support\Str::plural('entry', $metrics['total_entries']) }}@if (($metrics['holiday_days'] ?? 0) > 0) &bull; {{ $metrics['holiday_days'] }} Hol @endif @if (($metrics['saturday_wfh_days'] ?? 0) > 0) &bull; {{ $metrics['saturday_wfh_days'] }} WFH @endif</span>
                    </div>
                </div>
            </div>

            <div class="dtr-stat-card theme-emerald">
                <div class="dtr-stat-icon-wrapper">
                    <x-filament::icon icon="heroicon-o-clock" class="w-4 h-4" />
                </div>
                <div class="dtr-stat-copy">
                    <span class="dtr-stat-label">Work Hours</span>
                    <div class="dtr-stat-value">{{ number_format($metrics['credited_work_hrs'] / 60, 1) }} hrs</div>
                    <div class="dtr-stat-meta">{{ number_format($metrics['credited_work_hrs']) }} mins</div>
                </div>
            </div>

            <div class="dtr-stat-card theme-amber">
                <div class="dtr-stat-icon-wrapper">
                    <x-filament::icon icon="heroicon-o-bolt" class="w-4 h-4" />
                </div>
                <div class="dtr-stat-copy">
                    <span class="dtr-stat-label">Overtime</span>
                    <div class="dtr-stat-value">{{ number_format($metrics['credited_overtime'] / 60, 1) }} hrs</div>
                    <div class="dtr-stat-meta">
                        @if ($metrics['pending_ot_count'] > 0)
                            <span class="pending-tag">{{ $metrics['pending_ot_count'] }} pending</span>
                        @else
                            <span>{{ number_format($metrics['credited_overtime']) }}m credited</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="dtr-stat-card theme-purple">
                <div class="dtr-stat-icon-wrapper">
                    <x-filament::icon icon="heroicon-o-exclamation-circle" class="w-4 h-4" />
                </div>
                <div class="dtr-stat-copy">
                    <span class="dtr-stat-label">Late / Undertime</span>
                    <div class="dtr-stat-value">
                        @if ($metrics['late'] > 0 || $metrics['undertime'] > 0)
                            {{ $metrics['late'] }}m / {{ $metrics['undertime'] }}m
                        @else
                            0m
                        @endif
                    </div>
                    <div class="dtr-stat-meta">{{ $metrics['late'] }}m Late &bull; {{ $metrics['undertime'] }}m UT</div>
                </div>
            </div>

            <div class="dtr-stat-card theme-red">
                <div class="dtr-stat-icon-wrapper">
                    <x-filament::icon icon="heroicon-o-no-symbol" class="w-4 h-4" />
                </div>
                <div class="dtr-stat-copy">
                    <span class="dtr-stat-label">Absences</span>
                    <div class="dtr-stat-value">{{ $absentDaysLabel }} d</div>
                    <div class="dtr-stat-meta">
                        @if (($metrics['saturday_absent_hours'] ?? 0) > 0)
                            <span>{{ number_format($metrics['saturday_absent_hours']) }}h Sat absent</span>
                        @else
                            <span>0h Sat</span>
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>

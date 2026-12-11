<style data-master-data-theme>
    /* Keep native HR dark shell canvas — zero white or pitch-black containers */
    .fi-panel-hr .fi-page:has(.master-data-page),
    .fi-panel-hr .fi-page:has(.master-data-page) .fi-page-header-main-ctn,
    .fi-panel-hr .fi-page:has(.master-data-page) .fi-page-main,
    .fi-panel-hr .fi-page:has(.master-data-page) .fi-page-content {
        width: 100% !important;
        max-width: 100% !important;
    }

    .fi-panel-hr .fi-page:has(.master-data-page) .fi-page-header-main-ctn {
        gap: 0.95rem !important;
        padding-block: 0.75rem 1.25rem !important;
    }

    .master-data-page {
        display: flex;
        flex-direction: column;
        gap: 0.95rem;
        width: 100%;
        min-width: 0;
        padding-bottom: 1.25rem;
    }

    /* --- Header Banner (System Blue -> Deep Slate Navy, matching Dashboard & DTR Manage) --- */
    .master-data-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 0.85rem 1.25rem;
        width: 100%;
        padding: 0.85rem 1.2rem;
        border: 1px solid rgba(59, 130, 246, 0.45) !important;
        border-radius: 12px !important;
        background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%) !important;
        box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
        color: #ffffff;
    }

    .master-data-header-copy {
        min-width: 0;
    }

    .master-data-eyebrow {
        color: #93c5fd !important;
        font-size: 0.65rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.07em !important;
        line-height: 1.1 !important;
        text-transform: uppercase !important;
    }

    .master-data-title-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
        margin-top: 0.15rem;
    }

    .master-data-title {
        margin: 0;
        font-size: 1.2rem;
        line-height: 1.25;
        font-weight: 800;
        letter-spacing: -0.015em;
        color: #ffffff;
    }

    .master-data-branch-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.14rem 0.55rem;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 700;
        background: rgba(15, 23, 42, 0.55);
        border: 1px solid rgba(147, 197, 253, 0.38);
        color: #dbeafe;
    }

    .master-data-subtitle {
        margin: 0.2rem 0 0;
        font-size: 0.775rem;
        line-height: 1.35;
        color: #dbeafe;
    }

    /* --- Header Controls: Segmented Tabs & Action Buttons --- */
    .master-data-header-controls {
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 0.55rem;
    }

    .master-data-header-controls .fi-tabs {
        background: rgba(10, 31, 68, 0.6) !important;
        border: 1px solid rgba(147, 197, 253, 0.3) !important;
        border-radius: 9px !important;
        padding: 3px !important;
        gap: 3px !important;
        box-shadow: none !important;
    }

    .master-data-header-controls .fi-tabs-item {
        gap: 0.38rem;
        min-height: 1.95rem !important;
        padding: 0.32rem 0.75rem !important;
        font-size: 0.76rem !important;
        font-weight: 650 !important;
        border-radius: 6px !important;
        color: #cbd5e1 !important;
        transition: background-color 150ms ease, color 150ms ease !important;
    }

    .master-data-header-controls .fi-tabs-item > .fi-icon {
        width: 0.95rem;
        height: 0.95rem;
    }

    .master-data-header-controls .fi-tabs-item[aria-selected="true"],
    .master-data-header-controls .fi-tabs-item.fi-active,
    .master-data-header-controls .fi-tabs-item--active {
        background: #2563eb !important;
        color: #ffffff !important;
        box-shadow: 0 1px 4px rgba(2, 6, 23, 0.35) !important;
    }

    .master-data-header-controls .fi-tabs-item:not([aria-selected="true"]):hover {
        background: rgba(255, 255, 255, 0.1) !important;
        color: #ffffff !important;
    }

    .master-data-header-controls .fi-ac {
        gap: 0.5rem !important;
    }

    .master-data-header-controls .fi-btn {
        min-height: 2.1rem !important;
        height: 2.1rem !important;
        gap: 0.375rem !important;
        padding: 0 0.85rem !important;
        font-size: 0.76rem !important;
        font-weight: 700 !important;
        border-radius: 8px !important;
        background: rgba(15, 23, 42, 0.58) !important;
        border: 1px solid rgba(147, 197, 253, 0.35) !important;
        color: #f8fafc !important;
        box-shadow: none !important;
        transition: background-color 150ms ease, border-color 150ms ease, transform 150ms ease !important;
    }

    .master-data-header-controls .fi-btn svg {
        color: #93c5fd !important;
    }

    .master-data-header-controls .fi-btn.fi-color-primary {
        background: #2563eb !important;
        border-color: rgba(147, 197, 253, 0.5) !important;
        color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(2, 6, 23, 0.3) !important;
    }

    .master-data-header-controls .fi-btn.fi-color-primary svg {
        color: #ffffff !important;
    }

    .master-data-header-controls .fi-btn:hover {
        background: rgba(15, 23, 42, 0.85) !important;
        border-color: rgba(191, 219, 254, 0.65) !important;
        transform: translateY(-1px) !important;
    }

    .master-data-header-controls .fi-btn.fi-color-primary:hover {
        background: #1d4ed8 !important;
        border-color: #93c5fd !important;
    }

    /* --- 4-Card KPI Summary Strip (Matching HR Dashboard & DTR Manage) --- */
    .master-data-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
        width: 100%;
    }

    .master-data-kpi-card {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.35rem;
        min-height: 5rem;
        padding: 0.8rem 0.95rem 0.8rem 1.05rem;
        border-radius: 12px;
        border: 1px solid #1e293b;
        background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
        box-shadow: 0 2px 8px -2px rgba(2, 6, 23, 0.35);
        text-decoration: none;
        overflow: hidden;
        transition: border-color 150ms ease, transform 150ms ease, box-shadow 150ms ease;
    }

    a.master-data-kpi-card:hover {
        border-color: rgba(96, 165, 250, 0.55);
        transform: translateY(-1px);
        box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.25);
    }

    .master-data-kpi-card::before {
        content: '';
        position: absolute;
        inset: 0 auto 0 0;
        width: 3.5px;
        background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
    }

    .master-data-kpi-card--emerald::before {
        background: linear-gradient(180deg, #10b981 0%, #059669 100%);
    }

    .master-data-kpi-card--amber::before {
        background: linear-gradient(180deg, #f59e0b 0%, #d97706 100%);
    }

    .master-data-kpi-card--slate::before {
        background: linear-gradient(180deg, #94a3b8 0%, #475569 100%);
    }

    .master-data-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .master-data-kpi-label {
        color: #94a3b8;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        line-height: 1.25;
        text-transform: uppercase;
    }

    .master-data-kpi-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.85rem;
        height: 1.85rem;
        border-radius: 8px;
        background: rgba(37, 99, 235, 0.2);
        color: #60a5fa;
        flex-shrink: 0;
    }

    .master-data-kpi-icon svg {
        width: 1.1rem;
        height: 1.1rem;
    }

    .master-data-kpi-card--emerald .master-data-kpi-icon {
        background: rgba(5, 150, 105, 0.2);
        color: #34d399;
    }

    .master-data-kpi-card--amber .master-data-kpi-icon {
        background: rgba(217, 119, 6, 0.2);
        color: #fbbf24;
    }

    .master-data-kpi-card--slate .master-data-kpi-icon {
        background: rgba(100, 116, 139, 0.22);
        color: #cbd5e1;
    }

    .master-data-kpi-value {
        color: #ffffff;
        font-size: 1.55rem;
        font-weight: 800;
        letter-spacing: -0.025em;
        line-height: 1.1;
    }

    /* --- Slate-Navy Table Card (Replacing Pitch-Black #000000) --- */
    .master-data-page .fi-ta,
    .dark .master-data-page .fi-ta {
        max-width: 100% !important;
        min-width: 0 !important;
        border: none !important;
        box-shadow: none !important;
        background: transparent !important;
        outline: none !important;
        padding: 0 !important;
    }

    .master-data-page .fi-ta-ctn,
    .dark .master-data-page .fi-ta-ctn {
        max-width: 100% !important;
        min-width: 0 !important;
        background: #0f172a !important;
        border: 1px solid #1e293b !important;
        border-top: 3px solid #2563eb !important;
        border-radius: 12px !important;
        box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
        overflow: hidden !important;
        overflow-x: auto !important;
        --tw-ring-color: transparent !important;
        --tw-ring-offset-width: 0px !important;
        --tw-ring-shadow: none !important;
        --tw-ring-offset-shadow: none !important;
        outline: none !important;
    }

    /* --- Table Header Toolbar (Search & Filters) --- */
    .master-data-page .fi-ta-header,
    .master-data-page .fi-ta-header-toolbar,
    .dark .master-data-page .fi-ta-header,
    .dark .master-data-page .fi-ta-header-toolbar {
        background: #132038 !important;
        border-bottom: 1px solid #1e293b !important;
        padding: 0.7rem 1rem !important;
        gap: 0.65rem !important;
    }

    .master-data-page .fi-ta-header-heading,
    .dark .master-data-page .fi-ta-header-heading {
        color: #f8fafc !important;
        font-size: 0.875rem !important;
        font-weight: 750 !important;
    }

    .master-data-page .fi-ta-header-toolbar > div:last-child {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: wrap;
        gap: 0.6rem;
        min-width: 0;
        margin-left: auto;
    }

    .master-data-page .fi-ta-search-field {
        width: clamp(14rem, 24vw, 21rem);
        max-width: 100%;
    }

    .master-data-page .fi-ta-search-field .fi-input-wrp,
    .dark .master-data-page .fi-ta-search-field .fi-input-wrp {
        background: #0f172a !important;
        border: 1px solid #334155 !important;
        border-radius: 8px !important;
        box-shadow: none !important;
        transition: border-color 150ms ease, box-shadow 150ms ease !important;
    }

    .master-data-page .fi-ta-search-field .fi-input-wrp:focus-within,
    .dark .master-data-page .fi-ta-search-field .fi-input-wrp:focus-within {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.22) !important;
    }

    .master-data-page .fi-ta-search-field input {
        background: transparent !important;
        color: #f8fafc !important;
        font-size: 0.8rem !important;
    }

    .master-data-page .fi-ta-search-field input::placeholder {
        color: #64748b !important;
    }

    .master-data-page .fi-ta-search-field .fi-icon-btn,
    .master-data-page .fi-ta-search-field svg {
        color: #60a5fa !important;
    }

    .master-data-page .fi-ta-filters-trigger-action-ctn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 2.35rem;
    }

    .master-data-page .fi-ta-filters-trigger-action,
    .dark .master-data-page .fi-ta-filters-trigger-action,
    .dark .master-data-page .fi-ta-header-toolbar .fi-icon-btn,
    .dark .master-data-page .fi-ta-header-toolbar .fi-btn {
        background: #0f172a !important;
        border: 1px solid #334155 !important;
        border-radius: 8px !important;
        color: #cbd5e1 !important;
        padding: 0.4rem 0.65rem !important;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease !important;
    }

    .master-data-page .fi-ta-filters-trigger-action:hover,
    .dark .master-data-page .fi-ta-filters-trigger-action:hover,
    .dark .master-data-page .fi-ta-header-toolbar .fi-icon-btn:hover,
    .dark .master-data-page .fi-ta-header-toolbar .fi-btn:hover {
        color: #ffffff !important;
        border-color: rgba(96, 165, 250, 0.55) !important;
        background: rgba(37, 99, 235, 0.2) !important;
    }

    .master-data-page .fi-ta-filters-trigger-action .fi-badge {
        background: #2563eb !important;
        color: #ffffff !important;
        font-weight: 700 !important;
    }

    /* --- Table Layout & Column Headers --- */
    .master-data-page .fi-ta-content {
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch;
    }

    .master-data-page .fi-ta table,
    .dark .master-data-page .fi-ta table {
        width: 100%;
        min-width: 920px;
        background: #0f172a !important;
        border-collapse: separate !important;
        border-spacing: 0 !important;
    }

    .master-data-page.master-data-branches .fi-ta table {
        min-width: 580px;
    }

    .master-data-page .fi-ta-table thead,
    .master-data-page .fi-ta table thead,
    .dark .master-data-page .fi-ta-table thead,
    .dark .master-data-page .fi-ta table thead {
        background: #16243d !important;
    }

    .master-data-page .fi-ta-header-cell,
    .dark .master-data-page .fi-ta-header-cell {
        background: #16243d !important;
        border-bottom: 1px solid #233554 !important;
        padding: 0.62rem 0.9rem !important;
        white-space: nowrap !important;
    }

    .master-data-page .fi-ta-header-cell-label,
    .dark .master-data-page .fi-ta-header-cell-label {
        color: #93c5fd !important;
        font-size: 0.7rem !important;
        font-weight: 750 !important;
        letter-spacing: 0.04em !important;
        text-transform: uppercase !important;
    }

    .master-data-page .fi-ta-header-cell svg,
    .master-data-page .fi-ta-header-cell .fi-ta-header-cell-sort-icon {
        color: #60a5fa !important;
    }

    /* --- Table Body & Alternating Slate Rows --- */
    .master-data-page .fi-ta-table tbody,
    .master-data-page .fi-ta table tbody,
    .dark .master-data-page .fi-ta-table tbody,
    .dark .master-data-page .fi-ta table tbody {
        background: #0f172a !important;
    }

    .master-data-page .fi-ta-table tbody tr,
    .master-data-page .fi-ta table tbody tr,
    .dark .master-data-page .fi-ta-table tbody tr,
    .dark .master-data-page .fi-ta table tbody tr {
        background: #0f172a !important;
        transition: background-color 140ms ease !important;
    }

    .master-data-page .fi-ta-table tbody tr:nth-child(even),
    .master-data-page .fi-ta table tbody tr:nth-child(even),
    .dark .master-data-page .fi-ta-table tbody tr:nth-child(even),
    .dark .master-data-page .fi-ta table tbody tr:nth-child(even) {
        background: #121d33 !important;
    }

    .master-data-page .fi-ta-table tbody tr:hover,
    .master-data-page .fi-ta table tbody tr:hover,
    .dark .master-data-page .fi-ta-table tbody tr:hover,
    .dark .master-data-page .fi-ta table tbody tr:hover {
        background: rgba(37, 99, 235, 0.16) !important;
    }

    .master-data-page .fi-ta-cell,
    .dark .master-data-page .fi-ta-cell {
        padding: 0.48rem 0.9rem !important;
        vertical-align: middle !important;
        border-bottom: 1px solid rgba(51, 65, 85, 0.55) !important;
    }

    .master-data-page .fi-ta-text {
        min-height: 1.95rem;
        padding: 0 !important;
    }

    .master-data-page .fi-ta-text-item,
    .dark .master-data-page .fi-ta-text-item {
        font-size: 0.8rem !important;
        line-height: 1.35 !important;
        color: #e2e8f0 !important;
    }

    .master-data-page .fi-ta-cell-employee-lastname .fi-ta-text-item,
    .dark .master-data-page .fi-ta-cell-employee-lastname .fi-ta-text-item,
    .master-data-page .fi-ta-cell-branch-name .fi-ta-text-item,
    .dark .master-data-page .fi-ta-cell-branch-name .fi-ta-text-item {
        color: #ffffff !important;
        font-weight: 650 !important;
    }

    .master-data-page :is(.fi-ta-cell-employee-department-name, .fi-ta-cell-employee-branch-branch-name, .fi-ta-cell-branch-address) .fi-ta-text-item {
        color: #cbd5e1 !important;
    }

    .master-data-page .fi-ta-actions {
        white-space: nowrap;
        padding: 0.15rem 0.35rem !important;
    }

    .master-data-page .fi-ta-actions :is(.fi-icon-btn, .fi-btn) {
        color: #94a3b8 !important;
        border-radius: 7px !important;
    }

    .master-data-page .fi-ta-actions :is(.fi-icon-btn, .fi-btn):hover {
        background: rgba(59, 130, 246, 0.18) !important;
        color: #ffffff !important;
    }

    .master-data-page .fi-ta-empty-state,
    .dark .master-data-page .fi-ta-empty-state {
        background: #0f172a !important;
    }

    /* --- Refined Semantic Badges --- */
    .master-data-page .fi-ta-cell-employee-uid .fi-badge {
        background: rgba(37, 99, 235, 0.2) !important;
        border: 1px solid rgba(96, 165, 250, 0.38) !important;
        color: #93c5fd !important;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace !important;
        font-size: 0.72rem !important;
        font-weight: 700 !important;
        border-radius: 6px !important;
        padding: 2px 7px !important;
    }

    .master-data-page .fi-ta-cell-employee-designation-title .fi-badge {
        background: rgba(51, 65, 85, 0.45) !important;
        border: 1px solid #334155 !important;
        color: #e2e8f0 !important;
        font-size: 0.72rem !important;
        font-weight: 600 !important;
        border-radius: 6px !important;
        padding: 2px 8px !important;
    }

    .master-data-page .fi-ta-cell-employee-accounts-count .fi-badge {
        background: rgba(37, 99, 235, 0.22) !important;
        border: 1px solid rgba(96, 165, 250, 0.4) !important;
        color: #93c5fd !important;
        font-size: 0.74rem !important;
        font-weight: 700 !important;
        border-radius: 9999px !important;
        padding: 2px 9px !important;
    }

    .master-data-page .fi-ta-cell-employee-employment-type .fi-badge {
        font-size: 0.71rem !important;
        font-weight: 700 !important;
        border-radius: 9999px !important;
        padding: 2px 9px !important;
    }

    .master-data-page .fi-ta-cell-employee-employment-type .fi-badge.fi-color-success {
        background: rgba(16, 185, 129, 0.16) !important;
        border: 1px solid rgba(52, 211, 153, 0.35) !important;
        color: #6ee7b7 !important;
    }

    .master-data-page .fi-ta-cell-employee-employment-type .fi-badge.fi-color-warning {
        background: rgba(245, 158, 11, 0.16) !important;
        border: 1px solid rgba(251, 191, 36, 0.36) !important;
        color: #fcd34d !important;
    }

    .master-data-page .fi-ta-cell-employee-employment-type .fi-badge.fi-color-info {
        background: rgba(14, 165, 233, 0.16) !important;
        border: 1px solid rgba(56, 189, 248, 0.35) !important;
        color: #7dd3fc !important;
    }

    .master-data-page .fi-ta-cell-employee-employment-type .fi-badge.fi-color-danger {
        background: rgba(239, 68, 68, 0.18) !important;
        border: 1px solid rgba(248, 113, 113, 0.38) !important;
        color: #fca5a5 !important;
    }

    /* Employment ended rows */
    .master-data-page .fi-ta-table tbody tr.employee-employment-ended > td,
    .dark .master-data-page .fi-ta-table tbody tr.employee-employment-ended > td {
        background: rgba(127, 29, 29, 0.22) !important;
        color: #fecaca !important;
    }

    .master-data-page .fi-ta-table tbody tr.employee-employment-ended:hover > td,
    .dark .master-data-page .fi-ta-table tbody tr.employee-employment-ended:hover > td {
        background: rgba(153, 27, 27, 0.34) !important;
    }

    /* --- Pagination Footer --- */
    .master-data-page .fi-ta-pagination,
    .master-data-page .fi-pagination,
    .dark .master-data-page .fi-ta-pagination,
    .dark .master-data-page .fi-pagination {
        background: #132038 !important;
        border-top: 1px solid #1e293b !important;
        padding: 0.65rem 1rem !important;
    }

    .master-data-page .fi-pagination-record-select .fi-select-input-wrp,
    .master-data-page .fi-pagination .fi-input-wrp,
    .master-data-page .fi-pagination select,
    .dark .master-data-page .fi-pagination-record-select .fi-select-input-wrp,
    .dark .master-data-page .fi-pagination .fi-input-wrp,
    .dark .master-data-page .fi-pagination select {
        background: #0f172a !important;
        border-color: #334155 !important;
        color: #e2e8f0 !important;
        border-radius: 7px !important;
        font-size: 0.78rem !important;
    }

    .master-data-page .fi-pagination select option {
        background: #0f172a;
        color: #f8fafc;
    }

    .master-data-page .fi-pagination-nav-btn,
    .master-data-page .fi-pagination .fi-btn,
    .master-data-page .fi-pagination .fi-icon-btn,
    .dark .master-data-page .fi-pagination-nav-btn,
    .dark .master-data-page .fi-pagination .fi-btn,
    .dark .master-data-page .fi-pagination .fi-icon-btn {
        background: #0f172a !important;
        border: 1px solid #334155 !important;
        color: #cbd5e1 !important;
        border-radius: 7px !important;
        font-size: 0.78rem !important;
        transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease !important;
    }

    .master-data-page .fi-pagination-nav-btn:hover,
    .master-data-page .fi-pagination .fi-btn:hover,
    .master-data-page .fi-pagination .fi-icon-btn:hover,
    .dark .master-data-page .fi-pagination-nav-btn:hover,
    .dark .master-data-page .fi-pagination .fi-btn:hover,
    .dark .master-data-page .fi-pagination .fi-icon-btn:hover {
        background: rgba(37, 99, 235, 0.2) !important;
        border-color: rgba(96, 165, 250, 0.5) !important;
        color: #ffffff !important;
    }

    .master-data-page .fi-pagination .fi-btn.fi-active,
    .master-data-page .fi-pagination .fi-active .fi-btn,
    .dark .master-data-page .fi-pagination .fi-btn.fi-active,
    .dark .master-data-page .fi-pagination .fi-active .fi-btn {
        background: #2563eb !important;
        border-color: #3b82f6 !important;
        color: #ffffff !important;
    }

    /* --- Sleek Horizontal Scrollbar --- */
    .master-data-page :is(.fi-ta-ctn, .fi-ta-content)::-webkit-scrollbar {
        height: 7px;
    }

    .master-data-page :is(.fi-ta-ctn, .fi-ta-content)::-webkit-scrollbar-track {
        background: #0b1324;
    }

    .master-data-page :is(.fi-ta-ctn, .fi-ta-content)::-webkit-scrollbar-thumb {
        background: #334155;
        border-radius: 999px;
    }

    .master-data-page :is(.fi-ta-ctn, .fi-ta-content)::-webkit-scrollbar-thumb:hover {
        background: #475569;
    }

    /* --- Tablet Breakpoint (<= 1024px) --- */
    @media (max-width: 1024px) {
        .master-data-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .master-data-toolbar {
            padding: 0.8rem 1rem;
        }
    }

    /* --- Mobile Breakpoint (<= 640px) --- */
    @media (max-width: 640px) {
        .master-data-toolbar {
            align-items: stretch;
            gap: 0.75rem;
            padding: 0.8rem 0.9rem;
            border-radius: 10px !important;
        }

        .master-data-title {
            font-size: 1.05rem;
        }

        .master-data-header-controls {
            width: 100%;
            flex-direction: column;
            align-items: stretch;
            gap: 0.5rem;
        }

        .master-data-header-controls .fi-tabs {
            width: 100% !important;
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
        }

        .master-data-header-controls .fi-tabs-item {
            justify-content: center !important;
            width: 100% !important;
        }

        .master-data-header-controls .fi-ac {
            width: 100%;
            display: flex !important;
        }

        .master-data-header-controls .fi-ac > * {
            flex: 1 1 auto;
        }

        .master-data-header-controls .fi-btn {
            width: 100% !important;
            justify-content: center !important;
        }

        .master-data-kpi-grid {
            gap: 0.55rem;
        }

        .master-data-kpi-card {
            min-height: 4.35rem;
            padding: 0.65rem 0.75rem 0.65rem 0.85rem;
        }

        .master-data-kpi-value {
            font-size: 1.3rem;
        }

        .master-data-page .fi-ta-ctn {
            border-radius: 10px !important;
        }

        .master-data-page .fi-ta-header,
        .master-data-page .fi-ta-header-toolbar,
        .dark .master-data-page .fi-ta-header,
        .dark .master-data-page .fi-ta-header-toolbar {
            padding: 0.65rem 0.75rem !important;
        }

        .master-data-page .fi-ta-header-toolbar > div:last-child {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }

        .master-data-page .fi-ta-search-field {
            flex: 1 1 auto;
            width: auto;
        }
    }
</style>

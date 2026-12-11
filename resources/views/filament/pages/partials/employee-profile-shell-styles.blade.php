<style data-employee-profile-shell>
    /* Keep HR panel native dark outer background — zero white or #000000 containers */
    .fi-panel-hr .fi-page:has(.employee-details-page-shell),
    .fi-panel-hr .fi-page:has(.employee-details-page-shell) .fi-page-header-main-ctn,
    .fi-panel-hr .fi-page:has(.employee-details-page-shell) .fi-page-main,
    .fi-panel-hr .fi-page:has(.employee-details-page-shell) .fi-page-content,
    .fi-panel-hr .fi-page:has(.employee-details-page-shell) .fi-page-content > *,
    .fi-panel-hr .employee-details-page-shell,
    .fi-panel-hr .employee-details-page-shell > *,
    .fi-panel-hr .employee-details-page-shell form,
    .fi-panel-hr .employee-details-page-shell .fi-form,
    .fi-panel-hr .employee-details-page-shell .fi-sc,
    .fi-panel-hr .employee-details-page-shell .fi-schema,
    .fi-panel-hr .employee-details-page-shell .fi-tabs {
        max-width: none !important;
        min-width: 0;
        width: 100% !important;
    }

    .fi-panel-hr .fi-page:has(.employee-details-page-shell) .fi-page-header-main-ctn {
        gap: 0.95rem !important;
        padding-block: 0.75rem 1.5rem !important;
    }

    .fi-panel-hr .fi-page:has(.employee-details-page-shell) .fi-page-content {
        background: transparent !important;
    }

    .fi-panel-hr .employee-details-page-shell {
        display: flex;
        flex-direction: column;
        gap: 0.95rem;
        background: transparent;
        color: #f8fafc;
    }

    /* --- Employee Profile Hero Banner (Matching HR Dashboard & DTR Manage) --- */
    .employee-record-header {
        align-items: center;
        background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%);
        border: 1px solid rgba(59, 130, 246, 0.45);
        border-radius: 12px;
        box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
        color: #ffffff;
        display: flex;
        flex-wrap: wrap;
        gap: 0.9rem 1.5rem;
        justify-content: space-between;
        min-width: 0;
        padding: 0.95rem 1.25rem;
        width: 100%;
    }

    .employee-record-header-copy {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
        min-width: 0;
    }

    .employee-record-eyebrow {
        color: #93c5fd;
        font-size: 0.65rem;
        font-weight: 800;
        letter-spacing: 0.07em;
        line-height: 1.1;
        margin: 0;
        text-transform: uppercase;
    }

    .employee-record-identity {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        min-width: 0;
    }

    .employee-record-avatar {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.75rem;
        height: 2.75rem;
        border-radius: 9999px;
        background: rgba(15, 23, 42, 0.65);
        border: 1.5px solid rgba(147, 197, 253, 0.5);
        color: #dbeafe;
        font-size: 0.9rem;
        font-weight: 800;
        flex-shrink: 0;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(2, 6, 23, 0.35);
    }

    .employee-record-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .employee-record-title-block {
        display: flex;
        flex-direction: column;
        gap: 0.2rem;
        min-width: 0;
    }

    .employee-record-name-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem 0.6rem;
    }

    .employee-record-header h1 {
        color: #ffffff;
        font-size: 1.3rem;
        font-weight: 800;
        letter-spacing: -0.015em;
        line-height: 1.2;
        margin: 0;
        overflow-wrap: anywhere;
    }

    .employee-record-id-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.12rem 0.48rem;
        border-radius: 6px;
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.7rem;
        font-weight: 700;
        background: rgba(15, 23, 42, 0.55);
        border: 1px solid rgba(147, 197, 253, 0.4);
        color: #93c5fd;
        white-space: nowrap;
    }

    .employee-record-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 0.12rem 0.55rem;
        border-radius: 9999px;
        font-size: 0.68rem;
        font-weight: 700;
        white-space: nowrap;
        background: rgba(16, 185, 129, 0.2);
        border: 1px solid rgba(52, 211, 153, 0.42);
        color: #6ee7b7;
    }

    .employee-record-status-pill.is-probationary {
        background: rgba(245, 158, 11, 0.2);
        border-color: rgba(251, 191, 36, 0.42);
        color: #fcd34d;
    }

    .employee-record-status-pill.is-ended {
        background: rgba(239, 68, 68, 0.22);
        border-color: rgba(248, 113, 113, 0.45);
        color: #fca5a5;
    }

    .employee-record-subtitle {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.35rem 0.5rem;
        color: #dbeafe;
        font-size: 0.78rem;
        line-height: 1.35;
    }

    .employee-record-dot {
        color: rgba(191, 219, 254, 0.65);
    }

    .employee-record-header-actions {
        flex: 0 0 auto;
    }

    .employee-record-header-actions .fi-ac {
        align-items: center;
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        justify-content: flex-end;
    }

    .employee-record-header-actions .fi-btn {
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

    .employee-record-header-actions .fi-btn svg {
        color: #93c5fd !important;
    }

    .employee-record-header-actions .fi-btn.fi-color-primary {
        background: #2563eb !important;
        border-color: rgba(147, 197, 253, 0.5) !important;
        color: #ffffff !important;
        box-shadow: 0 1px 3px rgba(2, 6, 23, 0.3) !important;
    }

    .employee-record-header-actions .fi-btn.fi-color-primary svg {
        color: #ffffff !important;
    }

    .employee-record-header-actions .fi-btn:hover {
        background: rgba(15, 23, 42, 0.85) !important;
        border-color: rgba(191, 219, 254, 0.65) !important;
        transform: translateY(-1px) !important;
    }

    .employee-record-header-actions .fi-btn.fi-color-primary:hover {
        background: #1d4ed8 !important;
        border-color: #93c5fd !important;
    }

    /* --- 4-Card Quick Profile Strip --- */
    .employee-profile-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 0.75rem;
        width: 100%;
    }

    .employee-profile-kpi-card {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 0.3rem;
        min-height: 5rem;
        padding: 0.78rem 0.95rem 0.78rem 1.05rem;
        border-radius: 12px;
        border: 1px solid #1e293b;
        background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
        box-shadow: 0 2px 8px -2px rgba(2, 6, 23, 0.35);
        overflow: hidden;
    }

    .employee-profile-kpi-card::before {
        content: '';
        position: absolute;
        inset: 0 auto 0 0;
        width: 3.5px;
        background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
    }

    .employee-profile-kpi-card--sky::before {
        background: linear-gradient(180deg, #38bdf8 0%, #0284c7 100%);
    }

    .employee-profile-kpi-card--emerald::before {
        background: linear-gradient(180deg, #10b981 0%, #059669 100%);
    }

    .employee-profile-kpi-card--amber::before {
        background: linear-gradient(180deg, #f59e0b 0%, #d97706 100%);
    }

    .employee-profile-kpi-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
    }

    .employee-profile-kpi-label {
        color: #94a3b8;
        font-size: 0.675rem;
        font-weight: 700;
        letter-spacing: 0.04em;
        line-height: 1.2;
        text-transform: uppercase;
    }

    .employee-profile-kpi-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 1.8rem;
        height: 1.8rem;
        border-radius: 8px;
        background: rgba(37, 99, 235, 0.2);
        color: #60a5fa;
        flex-shrink: 0;
    }

    .employee-profile-kpi-icon svg {
        width: 1.05rem;
        height: 1.05rem;
    }

    .employee-profile-kpi-card--sky .employee-profile-kpi-icon {
        background: rgba(2, 132, 199, 0.2);
        color: #38bdf8;
    }

    .employee-profile-kpi-card--emerald .employee-profile-kpi-icon {
        background: rgba(5, 150, 105, 0.2);
        color: #34d399;
    }

    .employee-profile-kpi-card--amber .employee-profile-kpi-icon {
        background: rgba(217, 119, 6, 0.2);
        color: #fbbf24;
    }

    .employee-profile-kpi-value {
        color: #ffffff;
        font-size: 0.95rem;
        font-weight: 750;
        line-height: 1.25;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .employee-profile-kpi-meta {
        color: #94a3b8;
        font-size: 0.72rem;
        line-height: 1.25;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    /* --- Account Status Pills --- */
    .employee-details-page-shell .employee-account-status {
        align-items: center;
        border: 1px solid;
        border-radius: 9999px;
        display: inline-flex;
        font-size: 0.75rem;
        font-weight: 700;
        line-height: 1.25;
        padding: 0.25rem 0.65rem;
    }

    .employee-details-page-shell .employee-account-status.is-enabled {
        background: rgba(16, 185, 129, 0.16);
        border-color: rgba(52, 211, 153, 0.4);
        color: #6ee7b7;
    }

    .employee-details-page-shell .employee-account-status.is-disabled {
        background: rgba(239, 68, 68, 0.18);
        border-color: rgba(248, 113, 113, 0.4);
        color: #fca5a5;
    }

    .employee-details-page-shell .employee-account-status.is-missing {
        background: rgba(100, 116, 139, 0.2);
        border-color: rgba(148, 163, 184, 0.4);
        color: #cbd5e1;
    }

    /* --- Tabs & Slate-Navy Form Card (Replacing #000000) --- */
    .fi-panel-hr .employee-details-page-shell .fi-sc-tabs {
        border-radius: 12px;
        box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
        overflow: hidden;
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-tabs > .fi-tabs {
        background: #132038 !important;
        border: 1px solid #1e293b !important;
        border-top: 3px solid #2563eb !important;
        border-radius: 12px 12px 0 0 !important;
        gap: 0.3rem;
        margin-bottom: 0;
        overflow-x: auto;
        padding: 0.45rem 0.65rem;
        scrollbar-width: thin;
        -webkit-overflow-scrolling: touch;
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-tabs > .fi-tabs .fi-tabs-item {
        flex: 0 0 auto;
        font-size: 0.8rem;
        font-weight: 650;
        min-height: 2.25rem;
        padding: 0.35rem 0.8rem;
        border-radius: 8px;
        white-space: nowrap;
        transition: background-color 150ms ease, color 150ms ease;
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-tabs > .fi-tabs .fi-tabs-item.fi-active {
        background: #2563eb !important;
        color: #ffffff !important;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.35);
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-tabs > .fi-tabs .fi-tabs-item:not(.fi-active) {
        color: #cbd5e1;
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-tabs > .fi-tabs .fi-tabs-item:not(.fi-active):hover {
        background: rgba(255, 255, 255, 0.07);
        color: #ffffff;
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-tabs > .fi-sc-tabs-tab.fi-active {
        background: #0f172a !important;
        border: 1px solid #1e293b !important;
        border-radius: 0 0 12px 12px !important;
        border-top: 0 !important;
        min-width: 0;
        padding: 1.25rem 1.35rem;
    }

    /* --- Inner Form Sections --- */
    .fi-panel-hr .employee-details-page-shell .fi-sc-section > .fi-section {
        background: transparent !important;
        border: 0 !important;
        border-radius: 0;
        box-shadow: none !important;
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-section .fi-section-header {
        background: transparent !important;
        border-bottom: 1px solid #1e293b !important;
        padding: 0.5rem 0 0.65rem 0.65rem !important;
        position: relative;
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-section .fi-section-header::before {
        content: '';
        position: absolute;
        inset: 0.55rem auto 0.65rem 0;
        width: 3px;
        border-radius: 999px;
        background: #3b82f6;
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-section .fi-section-header-heading {
        color: #f8fafc !important;
        font-size: 0.875rem !important;
        font-weight: 750 !important;
        letter-spacing: -0.01em;
    }

    .fi-panel-hr .employee-details-page-shell .fi-sc-section .fi-section-content {
        padding: 1rem 0 1.15rem !important;
    }

    /* --- Form Labels, Helper Text, and Slate-Navy Field Inputs --- */
    .fi-panel-hr .employee-details-page-shell .fi-fo-field-wrp-label span {
        color: #94a3b8 !important;
        font-size: 0.775rem !important;
        font-weight: 650 !important;
    }

    .fi-panel-hr .employee-details-page-shell .fi-fo-field-wrp-helper-text {
        color: #64748b !important;
        font-size: 0.72rem !important;
    }

    .fi-panel-hr .employee-details-page-shell :is(input, select, textarea):disabled {
        color: #f8fafc !important;
        opacity: 1 !important;
        -webkit-text-fill-color: #f8fafc !important;
    }

    .fi-panel-hr .employee-details-page-shell :is(.fi-input-wrp, .fi-select-input) {
        background: #132038 !important;
        border-color: #233554 !important;
        border-radius: 8px !important;
        color: #f8fafc !important;
        color-scheme: dark;
        box-shadow: none !important;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .fi-panel-hr .employee-details-page-shell .fi-input-wrp :is(.fi-input, input, select, textarea) {
        background: transparent !important;
        color: #f8fafc !important;
    }

    .fi-panel-hr .employee-details-page-shell .fi-input-wrp:focus-within {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.22) !important;
    }

    .fi-panel-hr .employee-details-page-shell :is(input, select, textarea)::placeholder {
        color: #64748b !important;
    }

    .fi-panel-hr .employee-details-page-shell select option {
        background: #0f172a;
        color: #f8fafc;
    }

    /* --- Profile Preview, Change Summary, and Empty Cards --- */
    .employee-profile-preview-card {
        display: grid;
        place-items: center;
        gap: 0.75rem;
        padding: 1.25rem;
        border-radius: 10px;
        border: 1px solid #1e293b;
        background: #132038;
    }

    .employee-change-summary-card {
        display: grid;
        gap: 0.35rem;
        padding: 0.85rem 1rem;
        border-radius: 10px;
        border: 1px solid #1e293b;
        border-left: 3.5px solid #3b82f6;
        background: #132038;
    }

    .employee-empty-notice {
        padding: 1rem;
        border-radius: 10px;
        border: 1px dashed #233554;
        background: #132038;
        color: #94a3b8;
        font-size: 0.8rem;
        text-align: center;
    }

    /* --- Deductions & Loans Summary Tables (Slate-Navy Theme) --- */
    .employee-details-page-shell :is(.employee-deductions-table, .employee-loans-table) {
        background: #0f172a;
        border: 1px solid #1e293b;
        border-radius: 10px;
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .employee-details-page-shell .employee-deductions-table table { min-width: 680px; }
    .employee-details-page-shell .employee-loans-table table { min-width: 980px; }

    .employee-details-page-shell :is(.employee-deductions-table, .employee-loans-table) th {
        background: #16243d;
        border-bottom: 1px solid #233554;
        color: #93c5fd;
        font-size: 0.7rem;
        font-weight: 750;
        letter-spacing: 0.04em;
        padding: 0.65rem 0.9rem !important;
        text-transform: uppercase;
        white-space: nowrap;
    }

    .employee-details-page-shell :is(.employee-deductions-table, .employee-loans-table) td {
        background: #0f172a;
        border-bottom: 1px solid rgba(51, 65, 85, 0.55) !important;
        color: #e2e8f0;
        padding: 0.62rem 0.9rem !important;
        vertical-align: middle;
    }

    .employee-details-page-shell :is(.employee-deductions-table, .employee-loans-table) tbody tr:nth-child(even) td {
        background: #121d33;
    }

    .employee-details-page-shell :is(.employee-deductions-table, .employee-loans-table) tbody tr:hover td {
        background: rgba(37, 99, 235, 0.14);
    }

    .employee-loan-status-pill {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 0.7rem;
        font-weight: 700;
        background: rgba(37, 99, 235, 0.2);
        border: 1px solid rgba(96, 165, 250, 0.38);
        color: #93c5fd;
    }

    /* --- Edit Form Save Bar --- */
    .employee-details-save-actions {
        align-items: center;
        background: #132038;
        border: 1px solid #1e293b;
        border-radius: 12px;
        display: flex;
        justify-content: flex-end;
        margin-top: 0.25rem;
        padding: 0.85rem 1.15rem;
    }

    .employee-details-save-actions button {
        min-width: 10rem;
    }

    /* --- Tablet Breakpoint (<= 1024px) --- */
    @media (max-width: 1024px) {
        .employee-profile-kpi-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    /* --- Mobile Breakpoint (<= 640px) --- */
    @media (max-width: 640px) {
        .employee-record-header {
            align-items: stretch;
            padding: 0.85rem 0.95rem;
            border-radius: 10px;
        }

        .employee-record-identity {
            align-items: flex-start;
        }

        .employee-record-header h1 {
            font-size: 1.1rem;
        }

        .employee-record-header-actions {
            width: 100%;
        }

        .employee-record-header-actions .fi-ac {
            width: 100%;
            justify-content: stretch;
        }

        .employee-record-header-actions .fi-ac > * {
            flex: 1 1 auto;
        }

        .employee-record-header-actions .fi-btn {
            width: 100% !important;
            justify-content: center !important;
        }

        .employee-profile-kpi-grid {
            gap: 0.55rem;
        }

        .employee-profile-kpi-card {
            min-height: 4.4rem;
            padding: 0.65rem 0.75rem 0.65rem 0.85rem;
        }

        .fi-panel-hr .employee-details-page-shell .fi-sc-tabs > .fi-sc-tabs-tab.fi-active {
            padding: 0.9rem;
        }

        .fi-panel-hr .employee-details-page-shell .fi-sc-section .fi-section-content {
            padding: 0.8rem 0 0.95rem !important;
        }

        .employee-details-save-actions {
            padding: 0.75rem;
        }

        .employee-details-save-actions button {
            width: 100%;
        }
    }
</style>

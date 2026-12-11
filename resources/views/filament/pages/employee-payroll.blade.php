<x-filament-panels::page>
    @include('filament.pages.partials.system-gradient-page-header-styles')
    <style>
        /* Match Dashboard / DTR / Payroll Gradient Header & Slate-Navy Surfaces */
        .fi-page-header-main-ctn > header.fi-header {
            padding: 0.9rem 1.25rem !important;
            border: 1px solid rgba(59, 130, 246, 0.45) !important;
            border-radius: 12px !important;
            background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%) !important;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
        }

        .fi-page-header-main-ctn > header.fi-header .fi-header-heading::before {
            content: "WORKFORCE PAYROLL";
            color: #93c5fd !important;
            font-size: 0.65rem;
            letter-spacing: 0.07em;
        }

        .fi-page-header-main-ctn > header.fi-header .fi-header-heading {
            font-size: 1.25rem !important;
        }

        .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn .fi-btn {
            height: 2.1rem;
            min-height: 2.1rem;
            border-radius: 8px;
            font-size: 0.76rem;
            font-weight: 700;
        }

        .employee-payroll-workspace {
            display: grid;
            gap: 0.7rem;
            min-width: 0;
        }

        /* ── Context / Employee Header Bar ── */
        .employee-payroll-context {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 8px 14px;
            padding: 0.7rem 1rem 0.7rem 1.15rem;
            border-radius: 12px;
            border: 1px solid #1e293b;
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            box-shadow: 0 2px 10px -3px rgba(2, 6, 23, 0.4);
            overflow: hidden;
        }

        .employee-payroll-context::before {
            content: '';
            position: absolute;
            inset: 0 auto 0 0;
            width: 3.5px;
            background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
        }

        .dark .employee-payroll-context {
            border-color: #1e293b;
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            box-shadow: 0 2px 10px -3px rgba(2, 6, 23, 0.4);
        }

        .employee-payroll-identity {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
        }

        .employee-payroll-avatar {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, rgb(59, 130, 246) 0%, rgb(99, 102, 241) 100%);
            color: #ffffff;
            display: grid;
            place-items: center;
            font-size: 0.85rem;
            font-weight: 750;
            letter-spacing: 0.02em;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(99, 102, 241, 0.25);
        }

        .employee-payroll-identity-copy {
            display: flex;
            flex-direction: column;
            gap: 2px;
            min-width: 0;
        }

        .employee-payroll-period-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.72rem;
            font-weight: 600;
            color: rgb(100, 116, 139);
        }
        .dark .employee-payroll-period-badge {
            color: rgb(148, 163, 184);
        }

        .employee-payroll-name {
            color: rgb(15, 23, 42);
            font-size: 1.05rem;
            font-weight: 750;
            line-height: 1.25;
            overflow-wrap: anywhere;
        }
        .dark .employee-payroll-name {
            color: rgb(248, 250, 252);
        }

        .employee-payroll-meta {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 6px 12px;
            margin: 0;
        }

        .employee-payroll-meta-item {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 8px;
            background: rgba(241, 245, 249, 0.8);
            border: 1px solid rgba(226, 232, 240, 0.8);
            font-size: 0.76rem;
        }
        .dark .employee-payroll-meta-item {
            background: #16243d;
            border-color: #233554;
        }

        .employee-payroll-meta-item dt {
            color: rgb(100, 116, 139);
            font-size: 0.68rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .dark .employee-payroll-meta-item dt {
            color: rgb(148, 163, 184);
        }

        .employee-payroll-meta-item dd {
            color: rgb(15, 23, 42);
            font-weight: 650;
            margin: 0;
            white-space: nowrap;
        }
        .dark .employee-payroll-meta-item dd {
            color: rgb(241, 245, 249);
        }

        /* ── Overview Cards (Gross, Deductions, Net) ── */
        .employee-payroll-overview {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 10px;
            align-items: stretch;
        }

        .employee-payroll-total {
            min-width: 0;
            padding: 10px 14px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 12px;
            position: relative;
            overflow: hidden;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }
        .employee-payroll-total:hover {
            transform: translateY(-1px);
        }

        .employee-payroll-total-icon {
            display: grid;
            flex: 0 0 38px;
            width: 38px;
            height: 38px;
            place-items: center;
            border-radius: 10px;
            margin: 0 !important;
        }
        .employee-payroll-total-icon svg {
            width: 20px;
            height: 20px;
        }

        /* Gross Card */
        .employee-payroll-total.gross {
            background: linear-gradient(135deg, rgba(236, 253, 245, 0.7) 0%, rgba(255, 255, 255, 0.9) 100%);
            border: 1px solid rgba(16, 185, 129, 0.25);
            box-shadow: 0 1px 2px rgba(16, 185, 129, 0.05);
        }
        .employee-payroll-total.gross .employee-payroll-total-icon {
            color: rgb(5, 150, 105);
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        .dark .employee-payroll-total.gross {
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            border-color: #1e293b;
            border-left: 3.5px solid #10b981;
            box-shadow: 0 2px 8px -2px rgba(2, 6, 23, 0.35);
        }
        .dark .employee-payroll-total.gross .employee-payroll-total-icon {
            color: #34d399;
            background: rgba(5, 150, 105, 0.2);
            border-color: rgba(52, 211, 153, 0.3);
        }

        /* Deductions Card */
        .employee-payroll-total.deductions {
            background: linear-gradient(135deg, rgba(254, 242, 242, 0.7) 0%, rgba(255, 255, 255, 0.9) 100%);
            border: 1px solid rgba(244, 63, 94, 0.25);
            box-shadow: 0 1px 2px rgba(244, 63, 94, 0.05);
        }
        .employee-payroll-total.deductions .employee-payroll-total-icon {
            color: rgb(225, 29, 72);
            background: rgba(244, 63, 94, 0.15);
            border: 1px solid rgba(244, 63, 94, 0.2);
        }
        .dark .employee-payroll-total.deductions {
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            border-color: #1e293b;
            border-left: 3.5px solid #f43f5e;
            box-shadow: 0 2px 8px -2px rgba(2, 6, 23, 0.35);
        }
        .dark .employee-payroll-total.deductions .employee-payroll-total-icon {
            color: #fb7185;
            background: rgba(244, 63, 94, 0.2);
            border-color: rgba(251, 113, 133, 0.3);
        }

        /* Net Pay Card (Hero) */
        .employee-payroll-total.net {
            background: linear-gradient(135deg, rgba(239, 246, 255, 0.85) 0%, rgba(219, 234, 254, 0.6) 100%);
            border: 1px solid rgba(59, 130, 246, 0.4);
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.15);
        }
        .employee-payroll-total.net .employee-payroll-total-icon {
            color: rgb(37, 99, 235);
            background: rgba(59, 130, 246, 0.18);
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        .dark .employee-payroll-total.net {
            background: linear-gradient(180deg, #162747 0%, #0f172a 100%);
            border-color: rgba(59, 130, 246, 0.45);
            border-left: 3.5px solid #3b82f6;
            box-shadow: 0 4px 14px -4px rgba(37, 99, 235, 0.3);
        }
        .dark .employee-payroll-total.net .employee-payroll-total-icon {
            color: #93c5fd;
            background: rgba(37, 99, 235, 0.25);
            border-color: rgba(96, 165, 250, 0.4);
        }

        .employee-payroll-total-copy {
            display: flex;
            flex-direction: column;
            gap: 1px;
            min-width: 0;
        }

        .employee-payroll-total-label {
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: rgb(100, 116, 139);
        }
        .dark .employee-payroll-total-label {
            color: rgb(148, 163, 184);
        }

        .employee-payroll-total-amount {
            display: flex;
            align-items: baseline;
            gap: 3px;
            font-size: 1.15rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: rgb(15, 23, 42);
            line-height: 1.2;
        }
        .dark .employee-payroll-total-amount {
            color: rgb(248, 250, 252);
        }

        .employee-payroll-total.gross .employee-payroll-total-amount {
            color: rgb(5, 150, 105);
        }
        .dark .employee-payroll-total.gross .employee-payroll-total-amount {
            color: rgb(52, 211, 153);
        }

        .employee-payroll-total.deductions .employee-payroll-total-amount {
            color: rgb(225, 29, 72);
        }
        .dark .employee-payroll-total.deductions .employee-payroll-total-amount {
            color: rgb(251, 113, 133);
        }

        .employee-payroll-total.net .employee-payroll-total-amount {
            color: rgb(29, 78, 216);
            font-size: 1.25rem;
        }
        .dark .employee-payroll-total.net .employee-payroll-total-amount {
            color: rgb(147, 197, 253);
        }

        .employee-payroll-currency {
            font-size: 0.8rem;
            font-weight: 600;
            opacity: 0.75;
        }

        /* ── Compact Adjustments Form & Tabs ── */
        .employee-payroll-adjustments {
            min-width: 0;
        }
        .employee-payroll-adjustments .fi-section {
            border-radius: 12px !important;
            overflow: hidden;
            border-color: #1e293b !important;
            border-top: 3px solid #2563eb !important;
            background: #0f172a !important;
            box-shadow: 0 4px 14px -4px rgba(2, 6, 23, 0.4) !important;
        }
        .employee-payroll-adjustments .fi-section-header {
            padding: 9px 14px !important;
            background: #132038 !important;
            border-bottom: 1px solid #1e293b !important;
            cursor: pointer;
        }
        .employee-payroll-adjustments .fi-section.fi-collapsed .fi-section-header {
            border-bottom: 0 !important;
        }
        .employee-payroll-adjustments .fi-section-header-heading {
            font-size: 0.84rem !important;
            font-weight: 750 !important;
            color: #f8fafc !important;
        }
        .employee-payroll-adjustments .fi-section-header-description {
            font-size: 0.72rem !important;
            color: #94a3b8 !important;
        }
        .employee-payroll-adjustments .fi-section-content {
            padding: 10px 14px 14px !important;
            background: #0f172a !important;
        }
        .employee-payroll-adjustments .fi-sc-tabs,
        .employee-payroll-adjustments .fi-tabs {
            background: #132038 !important;
            border: 1px solid #233554 !important;
            border-radius: 9px !important;
            padding: 3px !important;
            gap: 4px !important;
        }
        .employee-payroll-adjustments .fi-tabs-item {
            padding: 5px 12px !important;
            border-radius: 7px !important;
            font-size: 0.76rem !important;
            font-weight: 650 !important;
            color: #94a3b8 !important;
            transition: all 0.14s ease;
        }
        .employee-payroll-adjustments .fi-tabs-item:hover {
            color: #f8fafc !important;
            background: rgba(59, 130, 246, 0.1) !important;
        }
        .employee-payroll-adjustments .fi-tabs-item.fi-active,
        .employee-payroll-adjustments .fi-tabs-item[aria-selected="true"] {
            background: #2563eb !important;
            color: #ffffff !important;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.35) !important;
        }
        .employee-payroll-adjustments .fi-tabs-item.fi-active svg,
        .employee-payroll-adjustments .fi-tabs-item[aria-selected="true"] svg {
            color: #ffffff !important;
        }
        .employee-payroll-adjustments .fi-fo-field-wrp-label span {
            font-size: 0.74rem !important;
            font-weight: 650 !important;
            color: #cbd5e1 !important;
        }
        .employee-payroll-adjustments .fi-input-wrp {
            background: #132038 !important;
            border-color: #233554 !important;
            border-radius: 8px !important;
            min-height: 2.15rem !important;
        }
        .employee-payroll-adjustments .fi-input-wrp:focus-within {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2) !important;
        }
        .employee-payroll-adjustments .fi-input {
            padding-top: 0.35rem !important;
            padding-bottom: 0.35rem !important;
            font-size: 0.8rem !important;
            color: #f8fafc !important;
            font-variant-numeric: tabular-nums;
        }
        .employee-payroll-adjustments .fi-input::placeholder {
            color: #64748b !important;
            font-size: 0.74rem !important;
        }

        /* ── Statement Container & 4 Columns ── */
        .employee-payroll-statement {
            background: #0f172a;
            border: 1px solid #1e293b;
            border-top: 3px solid #2563eb;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
        }

        .employee-payroll-groups {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }

        .employee-payroll-group {
            min-width: 0;
            padding: 12px 14px;
            display: flex;
            flex-direction: column;
            background: #0f172a;
        }

        .employee-payroll-group + .employee-payroll-group {
            border-left: 1px solid #1e293b;
        }

        .employee-payroll-group-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin: -12px -14px 8px;
            padding: 9px 14px;
            background: #132038;
            border-bottom: 1px solid #1e293b;
        }
        .employee-payroll-group-title {
            display: flex;
            align-items: center;
            gap: 8px;
            min-width: 0;
        }

        .employee-payroll-group-icon {
            width: 26px;
            height: 26px;
            border-radius: 7px;
            display: grid;
            place-items: center;
            flex-shrink: 0;
        }
        .employee-payroll-group-icon svg {
            width: 15px;
            height: 15px;
        }

        .employee-payroll-group-icon.rate {
            color: rgb(2, 132, 199);
            background: rgba(2, 132, 199, 0.12);
        }
        .dark .employee-payroll-group-icon.rate {
            color: rgb(56, 189, 248);
            background: rgba(2, 132, 199, 0.18);
        }

        .employee-payroll-group-icon.earnings {
            color: rgb(5, 150, 105);
            background: rgba(16, 185, 129, 0.12);
        }
        .dark .employee-payroll-group-icon.earnings {
            color: rgb(52, 211, 153);
            background: rgba(16, 185, 129, 0.18);
        }

        .employee-payroll-group-icon.deductions {
            color: rgb(225, 29, 72);
            background: rgba(244, 63, 94, 0.12);
        }
        .dark .employee-payroll-group-icon.deductions {
            color: rgb(251, 113, 133);
            background: rgba(244, 63, 94, 0.18);
        }

        .employee-payroll-group-icon.remittances {
            color: rgb(124, 58, 237);
            background: rgba(139, 92, 246, 0.12);
        }
        .dark .employee-payroll-group-icon.remittances {
            color: rgb(167, 139, 250);
            background: rgba(139, 92, 246, 0.18);
        }

        .employee-payroll-group h3 {
            color: rgb(15, 23, 42);
            font-size: 0.84rem;
            font-weight: 750;
            margin: 0;
            letter-spacing: -0.01em;
        }
        .dark .employee-payroll-group h3 {
            color: rgb(248, 250, 252);
        }

        .employee-payroll-metrics {
            display: flex;
            flex-direction: column;
            gap: 1px;
            margin: 0;
            flex: 1 1 auto;
        }

        .employee-payroll-metric {
            display: flex;
            gap: 8px;
            justify-content: space-between;
            align-items: center;
            min-width: 0;
            padding: 4px 6px;
            border-radius: 5px;
            border-bottom: 1px solid rgba(226, 232, 240, 0.6);
            transition: background 0.12s ease;
        }
        .employee-payroll-metric:last-child {
            border-bottom: 0;
        }
        .dark .employee-payroll-metric {
            border-bottom-color: rgba(255, 255, 255, 0.04);
        }

        .employee-payroll-metric:hover {
            background: rgba(0, 0, 0, 0.03);
        }
        .dark .employee-payroll-metric:hover {
            background: rgba(255, 255, 255, 0.03);
        }

        .employee-payroll-metric dt {
            color: rgb(100, 116, 139);
            font-size: 0.74rem;
            font-weight: 500;
            line-height: 1.35;
        }
        .dark .employee-payroll-metric dt {
            color: rgb(148, 163, 184);
        }

        .employee-payroll-metric dd {
            color: rgb(15, 23, 42);
            font-size: 0.79rem;
            font-variant-numeric: tabular-nums;
            font-weight: 650;
            margin: 0;
            text-align: right;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .dark .employee-payroll-metric dd {
            color: rgb(241, 245, 249);
        }

        /* Dim zero-value rows so non-zero amounts pop! */
        .employee-payroll-metric.is-zero {
            opacity: 0.55;
        }
        .employee-payroll-metric.is-zero dd {
            color: rgb(148, 163, 184);
            font-weight: 500;
        }
        .dark .employee-payroll-metric.is-zero dd {
            color: rgb(100, 116, 139);
            font-weight: 500;
        }

        /* Overridden / Adjusted metric highlighting */
        .employee-payroll-metric.is-overridden {
            opacity: 1 !important;
            background: rgba(245, 158, 11, 0.08);
            border-left: 2px solid rgb(245, 158, 11);
            padding-left: 8px;
        }
        .dark .employee-payroll-metric.is-overridden {
            background: rgba(245, 158, 11, 0.12);
            border-left-color: rgb(251, 191, 36);
        }
        .employee-payroll-metric-label-wrap {
            display: flex;
            flex-direction: column;
            gap: 1px;
            min-width: 0;
        }
        .employee-payroll-metric-title {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
        }
        .employee-payroll-adjusted-badge {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            padding: 1px 5px;
            border-radius: 9999px;
            font-size: 0.62rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            background: rgba(245, 158, 11, 0.18);
            color: rgb(180, 83, 9);
            border: 1px solid rgba(245, 158, 11, 0.35);
        }
        .dark .employee-payroll-adjusted-badge {
            background: rgba(245, 158, 11, 0.22);
            color: rgb(252, 211, 77);
            border-color: rgba(251, 191, 36, 0.4);
        }
        .employee-payroll-system-sub {
            font-size: 0.65rem;
            color: rgb(100, 116, 139);
            font-variant-numeric: tabular-nums;
        }
        .dark .employee-payroll-system-sub {
            color: rgb(148, 163, 184);
        }
        .employee-payroll-reset-inline {
            display: inline-flex;
            align-items: center;
            padding: 0 4px;
            margin-left: 4px;
            border-radius: 4px;
            font-size: 0.63rem;
            font-weight: 700;
            color: rgb(225, 29, 72);
            background: rgba(244, 63, 94, 0.1);
            border: 1px solid rgba(244, 63, 94, 0.25);
            cursor: pointer;
            transition: background 0.12s ease;
        }
        .employee-payroll-reset-inline:hover {
            background: rgba(244, 63, 94, 0.2);
        }
        .dark .employee-payroll-reset-inline {
            color: rgb(251, 113, 133);
            background: rgba(244, 63, 94, 0.18);
            border-color: rgba(244, 63, 94, 0.35);
        }
        .employee-payroll-notes-banner {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            padding: 8px 12px;
            border-radius: 8px;
            font-size: 0.78rem;
            background: rgba(245, 158, 11, 0.08);
            border: 1px solid rgba(245, 158, 11, 0.3);
            color: rgb(146, 64, 14);
        }
        .dark .employee-payroll-notes-banner {
            background: rgba(245, 158, 11, 0.12);
            border-color: rgba(251, 191, 36, 0.3);
            color: rgb(253, 230, 138);
        }

        .employee-payroll-loan-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            margin-top: 4px;
            padding: 4px 8px;
            border-radius: 6px;
            background: rgba(30, 41, 59, 0.55);
            border: 1px dashed #233554;
            color: #93c5fd;
            font-size: 0.7rem;
            font-weight: 650;
            cursor: pointer;
            transition: background 0.12s ease, border-color 0.12s ease;
        }
        .employee-payroll-loan-toggle:hover {
            background: rgba(37, 99, 235, 0.16);
            border-color: rgba(59, 130, 246, 0.45);
        }

        /* Column Footers / Subtotals */
        .employee-payroll-col-footer {
            margin-top: 10px;
            padding: 8px 10px;
            border-radius: 8px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.74rem;
            background: #132038;
            border: 1px solid #233554;
        }

        .employee-payroll-col-footer span {
            color: rgb(100, 116, 139);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            font-size: 0.68rem;
        }
        .dark .employee-payroll-col-footer span {
            color: rgb(148, 163, 184);
        }

        .employee-payroll-col-footer strong {
            font-size: 0.82rem;
            font-weight: 750;
            font-variant-numeric: tabular-nums;
            color: rgb(15, 23, 42);
        }
        .dark .employee-payroll-col-footer strong {
            color: rgb(248, 250, 252);
        }

        .employee-payroll-col-footer.positive strong {
            color: rgb(5, 150, 105);
        }
        .dark .employee-payroll-col-footer.positive strong {
            color: rgb(52, 211, 153);
        }

        .employee-payroll-col-footer.negative strong {
            color: rgb(225, 29, 72);
        }
        .dark .employee-payroll-col-footer.negative strong {
            color: rgb(251, 113, 133);
        }

        .employee-payroll-col-footer.remittances strong {
            color: rgb(124, 58, 237);
        }
        .dark .employee-payroll-col-footer.remittances strong {
            color: rgb(167, 139, 250);
        }

        .employee-payroll-empty {
            border: 1px dashed rgb(203, 213, 225);
            border-radius: 10px;
            color: rgb(100, 116, 139);
            padding: 28px;
            text-align: center;
        }
        .dark .employee-payroll-empty {
            border-color: rgb(71, 85, 105);
            color: rgb(148, 163, 184);
        }

        @media (max-width: 1120px) {
            .employee-payroll-groups {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .employee-payroll-group:nth-child(odd) {
                border-left: 0;
            }
            .employee-payroll-group:nth-child(n + 3) {
                border-top: 1px solid #1e293b;
            }
        }

        @media (max-width: 720px) {
            .employee-payroll-groups {
                grid-template-columns: 1fr;
            }
            .employee-payroll-group + .employee-payroll-group {
                border-left: 0;
                border-top: 1px solid #1e293b;
            }
            .employee-payroll-overview {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .employee-payroll-total.net {
                grid-column: 1 / -1;
            }
            .employee-payroll-meta {
                width: 100%;
            }
        }

        @media (max-width: 560px) {
            .employee-payroll-overview {
                grid-template-columns: 1fr;
            }
            .employee-payroll-adjustments,
            .employee-payroll-total.net {
                grid-column: auto;
            }
            .employee-payroll-context {
                padding: 10px;
            }
            .employee-payroll-meta {
                gap: 6px;
            }
        }

        .payroll-print-table {
            display: none;
        }

        @media print {
            .employee-payroll-overview,
            .employee-payroll-adjustments,
            .employee-payroll-statement {
                display: none !important;
            }

            .payroll-print-table {
                display: block !important;
            }
        }
    </style>

    @php
        $payrollRow = $this->payrollRow;
        $money = static fn (mixed $value): string => blank($value) && $value !== 0 && $value !== '0'
            ? '-'
            : number_format((float) $value, 2);
        $number = static fn (mixed $value): string => blank($value) && $value !== 0 && $value !== '0'
            ? '-'
            : rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
        $isZero = static fn (mixed $value): bool => blank($value) || (float) $value == 0;
        $overriddenFields = $payrollRow['overridden_fields'] ?? [];
        $systemValues = $payrollRow['system_values'] ?? [];
        $isOverridden = static fn (string $key) => in_array($key, $overriddenFields, true);
        $canResetInline = (bool) $this->selectedPeriod && ! $this->selectedPeriod->is_locked;

        $remittancesTotal = 0;
        $deductionsSubtotal = 0;
        if ($payrollRow) {
            $remittancesTotal = (float) ($payrollRow['sss_loan'] ?? 0)
                + (float) ($payrollRow['sss_ee'] ?? 0)
                + (float) ($payrollRow['hdmf_loan'] ?? 0)
                + (float) ($payrollRow['hdmf_ee'] ?? 0)
                + (float) ($payrollRow['phic_ee'] ?? 0);

            $deductionsSubtotal = (float) ($payrollRow['total_deductions'] ?? 0) - $remittancesTotal;
        }

        $initials = '';
        if ($this->employee) {
            $first = mb_substr((string) $this->employee->firstname, 0, 1);
            $last = mb_substr((string) $this->employee->lastname, 0, 1);
            $initials = strtoupper($first . $last);
        }
    @endphp

    <div class="employee-payroll-workspace">
        <div class="employee-payroll-context">
            <div class="employee-payroll-identity">
                @if ($initials)
                    <div class="employee-payroll-avatar" aria-hidden="true">{{ $initials }}</div>
                @endif
                <div class="employee-payroll-identity-copy">
                    <span class="employee-payroll-period-badge">
                        <x-filament::icon icon="heroicon-m-calendar" class="w-3.5 h-3.5" />
                        {{ $this->selectedPeriod?->title ?: 'No payroll period selected' }}
                    </span>
                    @if ($this->employee)
                        <strong class="employee-payroll-name">{{ trim($this->employee->lastname . ', ' . (filled($this->employee->middlename) ? $this->employee->middlename . '. ' : '') . $this->employee->firstname) }}</strong>
                    @endif
                </div>
            </div>
            @if ($this->employee)
                <dl class="employee-payroll-meta">
                    <div class="employee-payroll-meta-item">
                        <x-filament::icon icon="heroicon-m-briefcase" class="w-3.5 h-3.5 opacity-60 flex-shrink-0" />
                        <div><dt>Designation</dt><dd>{{ $this->employee->designation?->title ?: '-' }}</dd></div>
                    </div>
                    <div class="employee-payroll-meta-item">
                        <x-filament::icon icon="heroicon-m-building-office-2" class="w-3.5 h-3.5 opacity-60 flex-shrink-0" />
                        <div><dt>Department</dt><dd>{{ $this->employee->department?->name ?: '-' }}</dd></div>
                    </div>
                    <div class="employee-payroll-meta-item">
                        <x-filament::icon icon="heroicon-m-map-pin" class="w-3.5 h-3.5 opacity-60 flex-shrink-0" />
                        <div><dt>Branch</dt><dd>{{ $this->employee->branch?->branch_name ?: '-' }}</dd></div>
                    </div>
                </dl>
            @endif
        </div>

        @if ($payrollRow)
            <div class="employee-payroll-overview">
                <div class="employee-payroll-total gross">
                    <span class="employee-payroll-total-icon"><x-filament::icon icon="heroicon-m-banknotes" /></span>
                    <div class="employee-payroll-total-copy">
                        <span class="employee-payroll-total-label">Gross Pay</span>
                        <strong class="employee-payroll-total-amount">
                            <span class="employee-payroll-currency">₱</span>{{ $money($payrollRow['gross_pay'] ?? null) }}
                        </strong>
                    </div>
                </div>
                <div class="employee-payroll-total deductions">
                    <span class="employee-payroll-total-icon"><x-filament::icon icon="heroicon-m-arrow-trending-down" /></span>
                    <div class="employee-payroll-total-copy">
                        <span class="employee-payroll-total-label">Total Deductions</span>
                        <strong class="employee-payroll-total-amount">
                            <span class="employee-payroll-currency">₱</span>{{ $money($payrollRow['total_deductions'] ?? null) }}
                        </strong>
                    </div>
                </div>
                <div class="employee-payroll-total net">
                    <span class="employee-payroll-total-icon"><x-filament::icon icon="heroicon-m-wallet" /></span>
                    <div class="employee-payroll-total-copy">
                        <span class="employee-payroll-total-label">Net Pay</span>
                        <strong class="employee-payroll-total-amount">
                            <span class="employee-payroll-currency">₱</span>{{ $money($payrollRow['net_pay'] ?? null) }}
                        </strong>
                    </div>
                </div>
            </div>

            @if (filled($payrollRow['adjustment_notes'] ?? null))
                <div class="employee-payroll-notes-banner">
                    <x-filament::icon icon="heroicon-m-pencil-square" class="w-4 h-4 flex-shrink-0 mt-0.5" />
                    <div>
                        <strong>Audit Note:</strong> {{ $payrollRow['adjustment_notes'] }}
                    </div>
                </div>
            @endif

            @php
                $loanColumns = $this->loanTypeColumns();
                $activeLoans = [];
                $zeroLoans = [];
                foreach ($loanColumns as $lId => $lName) {
                    if (! $isZero($payrollRow['loan_type_'.$lId] ?? null)) {
                        $activeLoans[$lId] = $lName;
                    } else {
                        $zeroLoans[$lId] = $lName;
                    }
                }
                $rateTypeRaw = strtolower((string) ($payrollRow['rate'] ?? ''));
            @endphp

            <div class="employee-payroll-statement">
                <div class="employee-payroll-groups">
                    {{-- 1. Rate & Attendance --}}
                    <section class="employee-payroll-group">
                        <div class="employee-payroll-group-header">
                            <div class="employee-payroll-group-title">
                                <span class="employee-payroll-group-icon rate"><x-filament::icon icon="heroicon-m-clock" /></span>
                                <h3>Rate & Attendance</h3>
                            </div>
                        </div>
                        <dl class="employee-payroll-metrics">
                            <div class="employee-payroll-metric"><dt>Rate Type</dt><dd>{{ $payrollRow['rate'] ?? '-' }}</dd></div>
                            @if ($rateTypeRaw !== 'daily' || ! $isZero($payrollRow['monthly_rate'] ?? null))
                                <div class="employee-payroll-metric @if ($isZero($payrollRow['monthly_rate'] ?? null)) is-zero @endif"><dt>Monthly Rate</dt><dd>{{ $money($payrollRow['monthly_rate'] ?? null) }}</dd></div>
                                <div class="employee-payroll-metric @if ($isZero($payrollRow['half_month_pay'] ?? null)) is-zero @endif"><dt>Half Month</dt><dd>{{ $money($payrollRow['half_month_pay'] ?? null) }}</dd></div>
                            @endif
                            <div class="employee-payroll-metric @if ($isZero($payrollRow['rate_per_day'] ?? null)) is-zero @endif"><dt>Daily Rate</dt><dd>{{ $money($payrollRow['rate_per_day'] ?? null) }}</dd></div>
                            <div class="employee-payroll-metric @if ($isZero($payrollRow['rate_per_hour'] ?? null)) is-zero @endif"><dt>Hourly Rate</dt><dd>{{ $money($payrollRow['rate_per_hour'] ?? null) }}</dd></div>
                            <div class="employee-payroll-metric @if ($isOverridden('days_worked')) is-overridden @elseif ($isZero($payrollRow['days_worked'] ?? null)) is-zero @endif">
                                <dt class="employee-payroll-metric-label-wrap">
                                    <span class="employee-payroll-metric-title">
                                        Days Worked
                                        @if ($isOverridden('days_worked'))
                                            <span class="employee-payroll-adjusted-badge">Adjusted</span>
                                            @if ($canResetInline)
                                                <button type="button" wire:click="clearOverride('days_worked')" class="employee-payroll-reset-inline" title="Reset to system value">× Reset</button>
                                            @endif
                                        @endif
                                    </span>
                                    @if ($isOverridden('days_worked'))
                                        <span class="employee-payroll-system-sub">Auto: {{ $number($systemValues['days_worked'] ?? 0) }} days</span>
                                    @endif
                                </dt>
                                <dd>{{ $number($payrollRow['days_worked'] ?? null) }}</dd>
                            </div>
                        </dl>
                        <div class="employee-payroll-col-footer">
                            <span>Base Pay ({{ $number($payrollRow['days_worked'] ?? null) }}d)</span>
                            <strong>₱ {{ $money($payrollRow['base_pay'] ?? null) }}</strong>
                        </div>
                    </section>

                    {{-- 2. Earnings --}}
                    <section class="employee-payroll-group">
                        <div class="employee-payroll-group-header">
                            <div class="employee-payroll-group-title">
                                <span class="employee-payroll-group-icon earnings"><x-filament::icon icon="heroicon-m-plus-circle" /></span>
                                <h3>Earnings</h3>
                            </div>
                        </div>
                        <dl class="employee-payroll-metrics">
                            <div class="employee-payroll-metric @if (! $isZero($payrollRow['salary_adjustment'] ?? null)) is-overridden @else is-zero @endif">
                                <dt class="employee-payroll-metric-label-wrap">
                                    <span class="employee-payroll-metric-title">
                                        Salary Adj.
                                        @if (! $isZero($payrollRow['salary_adjustment'] ?? null))
                                            <span class="employee-payroll-adjusted-badge">Manual</span>
                                        @endif
                                    </span>
                                </dt>
                                <dd>{{ $money($payrollRow['salary_adjustment'] ?? null) }}</dd>
                            </div>
                            @foreach ([
                                'allowance' => 'Allowance',
                                'overtime_amount' => 'Overtime Pay',
                                'shift3_premium' => 'Shift 3 (10%)',
                                'regular_holiday' => 'Regular Holiday',
                                'special_holiday' => 'Special Holiday',
                            ] as $earnKey => $earnLabel)
                                <div class="employee-payroll-metric @if ($isOverridden($earnKey)) is-overridden @elseif ($isZero($payrollRow[$earnKey] ?? null)) is-zero @endif">
                                    <dt class="employee-payroll-metric-label-wrap">
                                        <span class="employee-payroll-metric-title">
                                            {{ $earnLabel }}
                                            @if ($earnKey === 'overtime_amount' && ! $isZero($payrollRow['overtime_hours'] ?? null))
                                                <span class="employee-payroll-system-sub">({{ $number($payrollRow['overtime_hours'] ?? 0) }}h)</span>
                                            @endif
                                            @if ($isOverridden($earnKey))
                                                <span class="employee-payroll-adjusted-badge">Adjusted</span>
                                                @if ($canResetInline)
                                                    <button type="button" wire:click="clearOverride('{{ $earnKey }}')" class="employee-payroll-reset-inline" title="Reset to system value">× Reset</button>
                                                @endif
                                            @endif
                                        </span>
                                        @if ($isOverridden($earnKey))
                                            <span class="employee-payroll-system-sub">Auto: ₱{{ $money($systemValues[$earnKey] ?? 0) }}</span>
                                        @endif
                                    </dt>
                                    <dd>{{ $money($payrollRow[$earnKey] ?? null) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <div class="employee-payroll-col-footer positive">
                            <span>Gross Pay</span>
                            <strong>₱ {{ $money($payrollRow['gross_pay'] ?? null) }}</strong>
                        </div>
                    </section>

                    {{-- 3. Deductions --}}
                    <section class="employee-payroll-group" x-data="{ showZeroLoans: false }">
                        <div class="employee-payroll-group-header">
                            <div class="employee-payroll-group-title">
                                <span class="employee-payroll-group-icon deductions"><x-filament::icon icon="heroicon-m-minus-circle" /></span>
                                <h3>Deductions</h3>
                            </div>
                        </div>
                        <dl class="employee-payroll-metrics">
                            @foreach ([
                                'late' => 'Late',
                                'undertime_amount' => 'Undertime',
                                'absent' => 'Absent',
                                'halfday' => 'Half-Day',
                            ] as $dedKey => $dedLabel)
                                <div class="employee-payroll-metric @if ($isOverridden($dedKey)) is-overridden @elseif ($isZero($payrollRow[$dedKey] ?? null)) is-zero @endif">
                                    <dt class="employee-payroll-metric-label-wrap">
                                        <span class="employee-payroll-metric-title">
                                            {{ $dedLabel }}
                                            @if ($dedKey === 'undertime_amount' && ! $isZero($payrollRow['undertime_minutes'] ?? null))
                                                <span class="employee-payroll-system-sub">({{ $number($payrollRow['undertime_minutes'] ?? 0) }}m)</span>
                                            @endif
                                            @if ($isOverridden($dedKey))
                                                <span class="employee-payroll-adjusted-badge">Adjusted</span>
                                                @if ($canResetInline)
                                                    <button type="button" wire:click="clearOverride('{{ $dedKey }}')" class="employee-payroll-reset-inline" title="Reset to system value">× Reset</button>
                                                @endif
                                            @endif
                                        </span>
                                        @if ($isOverridden($dedKey))
                                            <span class="employee-payroll-system-sub">Auto: ₱{{ $money($systemValues[$dedKey] ?? 0) }}</span>
                                        @endif
                                    </dt>
                                    <dd>{{ $money($payrollRow[$dedKey] ?? null) }}</dd>
                                </div>
                            @endforeach
                            @if (! $isZero($payrollRow['unpaid_leave'] ?? null))
                                <div class="employee-payroll-metric"><dt>Unpaid Leave</dt><dd>{{ $money($payrollRow['unpaid_leave'] ?? 0) }}</dd></div>
                            @endif
                            <div class="employee-payroll-metric @if (! $isZero($payrollRow['shortages'] ?? null)) is-overridden @else is-zero @endif">
                                <dt class="employee-payroll-metric-label-wrap">
                                    <span class="employee-payroll-metric-title">
                                        Shortages
                                        @if (! $isZero($payrollRow['shortages'] ?? null))
                                            <span class="employee-payroll-adjusted-badge">Manual</span>
                                        @endif
                                    </span>
                                </dt>
                                <dd>{{ $money($payrollRow['shortages'] ?? null) }}</dd>
                            </div>
                            @foreach ([
                                'uniform' => 'Uniform',
                                'other_deductions' => 'Other Deductions',
                            ] as $compKey => $compLabel)
                                <div class="employee-payroll-metric @if ($isOverridden($compKey)) is-overridden @elseif ($isZero($payrollRow[$compKey] ?? null)) is-zero @endif">
                                    <dt class="employee-payroll-metric-label-wrap">
                                        <span class="employee-payroll-metric-title">
                                            {{ $compLabel }}
                                            @if ($isOverridden($compKey))
                                                <span class="employee-payroll-adjusted-badge">Adjusted</span>
                                                @if ($canResetInline)
                                                    <button type="button" wire:click="clearOverride('{{ $compKey }}')" class="employee-payroll-reset-inline" title="Reset to system value">× Reset</button>
                                                @endif
                                            @endif
                                        </span>
                                        @if ($isOverridden($compKey))
                                            <span class="employee-payroll-system-sub">Auto: ₱{{ $money($systemValues[$compKey] ?? 0) }}</span>
                                        @endif
                                    </dt>
                                    <dd>{{ $money($payrollRow[$compKey] ?? null) }}</dd>
                                </div>
                            @endforeach
                            @foreach ($activeLoans as $loanTypeId => $loanTypeName)
                                <div class="employee-payroll-metric"><dt>{{ $loanTypeName }}</dt><dd>{{ $money($payrollRow['loan_type_'.$loanTypeId] ?? 0) }}</dd></div>
                            @endforeach
                            @if (count($zeroLoans) > 0)
                                <button type="button" class="employee-payroll-loan-toggle" x-on:click="showZeroLoans = !showZeroLoans">
                                    <span x-text="showZeroLoans ? 'Hide inactive loans ({{ count($zeroLoans) }})' : 'Loans (0.00) · Show {{ count($zeroLoans) }}'">Loans (0.00)</span>
                                    <span x-text="showZeroLoans ? '−' : '+'">+</span>
                                </button>
                                @foreach ($zeroLoans as $loanTypeId => $loanTypeName)
                                    <div x-show="showZeroLoans" x-cloak class="employee-payroll-metric is-zero"><dt>{{ $loanTypeName }}</dt><dd>{{ $money($payrollRow['loan_type_'.$loanTypeId] ?? 0) }}</dd></div>
                                @endforeach
                            @endif
                        </dl>
                        <div class="employee-payroll-col-footer negative">
                            <span>Deductions</span>
                            <strong>₱ {{ $money($deductionsSubtotal) }}</strong>
                        </div>
                    </section>

                    {{-- 4. Remittances --}}
                    <section class="employee-payroll-group">
                        <div class="employee-payroll-group-header">
                            <div class="employee-payroll-group-title">
                                <span class="employee-payroll-group-icon remittances"><x-filament::icon icon="heroicon-m-building-library" /></span>
                                <h3>Remittances</h3>
                            </div>
                        </div>
                        <dl class="employee-payroll-metrics">
                            @foreach ([
                                'sss_ee' => 'SSS EE',
                                'sss_loan' => 'SSS Loan',
                                'hdmf_ee' => 'HDMF EE',
                                'hdmf_loan' => 'HDMF Loan',
                                'phic_ee' => 'PHIC EE',
                            ] as $remKey => $remLabel)
                                <div class="employee-payroll-metric @if ($isOverridden($remKey)) is-overridden @elseif ($isZero($payrollRow[$remKey] ?? null)) is-zero @endif">
                                    <dt class="employee-payroll-metric-label-wrap">
                                        <span class="employee-payroll-metric-title">
                                            {{ $remLabel }}
                                            @if ($isOverridden($remKey))
                                                <span class="employee-payroll-adjusted-badge">Adjusted</span>
                                                @if ($canResetInline)
                                                    <button type="button" wire:click="clearOverride('{{ $remKey }}')" class="employee-payroll-reset-inline" title="Reset to system value">× Reset</button>
                                                @endif
                                            @endif
                                        </span>
                                        @if ($isOverridden($remKey))
                                            <span class="employee-payroll-system-sub">Auto: ₱{{ $money($systemValues[$remKey] ?? 0) }}</span>
                                        @endif
                                    </dt>
                                    <dd>{{ $money($payrollRow[$remKey] ?? null) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        <div class="employee-payroll-col-footer remittances">
                            <span>Remittances</span>
                            <strong>₱ {{ $money($remittancesTotal) }}</strong>
                        </div>
                    </section>
                </div>
            </div>

            <div class="employee-payroll-adjustments">
                {{ $this->form }}
            </div>
        @else
            <div class="employee-payroll-empty">No payroll data available.</div>
        @endif

        <div class="payroll-print-table">
            @include('filament.pages.partials.payroll-detail-table', [
                'rows' => $payrollRow ? collect([$payrollRow]) : collect(),
                'loanTypeColumns' => $this->loanTypeColumns(),
            ])
        </div>
    </div>
</x-filament-panels::page>

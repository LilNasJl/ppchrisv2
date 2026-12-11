<x-filament-panels::page>
    <style>
        /* Keep native dark HR shell background — zero white outer background */
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker),
        .dark .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) {
            --dashboard-blue: #2563eb;
            --dashboard-blue-bright: #3b82f6;
            --dashboard-blue-light: #60a5fa;
            --dashboard-blue-soft: rgba(37, 99, 235, 0.18);
            --dashboard-surface: #0f172a;
            --dashboard-surface-elevated: #132038;
            --dashboard-surface-subtle: #162238;
            --dashboard-border: #1e293b;
            --dashboard-border-strong: rgba(59, 130, 246, 0.32);
            --dashboard-text: #f8fafc;
            --dashboard-text-secondary: #cbd5e1;
            --dashboard-muted: #94a3b8;
            background: transparent !important;
            border-radius: 0 !important;
            color: var(--dashboard-text);
            padding-block: 0.25rem 1.5rem;
        }

        /* Full Width Container Enforcement */
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker),
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-page-header-main-ctn,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-page-main,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-page-content,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-master-grid {
            width: 100% !important;
            max-width: 100% !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-page-header-widgets {
            padding-block: 0;
        }

        /* Master Grid Layout */
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-master-grid {
            display: block !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-master-grid > .fi-grid {
            width: 100% !important;
            max-width: 100% !important;
            gap: 1.25rem !important;
            align-items: start !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-left-col {
            display: flex !important;
            flex-direction: column !important;
            gap: 0.95rem !important;
            min-width: 0 !important;
            width: 100% !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-right-col {
            min-width: 0 !important;
            width: 100% !important;
        }

        /* Desktop Sticky Shout Out Hall (>= 1280px) */
        @media (min-width: 1280px) {
            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-master-grid > .fi-grid > div:last-child {
                position: sticky !important;
                top: 5rem !important;
                align-self: start !important;
                height: fit-content !important;
            }

            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-right-col,
            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-shoutout {
                position: sticky !important;
                top: 5rem !important;
                align-self: start !important;
                height: fit-content !important;
            }
        }

        /* Primary Hero Section Banner (System Blue -> Deep Slate Navy, matching DTR Manage) */
        .ppc-dashboard-group-header {
            background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%) !important;
            border: 1px solid rgba(59, 130, 246, 0.45);
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 3.5rem;
            padding: 0.85rem 1.15rem;
            width: 100%;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
        }

        .ppc-dashboard-group-header--with-action {
            align-items: center;
            flex-direction: row;
            flex-wrap: wrap;
            gap: 0.75rem 1rem;
            justify-content: space-between;
        }

        .ppc-dashboard-group-copy {
            min-width: 0;
            flex: 1 1 auto;
        }

        .ppc-dashboard-group-eyebrow-wrap {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            margin-bottom: 0.15rem;
        }

        .ppc-dashboard-group-eyebrow {
            color: #93c5fd;
            font-size: 0.65rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            line-height: 1.1;
            text-transform: uppercase;
        }

        .ppc-dashboard-group-header h2 {
            color: #ffffff;
            font-size: 1.125rem;
            font-weight: 800;
            letter-spacing: -0.015em;
            line-height: 1.25;
            margin: 0;
        }

        .ppc-dashboard-group-description {
            color: #dbeafe;
            font-size: 0.775rem;
            line-height: 1.35;
            margin: 0.2rem 0 0;
            max-width: 52rem;
        }

        .ppc-dashboard-header-actions {
            align-items: center;
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .ppc-dashboard-header-action {
            align-items: center;
            background: #2563eb;
            border: 1px solid rgba(147, 197, 253, 0.45);
            border-radius: 8px;
            color: #ffffff;
            display: inline-flex;
            flex: 0 0 auto;
            gap: 0.375rem;
            height: 2.05rem;
            padding: 0 0.85rem;
            font-size: 0.75rem;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 1px 3px rgba(2, 6, 23, 0.3);
            transition: background-color 150ms ease, border-color 150ms ease, transform 150ms ease;
        }

        .ppc-dashboard-header-action svg {
            color: #ffffff;
            height: 14px;
            width: 14px;
        }

        .ppc-dashboard-header-action--subtle {
            background: rgba(10, 31, 68, 0.55);
            border-color: rgba(147, 197, 253, 0.35);
            color: #f8fafc;
            box-shadow: none;
        }

        .ppc-dashboard-header-action--subtle svg {
            color: #93c5fd;
        }

        .ppc-dashboard-header-action:hover {
            background: #1d4ed8;
            border-color: #93c5fd;
            color: #ffffff;
            transform: translateY(-1px);
        }

        .ppc-dashboard-header-action--subtle:hover {
            background: rgba(15, 23, 42, 0.82);
            border-color: rgba(191, 219, 254, 0.65);
            color: #ffffff;
        }

        /* Secondary Section Header (Deep Slate Navy + System Blue Left Accent) */
        .ppc-dashboard-group-header.ppc-dashboard-group-header-attendance {
            background: linear-gradient(110deg, #132038 0%, #0f172a 100%) !important;
            border: 1px solid #1e293b !important;
            border-left: 4px solid #3b82f6 !important;
            box-shadow: 0 2px 10px -3px rgba(2, 6, 23, 0.4) !important;
            margin-top: 0.25rem;
            min-height: 3.15rem;
            padding: 0.7rem 1.1rem;
        }

        .ppc-dashboard-group-header.ppc-dashboard-group-header-attendance .ppc-dashboard-group-eyebrow {
            color: #60a5fa;
        }

        .ppc-dashboard-group-header.ppc-dashboard-group-header-attendance h2 {
            color: #f8fafc;
            font-size: 1.025rem;
        }

        /* KPI Stats Overview Grid & Cards (Slate-Navy Surface, Matching DTR Manage) */
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-page-header-widgets > .fi-grid {
            align-items: stretch;
            gap: 0.85rem;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview .fi-section-content,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stats-ctn {
            gap: 0.75rem !important;
            padding: 0;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat {
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%) !important;
            border: 1px solid #1e293b !important;
            border-radius: 12px !important;
            min-height: 5.15rem;
            overflow: hidden;
            padding: 0 !important;
            position: relative;
            text-decoration: none !important;
            outline: none !important;
            box-shadow: 0 2px 8px -2px rgba(2, 6, 23, 0.35) !important;
            transition: border-color 150ms ease, transform 150ms ease, box-shadow 150ms ease;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat::before {
            background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
            content: '';
            inset: 0 auto 0 0;
            position: absolute;
            width: 3.5px;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat.ppc-stat-blue::before {
            background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat.ppc-stat-sky::before {
            background: linear-gradient(180deg, #38bdf8 0%, #0284c7 100%);
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat.ppc-stat-emerald::before {
            background: linear-gradient(180deg, #10b981 0%, #059669 100%);
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat.ppc-stat-amber::before {
            background: linear-gradient(180deg, #f59e0b 0%, #d97706 100%);
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat.ppc-stat-rose::before {
            background: linear-gradient(180deg, #ef4444 0%, #dc2626 100%);
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat.ppc-stat-slate::before {
            background: linear-gradient(180deg, #94a3b8 0%, #475569 100%);
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat:hover {
            border-color: rgba(96, 165, 250, 0.55) !important;
            transform: translateY(-1px);
            box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.25) !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat-content {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.35rem;
            padding: 0.8rem 0.95rem 0.8rem 1.05rem !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat-label-ctn {
            display: flex !important;
            flex-direction: row-reverse !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 0.5rem !important;
            width: 100% !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat-label-ctn > svg,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
            background: rgba(37, 99, 235, 0.2);
            color: #60a5fa !important;
            border-radius: 8px;
            padding: 0.35rem;
            width: 1.85rem !important;
            height: 1.85rem !important;
            flex-shrink: 0;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-sky .fi-wi-stats-overview-stat-label-ctn > svg,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-sky .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
            background: rgba(2, 132, 199, 0.2);
            color: #38bdf8 !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-emerald .fi-wi-stats-overview-stat-label-ctn > svg,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-emerald .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
            background: rgba(5, 150, 105, 0.2);
            color: #34d399 !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-amber .fi-wi-stats-overview-stat-label-ctn > svg,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-amber .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
            background: rgba(217, 119, 6, 0.2);
            color: #fbbf24 !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-rose .fi-wi-stats-overview-stat-label-ctn > svg,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-rose .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
            background: rgba(220, 38, 38, 0.2);
            color: #f87171 !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-slate .fi-wi-stats-overview-stat-label-ctn > svg,
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-stat-slate .fi-wi-stats-overview-stat-label-ctn > .fi-icon {
            background: rgba(100, 116, 139, 0.22);
            color: #cbd5e1 !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat-label {
            color: #94a3b8 !important;
            font-size: 0.6875rem !important;
            font-weight: 700 !important;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            line-height: 1.25;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat-value {
            color: #ffffff !important;
            font-size: 1.6rem !important;
            font-weight: 800 !important;
            letter-spacing: -0.025em;
            line-height: 1.1;
            margin-top: 0.05rem;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat-description {
            color: var(--dashboard-muted) !important;
            font-size: 0.6875rem;
            margin-top: 0.1rem;
        }

        /* Compact Highlight Strip Cards (Birthdays & Holidays) */
        .ppc-birthday-highlights,
        .ppc-holiday-highlights {
            background: var(--dashboard-surface) !important;
            border: 1px solid var(--dashboard-border) !important;
            border-radius: 12px;
            color: var(--dashboard-text);
            padding: 0.75rem 1rem;
            width: 100%;
            box-shadow: 0 2px 8px -2px rgba(2, 6, 23, 0.35);
        }

        .ppc-birthday-highlights-header,
        .ppc-holiday-highlights-header {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem 0.85rem;
            justify-content: space-between;
        }

        .ppc-birthday-highlights-title-wrap,
        .ppc-holiday-highlights-title-wrap {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            min-width: 0;
        }

        .ppc-highlight-icon-badge {
            align-items: center;
            background: rgba(37, 99, 235, 0.2);
            border-radius: 8px;
            color: #60a5fa;
            display: inline-flex;
            flex: 0 0 1.75rem;
            height: 1.75rem;
            justify-content: center;
            width: 1.75rem;
        }

        .ppc-highlight-icon-badge--amber {
            background: rgba(217, 119, 6, 0.2);
            color: #fbbf24;
        }

        .ppc-highlight-icon-badge svg {
            height: 15px;
            width: 15px;
        }

        .ppc-birthday-highlights-header h3,
        .ppc-holiday-highlights-header h3 {
            color: #f8fafc;
            font-size: 0.84rem;
            font-weight: 750;
            margin: 0;
        }

        .ppc-birthday-highlights-tag,
        .ppc-holiday-highlights-header time {
            color: #94a3b8;
            font-size: 0.72rem;
            font-weight: 500;
        }

        .ppc-highlight-inline-empty {
            color: #94a3b8;
            font-size: 0.75rem;
            margin: 0;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .ppc-highlight-inline-dot {
            color: #475569;
        }

        .ppc-birthday-highlights-link {
            align-items: center;
            background: rgba(37, 99, 235, 0.16);
            border: 1px solid rgba(96, 165, 250, 0.32);
            border-radius: 8px;
            color: #dbeafe;
            display: inline-flex;
            font-size: 0.72rem;
            font-weight: 650;
            gap: 0.35rem;
            padding: 0.25rem 0.65rem;
            text-decoration: none;
            transition: background-color 150ms ease, border-color 150ms ease, color 150ms ease;
        }

        .ppc-birthday-highlights-link svg {
            color: #60a5fa;
            height: 13px;
            width: 13px;
        }

        .ppc-birthday-highlights-link:hover {
            background: rgba(37, 99, 235, 0.3);
            border-color: rgba(147, 197, 253, 0.6);
            color: #ffffff;
        }

        .ppc-birthday-cards-grid {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            margin-top: 0.6rem;
        }

        .ppc-birthday-card {
            background: var(--dashboard-surface-elevated);
            border: 1px solid #1e3a5f;
            border-left: 3.5px solid #3b82f6;
            border-radius: 10px;
            padding: 0.55rem 0.8rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .ppc-birthday-person {
            align-items: center;
            display: flex;
            gap: 0.7rem;
            min-width: 0;
        }

        .ppc-birthday-avatar {
            align-items: center;
            background: rgba(37, 99, 235, 0.25);
            border: 1px solid rgba(96, 165, 250, 0.45);
            border-radius: 50%;
            color: #dbeafe;
            display: inline-flex;
            flex: 0 0 34px;
            font-size: 0.75rem;
            font-weight: 800;
            height: 34px;
            justify-content: center;
            width: 34px;
            overflow: hidden;
        }

        .ppc-birthday-avatar img {
            height: 100%;
            width: 100%;
            object-fit: cover;
        }

        .ppc-birthday-meta {
            min-width: 0;
            display: flex;
            flex-direction: column;
            line-height: 1.25;
        }

        .ppc-birthday-name-wrap {
            align-items: center;
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
        }

        .ppc-birthday-name-wrap strong {
            color: #ffffff;
            font-size: 0.8125rem;
            font-weight: 750;
        }

        .ppc-birthday-age-pill {
            background: rgba(37, 99, 235, 0.24);
            border: 1px solid rgba(96, 165, 250, 0.4);
            border-radius: 999px;
            color: #93c5fd;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.05rem 0.45rem;
        }

        .ppc-birthday-meta p {
            color: #94a3b8;
            font-size: 0.7rem;
            margin: 0.12rem 0 0;
        }

        .ppc-birthday-badge-today {
            background: rgba(5, 150, 105, 0.2);
            border: 1px solid rgba(52, 211, 153, 0.4);
            border-radius: 999px;
            color: #6ee7b7;
            flex: 0 0 auto;
            font-size: 0.675rem;
            font-weight: 700;
            padding: 0.18rem 0.6rem;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }

        .ppc-birthday-badge-today svg {
            color: #34d399;
            height: 12px;
            width: 12px;
        }

        .ppc-birthday-upcoming-strip {
            border-top: 1px solid #1e293b;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.4rem;
            margin-top: 0.55rem;
            padding-top: 0.55rem;
            font-size: 0.7rem;
            color: #94a3b8;
        }

        .ppc-birthday-upcoming-title {
            color: #94a3b8;
            font-weight: 700;
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-right: 0.15rem;
        }

        .ppc-birthday-upcoming-pill {
            background: #162238;
            border: 1px solid #233554;
            border-radius: 6px;
            padding: 0.15rem 0.5rem;
            font-size: 0.7rem;
            color: #cbd5e1;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .ppc-birthday-upcoming-pill strong {
            color: #f8fafc;
            font-weight: 650;
        }

        .ppc-birthday-upcoming-pill span {
            color: #60a5fa;
            font-weight: 600;
            font-size: 0.675rem;
        }

        .ppc-holiday-highlight-row {
            align-items: center;
            border-top: 1px solid #1e293b;
            display: flex;
            gap: 0.75rem;
            justify-content: space-between;
            margin-top: 0.55rem;
            padding-top: 0.55rem;
        }

        .ppc-holiday-highlight-row strong {
            color: #f8fafc;
            display: block;
            font-size: 0.8125rem;
            font-weight: 700;
        }

        .ppc-holiday-highlight-row p {
            color: #94a3b8;
            font-size: 0.72rem;
            margin: 0.12rem 0 0;
        }

        .ppc-holiday-today {
            background: rgba(37, 99, 235, 0.24);
            border: 1px solid rgba(96, 165, 250, 0.4);
            border-radius: 999px;
            color: #93c5fd;
            flex: 0 0 auto;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.14rem 0.55rem;
        }

        /* Chart Widgets (Slate-Navy Surface + System Blue Header Strip) */
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart {
            min-width: 0;
            width: 100%;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section {
            border: 1px solid #1e293b !important;
            border-radius: 12px !important;
            box-shadow: 0 2px 10px -3px rgba(2, 6, 23, 0.4) !important;
            overflow: hidden;
            background: #0f172a !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header,
        .dark .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header {
            background: #132038 !important;
            border-bottom: 1px solid #1e293b !important;
            min-height: 2.75rem;
            padding: 0.65rem 1rem !important;
            align-items: center;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header-heading {
            color: #f8fafc !important;
            font-size: 0.85rem !important;
            font-weight: 750 !important;
            letter-spacing: -0.01em;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header-heading svg {
            color: #60a5fa !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header-description {
            font-size: 0.7rem;
            color: #94a3b8 !important;
            margin-top: 0.05rem;
        }

        /* Chart Header Filter Controls */
        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header-actions {
            align-items: center;
            gap: 0.35rem;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header-actions .fi-input-wrp {
            background: #0f172a !important;
            border: 1px solid #334155 !important;
            box-shadow: none !important;
            color: #f8fafc !important;
            min-height: 1.9rem !important;
            height: 1.9rem !important;
            border-radius: 7px !important;
            font-size: 0.725rem !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header-actions :is(.fi-input-wrp input, .fi-input-wrp select, .fi-select-input) {
            color: #f8fafc !important;
            font-size: 0.725rem !important;
            font-weight: 600 !important;
            padding-block: 0.1rem !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header-actions select option {
            background: #0f172a;
            color: #f8fafc;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header-actions :is(.fi-btn, .fi-icon-btn) {
            background: #0f172a !important;
            border: 1px solid #334155 !important;
            border-radius: 7px !important;
            color: #cbd5e1 !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-header-actions :is(.fi-btn, .fi-icon-btn):hover {
            background: rgba(37, 99, 235, 0.24) !important;
            border-color: rgba(96, 165, 250, 0.5) !important;
            color: #ffffff !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart .fi-section-content {
            background: #0f172a !important;
            padding: 0.85rem 1rem !important;
        }

        .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-chart-canvas-ctn {
            margin-inline: auto;
            max-width: 100%;
        }

        .ppc-hr-dashboard-marker {
            display: none;
        }

        /* Tablet & Stacked Breakpoint (<= 1279px) */
        @media (max-width: 1279px) {
            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-master-grid > .fi-grid > div:last-child,
            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-right-col,
            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .ppc-dashboard-shoutout {
                position: static !important;
                top: auto !important;
                align-self: auto !important;
            }

            .ppc-dashboard-group-header {
                min-height: 3rem;
                padding: 0.7rem 1rem;
            }

            .ppc-dashboard-group-header h2 {
                font-size: 1.025rem;
            }
        }

        /* Mobile Phone Breakpoint (< 768px) */
        @media (max-width: 767px) {
            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) {
                padding-block: 0.15rem 1rem;
            }

            .ppc-dashboard-group-header {
                border-radius: 10px;
                padding: 0.65rem 0.85rem;
            }

            .ppc-dashboard-group-header h2 {
                font-size: 0.95rem;
            }

            .ppc-dashboard-header-actions {
                width: 100%;
            }

            .ppc-dashboard-header-action {
                flex: 1 1 auto;
                justify-content: center;
                height: 1.95rem;
                padding: 0 0.65rem;
                font-size: 0.72rem;
            }

            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat {
                min-height: 4.5rem;
            }

            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat-content {
                padding: 0.65rem 0.75rem 0.65rem 0.85rem !important;
            }

            .fi-panel-hr .fi-page:has(.ppc-hr-dashboard-marker) .fi-wi-stats-overview-stat-value {
                font-size: 1.35rem !important;
            }

            .ppc-birthday-highlights-header,
            .ppc-holiday-highlights-header {
                align-items: flex-start;
            }
        }
    </style>

    <span class="ppc-hr-dashboard-marker" aria-hidden="true"></span>

    {{-- Clean URL script: silently removes unwanted query parameters from the address bar --}}
    <script>
        (function () {
            function cleanDashboardUrl() {
                if (window.location.search && (window.location.search.includes('attendanceFilters') || window.location.search.includes('overtimeFilters'))) {
                    const url = new URL(window.location.href);
                    url.searchParams.delete('attendanceFilters');
                    url.searchParams.delete('overtimeFilters');
                    const clean = url.pathname + (url.search ? url.search : '') + url.hash;
                    window.history.replaceState({}, document.title, clean);
                }
            }
            cleanDashboardUrl();
            document.addEventListener('livewire:navigated', cleanDashboardUrl);
            document.addEventListener('DOMContentLoaded', cleanDashboardUrl);
        })();
    </script>
</x-filament-panels::page>

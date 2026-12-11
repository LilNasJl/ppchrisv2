<x-filament-panels::page>
    @include('filament.pages.partials.compact-management-table-styles')
    @include('filament.pages.partials.payroll-slate-theme-styles')

    <style>
        .fi-page-header-main-ctn > header.fi-header,
        .fi-breadcrumbs {
            display: none !important;
        }

        .workflows-workspace {
            display: grid;
            gap: 0.85rem;
            width: 100%;
        }

        .workflows-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem 1.25rem;
            padding: 0.95rem 1.25rem;
            border: 1px solid rgba(59, 130, 246, 0.45);
            border-radius: 12px;
            background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%);
            color: #ffffff;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
        }

        .workflows-header-copy {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 0.18rem;
        }

        .workflows-eyebrow {
            margin: 0;
            color: #93c5fd;
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .workflows-title {
            margin: 0;
            color: #ffffff;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.015em;
            line-height: 1.2;
        }

        .workflows-subtitle {
            margin: 0;
            color: #cbd5e1;
            font-size: 0.78rem;
            line-height: 1.35;
        }

        .workflows-header-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .workflows-table-wrap {
            min-width: 0;
            width: 100%;
        }

        .workflows-table-wrap .fi-ta,
        .workflows-table-wrap .fi-ta-ctn {
            min-width: 0;
            width: 100%;
            border-radius: 0.75rem !important;
            overflow: hidden !important;
        }

        .workflows-table-wrap .fi-ta-header-toolbar {
            padding: 0.75rem 1rem !important;
        }

        .workflows-table-wrap .fi-ta-header-cell {
            padding: 0.6rem 0.85rem !important;
            font-size: 0.7rem !important;
            letter-spacing: 0.04em !important;
            text-transform: uppercase !important;
        }

        .workflows-table-wrap .fi-ta-cell {
            padding-block: 0.3rem !important;
        }

        .workflows-table-wrap .fi-ta-text {
            min-height: 2.1rem !important;
            padding: 0.35rem 0.75rem !important;
        }

        .workflows-table-wrap .fi-ta-actions {
            display: flex !important;
            align-items: center !important;
            justify-content: flex-end !important;
            gap: 0.45rem !important;
            padding: 0.35rem 0.85rem !important;
            white-space: nowrap !important;
        }

        .workflows-table-wrap .fi-ta-actions .fi-btn,
        .workflows-table-wrap .fi-ta-actions .fi-icon-btn {
            min-height: 1.85rem !important;
            padding: 0.25rem 0.65rem !important;
            font-size: 0.75rem !important;
            font-weight: 600 !important;
            border-radius: 0.4rem !important;
            box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05) !important;
        }

        .workflows-table-wrap .fi-ta-actions .fi-icon-btn {
            width: 2rem !important;
            height: 2rem !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 0.25rem !important;
        }

        @media (max-width: 640px) {
            .workflows-header {
                padding: 1rem;
            }
            .workflows-title {
                font-size: 1.35rem;
            }
        }
    </style>

    <div class="workflows-workspace">
        <header class="workflows-header" aria-labelledby="workflows-title">
            <div class="workflows-header-copy">
                <p class="workflows-eyebrow">SETTINGS</p>
                <h1 class="workflows-title" id="workflows-title">Approval Workflows</h1>
                <p class="workflows-subtitle">Multilevel routing rules &amp; approver assignments</p>
            </div>

            <div class="workflows-header-actions">
                <x-filament::actions :actions="$this->getCachedHeaderActions()" />
            </div>
        </header>

        <div class="workflows-table-wrap">
            {{ $this->content }}
        </div>
    </div>
</x-filament-panels::page>

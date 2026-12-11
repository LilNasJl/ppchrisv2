<x-filament-panels::page>
    @include('filament.pages.partials.compact-management-table-styles')
    @include('filament.pages.partials.payroll-slate-theme-styles')

    <style>
        .fi-page-header-main-ctn > header.fi-header,
        .fi-breadcrumbs {
            display: none !important;
        }

        .sys-accounts-workspace {
            display: grid;
            gap: 0.85rem;
            width: 100%;
        }

        .sys-accounts-header {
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

        .sys-accounts-header-copy {
            display: flex;
            min-width: 0;
            flex-direction: column;
            gap: 0.18rem;
        }

        .sys-accounts-eyebrow {
            margin: 0;
            color: #93c5fd;
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .sys-accounts-title {
            margin: 0;
            color: #ffffff;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.015em;
            line-height: 1.2;
        }

        .sys-accounts-subtitle {
            margin: 0;
            color: #cbd5e1;
            font-size: 0.78rem;
            line-height: 1.35;
        }

        .sys-accounts-header-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .sys-accounts-table-wrap {
            min-width: 0;
            width: 100%;
        }

        .sys-accounts-table-wrap .fi-ta,
        .sys-accounts-table-wrap .fi-ta-ctn {
            min-width: 0;
            width: 100%;
        }

        @media (max-width: 640px) {
            .sys-accounts-header {
                padding: 1rem;
            }
            .sys-accounts-title {
                font-size: 1.35rem;
            }
        }
    </style>

    <div class="sys-accounts-workspace">
        <header class="sys-accounts-header" aria-labelledby="sys-accounts-title">
            <div class="sys-accounts-header-copy">
                <p class="sys-accounts-eyebrow">SETTINGS</p>
                <h1 class="sys-accounts-title" id="sys-accounts-title">System Accounts</h1>
                <p class="sys-accounts-subtitle">Administrative accounts, roles &amp; permissions</p>
            </div>

            <div class="sys-accounts-header-actions">
                <x-filament::actions :actions="$this->getCachedHeaderActions()" />
            </div>
        </header>

        <div class="sys-accounts-table-wrap">
            {{ $this->content }}
        </div>
    </div>
</x-filament-panels::page>

<x-filament-panels::page>
    @include('filament.pages.partials.system-gradient-page-header-styles')
    <style>
        .fi-page-header-main-ctn > header.fi-header {
            padding: 0.95rem 1.25rem !important;
            border: 1px solid rgba(59, 130, 246, 0.45) !important;
            border-radius: 12px !important;
            background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%) !important;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
        }

        .fi-page-header-main-ctn > header.fi-header .fi-header-heading::before {
            content: "WORKFORCE RECORDS";
            color: #93c5fd !important;
            font-size: 0.65rem;
            letter-spacing: 0.07em;
        }

        .fi-page-header-main-ctn > header.fi-header .fi-header-heading {
            font-size: 1.25rem !important;
        }

        .payroll-roster-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 0.9rem;
            width: 100%;
        }

        .payroll-roster-card {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 1.15rem 1.25rem 1.15rem 1.35rem;
            border-radius: 12px;
            border: 1px solid #1e293b;
            background: linear-gradient(180deg, #132038 0%, #0f172a 100%);
            box-shadow: 0 4px 14px -4px rgba(2, 6, 23, 0.4);
            text-decoration: none;
            overflow: hidden;
            transition: border-color 150ms ease, transform 150ms ease, box-shadow 150ms ease;
        }

        .payroll-roster-card::before {
            content: '';
            position: absolute;
            inset: 0 auto 0 0;
            width: 4px;
            background: linear-gradient(180deg, #3b82f6 0%, #2563eb 100%);
        }

        .payroll-roster-card--amber::before {
            background: linear-gradient(180deg, #f59e0b 0%, #d97706 100%);
        }

        .payroll-roster-card:hover {
            border-color: rgba(96, 165, 250, 0.55);
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -6px rgba(37, 99, 235, 0.25);
        }

        .payroll-roster-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }

        .payroll-roster-card-eyebrow {
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #93c5fd;
        }

        .payroll-roster-card-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 2.15rem;
            height: 2.15rem;
            border-radius: 9px;
            background: rgba(37, 99, 235, 0.2);
            color: #60a5fa;
            flex-shrink: 0;
        }

        .payroll-roster-card--amber .payroll-roster-card-icon {
            background: rgba(217, 119, 6, 0.2);
            color: #fbbf24;
        }

        .payroll-roster-card-icon svg {
            width: 1.15rem;
            height: 1.15rem;
        }

        .payroll-roster-card-title {
            color: #ffffff;
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: -0.01em;
        }

        .payroll-roster-card-desc {
            color: #94a3b8;
            font-size: 0.8rem;
            line-height: 1.45;
        }

        .payroll-roster-card-cta {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            color: #60a5fa;
            font-size: 0.76rem;
            font-weight: 700;
        }

        .payroll-roster-card-cta svg {
            width: 0.9rem;
            height: 0.9rem;
        }
    </style>

    <div class="payroll-roster-grid">
        <a href="{{ $this->branchExemptionUrl() }}" class="payroll-roster-card">
            <div>
                <div class="payroll-roster-card-head">
                    <span class="payroll-roster-card-eyebrow">Branch Scope</span>
                    <span class="payroll-roster-card-icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-s-building-office-2" />
                    </span>
                </div>
                <div class="payroll-roster-card-title">Branch Exemption</div>
                <p class="payroll-roster-card-desc">
                    Exclude entire branches from this payroll period.
                </p>
            </div>
            <span class="payroll-roster-card-cta">
                <span>Manage Branch Exemptions</span>
                <x-filament::icon icon="heroicon-m-arrow-right" />
            </span>
        </a>

        <a href="{{ $this->employeeExemptionUrl() }}" class="payroll-roster-card payroll-roster-card--amber">
            <div>
                <div class="payroll-roster-card-head">
                    <span class="payroll-roster-card-eyebrow">Individual Scope</span>
                    <span class="payroll-roster-card-icon" aria-hidden="true">
                        <x-filament::icon icon="heroicon-s-user-minus" />
                    </span>
                </div>
                <div class="payroll-roster-card-title">Employee Exemption</div>
                <p class="payroll-roster-card-desc">
                    Exclude specific employees while keeping their branch active.
                </p>
            </div>
            <span class="payroll-roster-card-cta">
                <span>Manage Employee Exemptions</span>
                <x-filament::icon icon="heroicon-m-arrow-right" />
            </span>
        </a>
    </div>
</x-filament-panels::page>

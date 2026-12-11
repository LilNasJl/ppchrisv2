<x-filament-panels::page>
    @include('filament.pages.partials.compact-management-table-styles')
    @include('filament.pages.partials.payroll-slate-theme-styles')

    <style>
        .fi-page-header-main-ctn > header.fi-header {
            display: none !important;
        }

        .loan-management-page {
            display: grid;
            gap: 0.85rem;
            min-width: 0;
        }

        .loan-management-header {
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

        .loan-management-header-copy {
            display: flex;
            min-width: 12rem;
            flex-direction: column;
            gap: 0.18rem;
        }

        .loan-management-eyebrow {
            margin: 0;
            color: #93c5fd;
            font-size: 0.66rem;
            font-weight: 800;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            line-height: 1.2;
        }

        .loan-management-title {
            margin: 0;
            color: #ffffff;
            font-size: 1.35rem;
            font-weight: 800;
            letter-spacing: -0.015em;
            line-height: 1.2;
        }

        .loan-management-subtitle {
            margin: 0;
            color: #cbd5e1;
            font-size: 0.78rem;
            line-height: 1.35;
        }

        .loan-management-header-actions {
            flex: 1 1 28rem;
            min-width: 0;
        }

        .loan-management-header-actions > div {
            justify-content: flex-end;
            gap: 0.45rem !important;
        }

        .loan-management-header-actions .fi-btn {
            min-height: 2.15rem;
            padding-inline: 0.75rem;
            border-radius: 8px;
            font-size: 0.76rem;
            font-weight: 700;
        }

        .loan-management-table-wrap {
            width: 100%;
            min-width: 0;
            overflow-x: auto;
            overscroll-behavior-inline: contain;
            border-radius: 12px;
        }

        .loan-management-table-wrap .fi-ta,
        .loan-management-table-wrap .fi-ta-ctn {
            width: 100%;
            min-width: 0;
        }

        .loan-management-table-wrap .fi-ta table {
            min-width: 1050px;
        }

        .loan-management-table-wrap .fi-ta-header-cell {
            padding-inline: 0.55rem !important;
        }

        .loan-management-table-wrap .fi-ta-cell {
            padding-block: 0.22rem !important;
        }

        .loan-management-table-wrap .fi-ta-text {
            min-height: 2.1rem !important;
            padding: 0.42rem 0.55rem !important;
        }

        .loan-management-table-wrap .fi-ta-cell .fi-ta-text-item {
            white-space: nowrap !important;
        }

        /* Create Loan Form Slate-Navy Theme */
        .loan-management-form-wrap .fi-section {
            background: #0f172a !important;
            border: 1px solid #1e293b !important;
            border-top: 3px solid #2563eb !important;
            border-radius: 12px !important;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
            overflow: hidden;
        }

        .loan-management-form-wrap .fi-section-header {
            background: #132038 !important;
            border-bottom: 1px solid #1e293b !important;
            padding: 0.75rem 1rem !important;
        }

        .loan-management-form-wrap .fi-section-header-heading {
            color: #f8fafc !important;
            font-size: 0.88rem !important;
            font-weight: 750 !important;
        }

        .loan-management-form-wrap .fi-section-header-description {
            color: #94a3b8 !important;
            font-size: 0.74rem !important;
        }

        .loan-management-form-wrap .fi-fo-field-wrp-label span {
            color: #cbd5e1 !important;
            font-size: 0.76rem !important;
            font-weight: 650 !important;
        }

        .loan-management-form-wrap .fi-input-wrp {
            background: #132038 !important;
            border: 1px solid #233554 !important;
            border-radius: 8px !important;
        }

        .loan-management-form-wrap .fi-input-wrp:focus-within {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2) !important;
        }

        .loan-management-form-wrap input,
        .loan-management-form-wrap textarea,
        .loan-management-form-wrap select {
            color: #f8fafc !important;
        }

        .loan-form-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 14px;
        }

        @media (max-width: 700px) {
            .loan-management-header {
                align-items: stretch;
                padding: 0.9rem 1rem;
            }

            .loan-management-title {
                font-size: 1.2rem;
            }

            .loan-management-header-actions {
                flex-basis: 100%;
            }

            .loan-management-header-actions > div {
                justify-content: flex-start;
            }
        }
    </style>

    <div class="loan-management-page">
        <header class="loan-management-header" aria-labelledby="loan-management-title">
            <div class="loan-management-header-copy">
                <p class="loan-management-eyebrow">COMPENSATION &amp; BENEFITS</p>
                <h1 class="loan-management-title" id="loan-management-title">Loan Management</h1>
                <p class="loan-management-subtitle">Loans, requests &amp; amortization</p>
            </div>
            <div class="loan-management-header-actions">
                <x-filament::actions :actions="$this->getCachedHeaderActions()" />
            </div>
        </header>

        @if ($activeLoanTab === 'list')
            <div class="loan-management-table-wrap">
                {{ $this->table }}
            </div>
        @elseif ($activeLoanTab === 'requests')
            <div class="loan-management-table-wrap">
                <livewire:loan-request-management-table />
            </div>
        @else
            <form wire:submit.prevent="createLoan" class="loan-management-form-wrap">
                {{ $this->form }}

                <div class="loan-form-actions">
                    <x-filament::button type="submit" icon="heroicon-m-banknotes">
                        Create Loan
                    </x-filament::button>
                </div>
            </form>
        @endif
    </div>
</x-filament-panels::page>

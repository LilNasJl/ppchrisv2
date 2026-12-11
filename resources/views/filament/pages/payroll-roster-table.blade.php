<x-filament-panels::page>
    @include('filament.pages.partials.system-gradient-page-header-styles')
    @include('filament.pages.partials.payroll-slate-theme-styles')
    <style>
        .fi-page-header-main-ctn > header.fi-header {
            padding: 0.95rem 1.25rem !important;
            border: 1px solid rgba(59, 130, 246, 0.45) !important;
            border-radius: 12px !important;
            background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%) !important;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
        }

        .fi-page-header-main-ctn > header.fi-header .fi-header-heading::before {
            content: "PAYROLL ROSTER";
            color: #93c5fd !important;
            font-size: 0.65rem;
            letter-spacing: 0.07em;
        }

        .fi-page-header-main-ctn > header.fi-header .fi-header-heading {
            font-size: 1.25rem !important;
        }
    </style>
    {{-- Payroll roster exemption table is rendered as a page widget. --}}
</x-filament-panels::page>

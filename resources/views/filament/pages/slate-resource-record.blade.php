<x-filament-panels::page>
    @include('filament.pages.partials.system-gradient-page-header-styles')
    @include('filament.pages.partials.payroll-slate-theme-styles')

    <style>
        .fi-page-header-main-ctn > header.fi-header .fi-header-heading::before {
            content: "MANAGEMENT";
        }

        .fi-page .fi-section {
            background: #0f172a !important;
            border: 1px solid #1e293b !important;
            border-top: 3px solid #2563eb !important;
            border-radius: 12px !important;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
            overflow: hidden;
        }

        .fi-page .fi-section-header {
            background: #132038 !important;
            border-bottom: 1px solid #1e293b !important;
            padding: 0.75rem 1rem !important;
        }

        .fi-page .fi-section-header-heading {
            color: #f8fafc !important;
            font-size: 0.9rem !important;
            font-weight: 750 !important;
        }

        .fi-page .fi-section-header-description {
            color: #94a3b8 !important;
            font-size: 0.74rem !important;
        }

        .fi-page .fi-fo-field-wrp-label span,
        .fi-page .fi-in-entry-wrp-label span {
            color: #cbd5e1 !important;
            font-size: 0.76rem !important;
            font-weight: 650 !important;
        }

        .fi-page .fi-input-wrp {
            background: #132038 !important;
            border: 1px solid #233554 !important;
            border-radius: 8px !important;
        }

        .fi-page .fi-input-wrp:focus-within {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2) !important;
        }

        .fi-page input,
        .fi-page textarea,
        .fi-page select {
            color: #f8fafc !important;
        }

        .fi-page input::placeholder,
        .fi-page textarea::placeholder {
            color: #64748b !important;
        }

        .fi-page .fi-sc-actions {
            padding-top: 0.35rem;
        }
    </style>

    {{ $this->content }}
</x-filament-panels::page>

<x-filament-panels::page>
    @include('filament.pages.partials.system-gradient-page-header-styles')
    @include('filament.pages.partials.payroll-slate-theme-styles')
    <style>
        .fi-page-header-main-ctn > header.fi-header .fi-header-heading::before {
            content: "SETTINGS • UPDATES & NOTES";
        }
        .fi-page .fi-section {
            background: #0f172a !important;
            border: 1px solid #1e293b !important;
            border-top: 3px solid #2563eb !important;
            border-radius: 12px !important;
        }
        .fi-page .fi-section-header {
            background: #132038 !important;
            border-bottom: 1px solid #1e293b !important;
        }
        .fi-page .fi-input-wrp {
            background: #132038 !important;
            border-color: #233554 !important;
        }
    </style>
    {{ $this->content }}
</x-filament-panels::page>

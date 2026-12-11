<x-filament-panels::page>
    @include('filament.pages.partials.memo-page-styles')

    <div class="memo-workspace memo-form-page leave-create-page">
        @include('filament.pages.partials.memo-page-header', [
            'eyebrow' => 'EMPLOYEE REQUESTS',
            'title' => 'New Leave Request',
            'subtitle' => 'Submit a leave request for HR review and approval.',
            'returnUrl' => route('filament.hr.resources.leaves.index'),
        ])

        <div class="memo-content leave-create-content">
            {{ $this->content }}
        </div>
    </div>

    <style>
        .leave-create-page .leave-create-content form,
        .leave-create-page .leave-create-content .fi-sc-section {
            width: 100%;
            max-width: none;
        }

        .leave-create-content .fi-sc-section,
        .leave-create-content .fi-section {
            padding: 0.85rem 1rem;
            background: #0f172a !important;
            border: 1px solid #1e293b !important;
            border-top: 3px solid #2563eb !important;
            border-radius: 12px !important;
            box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
        }

        .leave-create-content .fi-section-header {
            background: #132038 !important;
            border-bottom: 1px solid #1e293b !important;
        }

        .leave-create-content .fi-section-header-heading {
            color: #f8fafc !important;
        }

        .leave-create-content .fi-fo-field-wrp-label span {
            color: #cbd5e1 !important;
            font-size: 0.76rem !important;
            font-weight: 650 !important;
        }

        .leave-create-content .fi-input-wrp {
            background: #132038 !important;
            border: 1px solid #233554 !important;
            border-radius: 8px !important;
        }

        .leave-create-content input,
        .leave-create-content textarea,
        .leave-create-content select {
            color: #f8fafc !important;
        }

        .leave-create-content .fi-sc {
            gap: 0.75rem;
        }

        .leave-create-content .fi-fo-field-wrp {
            min-width: 0;
        }

        .leave-create-content .fi-btn {
            min-height: 2.25rem;
        }

        @media (max-width: 640px) {
            .leave-create-content .fi-sc-section {
                padding: 0.65rem;
            }
        }
    </style>
</x-filament-panels::page>

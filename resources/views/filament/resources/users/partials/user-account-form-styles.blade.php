<style data-user-account-form-theme>
    /* Keep native HR dark shell canvas — zero white or pitch-black containers */
    .fi-panel-hr .fi-page:has(.user-account-form-shell),
    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn,
    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-main,
    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-content {
        max-width: none !important;
        width: 100% !important;
        margin-inline: 0 !important;
    }

    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn {
        gap: 0.95rem !important;
        padding-block: 0.75rem 1.5rem !important;
    }

    .user-account-form-shell {
        width: 100%;
        min-width: 0;
    }

    /* --- Header Banner (Matching HR Dashboard, Master Data & DTR Manage) --- */
    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header {
        align-items: center;
        gap: 0.85rem 1.25rem;
        width: 100%;
        padding: 0.9rem 1.25rem !important;
        border: 1px solid rgba(59, 130, 246, 0.45) !important;
        border-radius: 12px !important;
        background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%) !important;
        box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
        color: #ffffff;
    }

    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-heading {
        color: #ffffff !important;
        font-size: 1.25rem !important;
        font-weight: 800 !important;
        line-height: 1.2 !important;
        letter-spacing: -0.015em !important;
    }

    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-heading::before {
        display: block;
        margin-bottom: 0.18rem;
        color: #93c5fd !important;
        content: "{{ $eyebrow ?? 'WORKFORCE ONBOARDING' }}";
        font-size: 0.65rem !important;
        font-weight: 800 !important;
        letter-spacing: 0.07em !important;
        line-height: 1.1 !important;
        text-transform: uppercase;
    }

    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-subheading {
        max-width: 48rem;
        margin-top: 0.22rem !important;
        color: #dbeafe !important;
        font-size: 0.78rem !important;
        line-height: 1.35 !important;
    }

    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn {
        margin-left: auto;
    }

    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn .fi-btn {
        min-height: 2.1rem !important;
        height: 2.1rem !important;
        padding: 0 0.85rem !important;
        font-size: 0.76rem !important;
        font-weight: 700 !important;
        border-radius: 8px !important;
        border: 1px solid rgba(147, 197, 253, 0.35) !important;
        background: rgba(15, 23, 42, 0.58) !important;
        color: #f8fafc !important;
        box-shadow: none !important;
        transition: background-color 150ms ease, border-color 150ms ease, transform 150ms ease !important;
    }

    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn .fi-btn svg {
        color: #93c5fd !important;
    }

    .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn .fi-btn:hover {
        border-color: rgba(191, 219, 254, 0.65) !important;
        background: rgba(15, 23, 42, 0.85) !important;
        color: #ffffff !important;
        transform: translateY(-1px) !important;
    }

    /* --- Form Spacing & Equal-Height Side-by-Side Sections --- */
    .user-account-form-shell .fi-sc,
    .user-account-form-shell .fi-sc-form,
    .user-account-form-shell .fi-form {
        gap: 0.95rem !important;
    }

    .user-account-form-shell .fi-grid {
        align-items: stretch;
    }

    .user-account-form-shell .fi-grid > .fi-grid-col > .fi-sc-section,
    .user-account-form-shell .fi-grid > .fi-grid-col > .fi-sc-section > .fi-section {
        height: 100%;
    }

    /* --- Slate-Navy Section Cards (Zero White, Zero Muddy Zinc) --- */
    .user-account-form-shell .fi-section,
    .dark .user-account-form-shell .fi-section {
        border-radius: 12px !important;
        border: 1px solid #1e293b !important;
        border-top: 3px solid #2563eb !important;
        background: #0f172a !important;
        box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45) !important;
        overflow: hidden;
    }

    .user-account-form-shell .fi-section-header,
    .user-account-form-shell .fi-sc-section-header,
    .dark .user-account-form-shell .fi-section-header,
    .dark .user-account-form-shell .fi-sc-section-header {
        background: #132038 !important;
        border-bottom: 1px solid #1e293b !important;
        padding: 0.72rem 1.15rem !important;
        align-items: center;
    }

    .user-account-form-shell .fi-section-header-icon {
        background: rgba(37, 99, 235, 0.2) !important;
        color: #60a5fa !important;
        border-radius: 8px;
        padding: 0.34rem;
        width: 1.85rem !important;
        height: 1.85rem !important;
        flex-shrink: 0;
    }

    .user-account-form-shell .fi-section-header-heading {
        color: #f8fafc !important;
        font-size: 0.9rem !important;
        font-weight: 750 !important;
        letter-spacing: -0.01em;
    }

    .user-account-form-shell .fi-section-header-description,
    .dark .user-account-form-shell .fi-section-header-description {
        font-size: 0.74rem !important;
        line-height: 1.35 !important;
        color: #94a3b8 !important;
        margin-top: 0.05rem !important;
    }

    .user-account-form-shell .fi-section-content {
        background: #0f172a !important;
        padding: 1.05rem 1.15rem !important;
    }

    /* --- Field Labels, Helper Text, Inputs & Selects --- */
    .user-account-form-shell .fi-fo-field-wrp-label span {
        color: #94a3b8 !important;
        font-size: 0.775rem !important;
        font-weight: 650 !important;
    }

    .user-account-form-shell .fi-fo-field-wrp-helper-text {
        color: #64748b !important;
        font-size: 0.71rem !important;
    }

    .user-account-form-shell :is(.fi-input-wrp, .fi-select-input) {
        background: #132038 !important;
        border: 1px solid #233554 !important;
        border-radius: 8px !important;
        color: #f8fafc !important;
        color-scheme: dark;
        box-shadow: none !important;
        transition: border-color 150ms ease, box-shadow 150ms ease;
    }

    .user-account-form-shell .fi-input-wrp :is(.fi-input, input, select, textarea) {
        background: transparent !important;
        color: #f8fafc !important;
        font-size: 0.825rem !important;
    }

    .user-account-form-shell .fi-input-wrp:has(:is(input[readonly], input:disabled, select:disabled)) {
        background: #0d1729 !important;
        border-color: #1e293b !important;
    }

    .user-account-form-shell :is(input[readonly], input:disabled, select:disabled) {
        color: #cbd5e1 !important;
        opacity: 1 !important;
        -webkit-text-fill-color: #cbd5e1 !important;
    }

    .user-account-form-shell .fi-input-wrp-prefix,
    .user-account-form-shell .fi-input-wrp-prefix span,
    .user-account-form-shell .fi-input-wrp-prefix svg {
        color: #60a5fa !important;
        font-weight: 700 !important;
    }

    .user-account-form-shell .fi-input-wrp:focus-within {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.22) !important;
    }

    .user-account-form-shell :is(input, select, textarea)::placeholder {
        color: #64748b !important;
    }

    .user-account-form-shell select option {
        background: #0f172a;
        color: #f8fafc;
    }

    /* --- Form Footer Action Bar --- */
    .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac),
    .dark .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac) {
        margin-top: 0.25rem !important;
        padding: 0.85rem 1.15rem !important;
        background: #132038 !important;
        border: 1px solid #1e293b !important;
        border-radius: 12px !important;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        width: 100%;
    }

    .user-account-form-shell .fi-sc-actions > .fi-ac {
        justify-content: flex-end;
        gap: 0.6rem !important;
    }

    .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac) .fi-btn {
        min-height: 2.25rem !important;
        border-radius: 8px !important;
        font-size: 0.8rem !important;
        font-weight: 700 !important;
        padding-inline: 1rem !important;
    }

    .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac) .fi-btn.fi-color-gray {
        background: #0f172a !important;
        border: 1px solid #334155 !important;
        color: #cbd5e1 !important;
    }

    .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac) .fi-btn.fi-color-gray:hover {
        background: rgba(51, 65, 85, 0.45) !important;
        border-color: #475569 !important;
        color: #ffffff !important;
    }

    .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac) .fi-btn.fi-color-primary {
        background: #2563eb !important;
        border: 1px solid #3b82f6 !important;
        color: #ffffff !important;
        box-shadow: 0 2px 8px rgba(37, 99, 235, 0.3) !important;
    }

    .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac) .fi-btn.fi-color-primary:hover {
        background: #1d4ed8 !important;
        border-color: #60a5fa !important;
    }

    /* --- Mobile Breakpoint (<= 640px) --- */
    @media (max-width: 640px) {
        .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header {
            align-items: stretch;
            padding: 0.85rem 0.95rem !important;
            border-radius: 10px !important;
        }

        .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-heading {
            font-size: 1.08rem !important;
        }

        .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn {
            width: 100%;
            margin-left: 0;
        }

        .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn .fi-ac,
        .fi-panel-hr .fi-page:has(.user-account-form-shell) .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn .fi-btn {
            width: 100% !important;
            justify-content: center !important;
        }

        .user-account-form-shell .fi-section-header,
        .user-account-form-shell .fi-sc-section-header,
        .dark .user-account-form-shell .fi-section-header,
        .dark .user-account-form-shell .fi-sc-section-header {
            padding: 0.65rem 0.9rem !important;
        }

        .user-account-form-shell .fi-section-content {
            padding: 0.85rem 0.9rem !important;
        }

        .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac),
        .dark .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac) {
            padding: 0.75rem 0.9rem !important;
        }

        .user-account-form-shell .fi-sc-actions > .fi-ac {
            width: 100%;
            flex-direction: column-reverse;
            align-items: stretch;
            gap: 0.5rem !important;
        }

        .user-account-form-shell :is(.fi-sc-actions, .fi-form-actions, .fi-sc-form > .fi-ac) .fi-btn {
            width: 100% !important;
            justify-content: center !important;
        }
    }
</style>

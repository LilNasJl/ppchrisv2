<style>
    .fi-page-header-main-ctn > header.fi-header {
        align-items: center;
        gap: 0.85rem 1.25rem;
        width: 100%;
        padding: 0.95rem 1.25rem;
        border: 1px solid rgba(59, 130, 246, 0.45);
        border-radius: 12px;
        background: linear-gradient(110deg, #1257b8 0%, #173c70 64%, #0f172a 100%);
        box-shadow: 0 4px 16px -4px rgba(2, 6, 23, 0.45);
        color: #fff;
    }

    .fi-page-header-main-ctn > header.fi-header .fi-header-heading {
        color: #fff !important;
        font-size: 1.35rem;
        font-weight: 800;
        line-height: 1.2;
        letter-spacing: -0.015em;
    }

    .fi-page-header-main-ctn > header.fi-header .fi-header-heading::before {
        display: block;
        margin-bottom: 0.2rem;
        color: #93c5fd;
        content: "ANALYTICS & REPORTS";
        font-size: 0.66rem;
        font-weight: 800;
        letter-spacing: 0.07em;
        text-transform: uppercase;
        line-height: 1.2;
    }

    .fi-page-header-main-ctn > header.fi-header .fi-header-subheading {
        max-width: 52rem;
        margin-top: 0.2rem;
        color: #cbd5e1 !important;
        font-size: 0.78rem;
        line-height: 1.35;
    }

    .fi-page-header-main-ctn > header.fi-header .fi-breadcrumbs,
    .fi-page-header-main-ctn > header.fi-header .fi-breadcrumbs a,
    .fi-page-header-main-ctn > header.fi-header .fi-breadcrumbs svg {
        color: #bfdbfe;
    }

    .fi-page-header-main-ctn > header.fi-header.fi-header-has-breadcrumbs .fi-header-actions-ctn {
        margin-top: 0;
    }

    .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn {
        margin-left: auto;
    }

    .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn .fi-btn {
        min-height: 2.35rem;
        border-color: rgb(147 197 253 / 0.4);
        background: rgb(10 31 68 / 0.55);
        color: #fff;
    }

    .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn .fi-btn:hover {
        border-color: rgb(191 219 254 / 0.65);
        background: rgb(10 31 68 / 0.85);
        color: #fff;
    }

    @media (max-width: 640px) {
        .fi-page-header-main-ctn > header.fi-header {
            align-items: stretch;
            padding: 1rem;
        }

        .fi-page-header-main-ctn > header.fi-header .fi-header-actions-ctn {
            width: 100%;
            margin-left: 0;
            justify-content: flex-start;
        }
    }
</style>

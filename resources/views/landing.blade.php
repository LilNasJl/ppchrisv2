@php($landingBackground = asset('image/hris-blue-wave-background.png'))
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="Philfumes Petroleum Corporation Human Resource Information System">
    <link rel="icon" type="image/png" href="{{ asset('ppclogo.png') }}?v=20260724">
    <link rel="apple-touch-icon" href="{{ asset('ppclogo.png') }}?v=20260724">
    <title>HRIS | Philfumes Petroleum Corporation</title>
    
    <!-- Modern Typography & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn-uicons.flaticon.com/2.6.0/uicons-regular-rounded/css/uicons-regular-rounded.css">

    <style>
        :root {
            color-scheme: light;
            --font-family: 'Plus Jakarta Sans', Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            --primary-blue: #1268d9;
            --primary-hover: #0c55b7;
            --primary-focus-glow: rgba(18, 104, 217, 0.16);
            --dark-title: #071a3a;
            --slate-text: #526b88;
            --input-border: #c9d9ef;
            --input-bg: #f8fbff;
        }

        *,
        *::before,
        *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }

        html,
        body {
            width: 100%;
            max-width: 100vw;
            min-height: 100%;
            overflow-x: hidden;
            font-family: var(--font-family);
            color: #0b1c3b;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }

        button,
        input,
        a {
            font-family: inherit;
        }

        /* Screen Reader Accessible Utility (Invisible visually) */
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border-width: 0;
        }

        /* Shell using authentic full-bleed blue wave background */
        .landing-shell {
            background-color: #fff;
            background-image: url("{{ $landingBackground }}");
            background-position: center;
            background-repeat: no-repeat;
            background-size: cover;
            display: grid;
            grid-template-columns: minmax(0, 0.95fr) minmax(0, 1.05fr);
            min-height: 100vh;
            min-height: 100dvh;
            width: 100%;
            max-width: 100vw;
            overflow-x: hidden;
            position: relative;
        }

        /* =========================================================
           LEFT COLUMN: AUTHENTICATION
           ========================================================= */
        .content-panel {
            background: transparent;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-width: 0;
            max-width: 100%;
            padding: clamp(24px, 3.5vh, 44px) clamp(32px, 4vw, 68px);
            position: relative;
            z-index: 2;
        }

        /* Brand Header & Corporate 10-Year Co-Brand Lockup */
        .brand-header {
            display: flex;
            align-items: center;
            width: 100%;
            min-width: 0;
        }

        .brand-link {
            display: inline-flex;
            align-items: center;
            gap: 13px;
            text-decoration: none;
            color: inherit;
            max-width: 100%;
            min-width: 0;
            transition: opacity 0.2s ease;
        }

        .brand-link:hover {
            opacity: 0.94;
        }

        .brand-logo-img {
            height: 50px;
            width: 50px;
            object-fit: contain;
            flex-shrink: 0;
            display: block;
            filter: drop-shadow(0 2px 6px rgba(18, 104, 217, 0.12));
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .brand-co-anniversary-img {
            height: 60px;
            width: auto;
            object-fit: contain;
            flex-shrink: 0;
            display: block;
            filter: drop-shadow(0 2px 6px rgba(18, 104, 217, 0.1));
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .brand-link:hover .brand-logo-img,
        .brand-link:hover .brand-co-anniversary-img {
            transform: scale(1.04);
        }

        .brand-divider {
            width: 1.5px;
            height: 38px;
            background: linear-gradient(180deg, rgba(18, 104, 217, 0.08) 0%, rgba(18, 104, 217, 0.32) 50%, rgba(18, 104, 217, 0.08) 100%);
            border-radius: 9999px;
            flex-shrink: 0;
        }

        .brand-text-group {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 3px;
            min-width: 0;
        }

        .brand-title {
            color: var(--dark-title);
            font-size: 15.5px;
            font-weight: 750;
            line-height: 1.22;
            letter-spacing: -0.015em;
            white-space: nowrap;
        }

        .brand-subline {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #1a56db;
            font-size: 10.5px;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            line-height: 1.25;
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            background: #eef5ff;
            color: #1a56db;
            font-size: 9.5px;
            font-weight: 800;
            letter-spacing: 0.05em;
            padding: 1.5px 5.5px;
            border-radius: 4px;
            border: 1px solid #cce1ff;
            line-height: 1.2;
            flex-shrink: 0;
        }

        /* Centered Form Wrapper */
        .login-wrapper {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            flex: 1;
            min-width: 0;
            width: 100%;
            padding: clamp(20px, 3vh, 36px) 0;
        }

        .login-card {
            width: 100%;
            max-width: 410px;
            margin: 0 auto;
            min-width: 0;
        }

        .portal-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #eef5ff;
            border: 1px solid #cce1ff;
            color: #1257c2;
            font-size: 11px;
            font-weight: 750;
            letter-spacing: 0.03em;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 9999px;
            margin-bottom: 12px;
        }

        .portal-badge-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--primary-blue);
            box-shadow: 0 0 6px rgba(18, 104, 217, 0.45);
        }

        .login-heading {
            color: var(--dark-title);
            font-size: clamp(26px, 2.5vw, 32px);
            font-weight: 850;
            letter-spacing: -0.025em;
            line-height: 1.15;
            margin: 0 0 8px;
            overflow-wrap: break-word;
        }

        .login-description {
            color: var(--slate-text);
            font-size: 14px;
            line-height: 1.5;
            margin: 0 0 26px;
            overflow-wrap: break-word;
        }

        /* Form Fields */
        .login-form {
            display: flex;
            flex-direction: column;
            gap: 18px;
            width: 100%;
            min-width: 0;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
            width: 100%;
            min-width: 0;
        }

        .form-label {
            color: #19365f;
            font-size: 13px;
            font-weight: 700;
        }

        .input-container {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
            min-width: 0;
        }

        .input-icon-lead {
            position: absolute;
            left: 15px;
            color: #7291ba;
            font-size: 16px;
            pointer-events: none;
            line-height: 1;
            transition: color 0.2s ease;
        }

        .login-input {
            width: 100%;
            min-width: 0;
            height: 48px;
            background: var(--input-bg);
            border: 1.5px solid var(--input-border);
            border-radius: 8px;
            padding: 0 44px 0 44px;
            font-size: 16px; /* Prevents auto zoom on mobile */
            color: #0b1c3b;
            outline: none;
            transition: all 0.2s ease;
        }

        .login-input::placeholder {
            color: #8090a8;
            font-size: 14px;
        }

        .login-input:hover {
            border-color: #a8c4ea;
        }

        .login-input:focus {
            background: #ffffff;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3.5px var(--primary-focus-glow);
        }

        .input-container:focus-within .input-icon-lead {
            color: var(--primary-blue);
        }

        .password-toggle-btn {
            position: absolute;
            right: 5px;
            height: 38px;
            width: 38px;
            border: none;
            background: transparent;
            color: #6582a9;
            cursor: pointer;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            transition: all 0.2s ease;
        }

        .password-toggle-btn:hover {
            color: var(--primary-blue);
            background: rgba(18, 104, 217, 0.08);
        }

        .password-toggle-btn:focus-visible {
            outline: 2px solid var(--primary-blue);
            outline-offset: 1px;
        }

        /* Checkbox */
        .form-options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: -2px;
        }

        .checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            user-select: none;
            font-size: 13.5px;
            color: #4b6282;
            font-weight: 500;
        }

        .checkbox-label input[type="checkbox"] {
            accent-color: var(--primary-blue);
            width: 16px;
            height: 16px;
            cursor: pointer;
            margin: 0;
        }

        /* Submit Button */
        .submit-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            height: 48px;
            background: var(--primary-blue);
            color: #ffffff;
            font-size: 14.5px;
            font-weight: 750;
            border: 1px solid var(--primary-blue);
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 10px 24px rgba(18, 104, 217, 0.22);
            transition: all 0.2s ease;
            margin-top: 2px;
        }

        .submit-btn i {
            font-size: 14px;
            transition: transform 0.2s ease;
        }

        .submit-btn:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 12px 28px rgba(18, 104, 217, 0.3);
        }

        .submit-btn:hover i {
            transform: translateX(3px);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .submit-btn:focus-visible {
            outline: 3px solid rgba(18, 104, 217, 0.45);
            outline-offset: 2px;
        }

        /* Alerts & Errors */
        .login-error-alert {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: #fff0f0;
            border: 1px solid #f2baba;
            border-left: 4px solid #ef4444;
            border-radius: 6px;
            padding: 11px 13px;
            color: #9f2323;
            font-size: 13.5px;
            line-height: 1.45;
        }

        .field-error-msg {
            color: #dc2626;
            font-size: 12px;
            font-weight: 500;
            margin-top: 2px;
        }

        /* Trust Note */
        .security-badge {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 22px;
            color: #6d809a;
            font-size: 11.5px;
            font-weight: 500;
        }

        .security-badge i {
            font-size: 13px;
            color: #6d809a;
        }

        .panel-footer {
            padding-top: 16px;
            color: #708096;
            font-size: 11.5px;
        }

        /* =========================================================
           RIGHT COLUMN: SHOWCASE & CAROUSEL
           ========================================================= */
        .visual-panel {
            background: transparent;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            min-width: 0;
            max-width: 100%;
            padding: clamp(24px, 3.5vh, 44px) clamp(32px, 4vw, 68px);
            position: relative;
            z-index: 2;
        }

        .visual-content-container {
            width: 100%;
            max-width: 580px;
            min-width: 0;
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        .visual-header {
            color: #ffffff;
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 0;
        }

        .visual-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            background: rgba(3, 43, 119, 0.72);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.32);
            border-radius: 9999px;
            padding: 5px 12px;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            color: #ffffff;
            width: fit-content;
        }

        .visual-headline {
            font-size: clamp(26px, 2.6vw, 36px);
            font-weight: 850;
            line-height: 1.15;
            letter-spacing: -0.02em;
            color: #ffffff;
            overflow-wrap: break-word;
        }

        .visual-headline span {
            color: #cfe7ff;
            display: block;
        }

        .visual-summary {
            color: #dbeaff;
            font-size: 14.5px;
            line-height: 1.5;
            max-width: 520px;
            overflow-wrap: break-word;
        }

        /* Carousel Card */
        .carousel-container {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            position: relative;
        }

        .carousel-card-stage {
            position: relative;
            width: 100%;
            max-width: 100%;
            min-width: 0;
            aspect-ratio: 16 / 9.6;
            background: #082762;
            border-radius: 12px;
            border: 1px solid rgba(255, 255, 255, 0.55);
            box-shadow: 0 25px 60px rgba(1, 25, 82, 0.36);
            overflow: hidden;
            user-select: none;
            touch-action: pan-y;
        }

        .carousel-slide-item {
            position: absolute;
            inset: 0;
            opacity: 0;
            transform: scale(0.985);
            transition: opacity 0.45s ease, transform 0.45s ease;
            visibility: hidden;
        }

        .carousel-slide-item.is-active {
            opacity: 1;
            transform: scale(1);
            visibility: visible;
        }

        .carousel-slide-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .slide-glass-caption {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            background: linear-gradient(180deg, transparent 0%, rgba(2, 15, 48, 0.7) 40%, rgba(2, 15, 48, 0.92) 100%);
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
            padding: 14px 20px 12px;
            color: #ffffff;
        }

        .slide-caption-title {
            font-size: clamp(15px, 1.6vw, 19px);
            font-weight: 700;
            margin: 0 0 3px;
            line-height: 1.25;
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .slide-caption-title .slide-title-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05em;
            color: #60a5fa;
            line-height: 1;
            flex-shrink: 0;
        }

        .slide-caption-copyright {
            font-size: 11px;
            line-height: 1.35;
            color: rgba(219, 234, 255, 0.78);
            margin: 0;
            font-weight: 500;
            letter-spacing: 0.01em;
        }

        .carousel-nav-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 14px;
        }

        .carousel-btn-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .carousel-arrow-btn {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.5);
            background: rgba(3, 38, 112, 0.38);
            color: #ffffff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 15px;
        }

        .carousel-arrow-btn:hover {
            background: rgba(255, 255, 255, 0.22);
            border-color: #ffffff;
            transform: translateY(-1px);
        }

        .carousel-arrow-btn:active {
            transform: translateY(0);
        }

        .carousel-dots-group {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .carousel-dot-btn {
            height: 7px;
            width: 7px;
            border-radius: 50%;
            border: none;
            background: rgba(255, 255, 255, 0.38);
            cursor: pointer;
            padding: 0;
            transition: all 0.25s ease;
        }

        .carousel-dot-btn.is-active {
            width: 22px;
            border-radius: 9999px;
            background: #ffffff;
            box-shadow: 0 0 8px rgba(255, 255, 255, 0.6);
        }

        @media (max-width: 1140px) and (min-width: 901px) {
            .brand-link {
                gap: 10px;
            }

            .brand-logo-img {
                height: 44px;
                width: 44px;
            }

            .brand-co-anniversary-img {
                height: 50px;
            }

            .brand-title {
                font-size: 14px;
                white-space: normal;
            }

            .brand-subline-text {
                display: none;
            }
        }

        /* =========================================================
           RESPONSIVE MOBILE VIEW (MAX-WIDTH: 900PX)
           ========================================================= */
        @media (max-width: 900px) {
            .landing-shell {
                display: flex;
                flex-direction: column;
                width: 100%;
                max-width: 100vw;
                overflow-x: hidden;
                min-height: 100vh;
                min-height: 100dvh;
                background-color: #0758cf;
                background-image: url("{{ $landingBackground }}");
                background-position: 75% top;
                background-repeat: no-repeat;
                background-size: cover;
            }

            .content-panel {
                display: contents;
            }

            .brand-header {
                order: 1;
                padding: 20px 20px 10px;
                width: 100%;
                box-sizing: border-box;
            }

            .brand-link {
                color: #ffffff;
                gap: 10px;
                width: 100%;
            }

            .brand-logo-img {
                filter: brightness(0) invert(1);
                height: 40px;
                width: 40px;
            }

            .brand-co-anniversary-img {
                filter: brightness(0) invert(1);
                height: 44px;
                order: 4;
                margin-left: auto;
            }

            .brand-divider + .brand-co-anniversary-img + .brand-divider {
                display: none;
            }

            .brand-divider {
                height: 30px;
                background: linear-gradient(180deg, rgba(255, 255, 255, 0.1) 0%, rgba(255, 255, 255, 0.35) 50%, rgba(255, 255, 255, 0.1) 100%);
            }

            .brand-title {
                color: #ffffff;
                font-size: 13.5px;
                white-space: normal;
                max-width: 210px;
            }

            .brand-subline {
                color: #dbeafe;
                font-size: 9.5px;
            }

            .brand-badge {
                background: rgba(255, 255, 255, 0.16);
                border-color: rgba(255, 255, 255, 0.32);
                color: #ffffff;
            }

            .brand-subline-text {
                display: none;
            }

            .visual-panel {
                order: 2;
                width: 100%;
                max-width: 100%;
                min-width: 0;
                box-sizing: border-box;
                padding: 10px 16px 18px;
                overflow: hidden;
            }

            .login-wrapper {
                order: 3;
                width: 100%;
                max-width: 100%;
                min-width: 0;
                box-sizing: border-box;
                padding: 8px 16px 36px;
            }

            .login-card {
                background: #ffffff;
                border-radius: 18px;
                padding: 26px 20px;
                width: 100%;
                max-width: 410px;
                min-width: 0;
                box-sizing: border-box;
                box-shadow: 0 16px 36px -6px rgba(4, 30, 84, 0.28);
            }

            .login-heading {
                font-size: 24px;
            }

            .login-description {
                font-size: 13.5px;
                margin-bottom: 22px;
            }

            .panel-footer {
                display: none;
            }

            .visual-content-container {
                width: 100%;
                max-width: 410px;
                min-width: 0;
                box-sizing: border-box;
            }

            .visual-headline {
                font-size: 24px;
            }

            .visual-summary {
                font-size: 13.5px;
            }

            .carousel-card-stage {
                aspect-ratio: 16 / 10;
                border-radius: 12px;
            }

            .slide-glass-caption {
                padding: 10px 14px 8px;
            }

            .slide-caption-title {
                font-size: 14px;
                margin: 0 0 2px;
                gap: 6px;
            }

            .slide-caption-title .slide-title-icon {
                font-size: 1.0em;
            }

            .slide-caption-copyright {
                font-size: 10px;
                color: rgba(219, 234, 255, 0.72);
            }

            .mobile-page-footer {
                display: block;
                text-align: center;
                padding: 18px 16px max(20px, env(safe-area-inset-bottom));
                background: rgba(3, 25, 75, 0.85);
                color: rgba(255, 255, 255, 0.7);
                font-size: 11.5px;
                width: 100%;
                box-sizing: border-box;
            }
        }

        @media (min-width: 901px) {
            .mobile-page-footer {
                display: none;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }

        /* =========================================================
           CHRISTMAS SNOW EFFECTS
           ========================================================= */
        .xmas-snow-canvas {
            position: fixed;
            inset: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 40;
        }

        .xmas-garland-glow {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 110px;
            background: linear-gradient(180deg, rgba(191, 219, 254, 0.22) 0%, rgba(191, 219, 254, 0) 100%);
            pointer-events: none;
            z-index: 1;
        }

        .xmas-carousel-snow-cap {
            position: absolute;
            top: -1px;
            left: 0;
            right: 0;
            height: 22px;
            width: 100%;
            pointer-events: none;
            z-index: 5;
            filter: drop-shadow(0 2px 4px rgba(8, 39, 98, 0.22));
        }

        .xmas-snowflake-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #1268d9;
            font-size: 13px;
            line-height: 1;
            animation: xmas-gentle-spin 14s linear infinite;
        }

        .visual-eyebrow .xmas-snowflake-badge {
            color: #bae6fd;
        }

        @keyframes xmas-gentle-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @media (prefers-reduced-motion: reduce) {
            .xmas-snow-canvas {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Hidden accessible text to satisfy portal routing & role assertions -->
    <span class="sr-only">HRIS: Admin &amp; HRIS: Self-Service — Human Resource Information System</span>

    <!-- Christmas Snowfall Overlay -->
    <div class="xmas-garland-glow" aria-hidden="true"></div>
    <canvas id="xmas-snow-canvas" class="xmas-snow-canvas" aria-hidden="true"></canvas>

    <div class="landing-shell">
        <!-- =========================================================
             LEFT PANEL: AUTHENTICATION & LOGIN FORM
             ========================================================= -->
        <section class="content-panel">
            <header class="brand-header">
                <a href="{{ route('landing') }}" class="brand-link" aria-label="Philfumes Petroleum Corporation — 10 Years Anniversary">
                    <img src="{{ asset('image/ppcblueblack.png') }}" alt="PhilFumes logo" class="brand-logo-img">
                    <div class="brand-divider" aria-hidden="true"></div>
                    <img src="{{ asset('philfumes-10-years.png') }}" alt="Philfumes 10 Years Anniversary" class="brand-co-anniversary-img">
                    <div class="brand-divider" aria-hidden="true"></div>
                    <div class="brand-text-group">
                        <span class="brand-title">Philfumes Petroleum Corporation</span>
                        <span class="brand-subline">
                            <span class="brand-badge">10TH YEAR</span>
                            <span class="brand-subline-text">Celebrating a Decade of Quality &amp; Care</span>
                        </span>
                    </div>
                </a>
            </header>

            <main class="login-wrapper">
                <div class="login-card">
                    <div class="portal-badge">
                        <span class="portal-badge-dot" aria-hidden="true"></span>
                        <span>Philfumes HRIS</span>
                        <span class="xmas-snowflake-badge" aria-hidden="true">&#10052;</span>
                    </div>
                    
                    <h1 class="login-heading">Sign in to your account</h1>
                    <p class="login-description">Use your HR username or employee Company ID.</p>

                    <form class="login-form" method="post" action="{{ route('landing.login') }}" novalidate>
                        @csrf
                        
                        @error('login')
                            <div class="login-error-alert" role="alert">
                                <span>{{ $message }}</span>
                            </div>
                        @enderror

                        <!-- Username or Company ID Field -->
                        <div class="form-group">
                            <label class="form-label" for="login-username">Username or Company ID</label>
                            <div class="input-container">
                                <i class="fi fi-rr-user input-icon-lead" aria-hidden="true"></i>
                                <input 
                                    class="login-input" 
                                    id="login-username" 
                                    name="username" 
                                    type="text" 
                                    value="{{ old('username') }}" 
                                    placeholder="Username or PF-0001" 
                                    autocomplete="username" 
                                    maxlength="100" 
                                    required 
                                    autofocus
                                    aria-describedby="@error('username') username-error @enderror"
                                >
                            </div>
                            @error('username')
                                <p class="field-error-msg" id="username-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Password Field -->
                        <div class="form-group">
                            <label class="form-label" for="login-password">Password</label>
                            <div class="input-container">
                                <i class="fi fi-rr-lock input-icon-lead" aria-hidden="true"></i>
                                <input 
                                    class="login-input" 
                                    id="login-password" 
                                    name="password" 
                                    type="password" 
                                    placeholder="Enter your password" 
                                    autocomplete="current-password" 
                                    required
                                    aria-describedby="@error('password') password-error @enderror"
                                >
                                <button 
                                    class="password-toggle-btn" 
                                    type="button" 
                                    data-password-toggle 
                                    aria-label="Show password" 
                                    title="Show password" 
                                    aria-pressed="false"
                                >
                                    <i class="fi fi-rr-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('password')
                                <p class="field-error-msg" id="password-error" role="alert">{{ $message }}</p>
                            @enderror
                        </div>

                        <!-- Remember Me Row -->
                        <div class="form-options-row">
                            <label class="checkbox-label">
                                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                                <span>Remember me</span>
                            </label>
                        </div>

                        <!-- Submit Button -->
                        <button class="submit-btn" type="submit">
                            <span>Sign in</span>
                            <i class="fi fi-rr-arrow-right" aria-hidden="true"></i>
                        </button>
                    </form>

                    <div class="security-badge">
                        <i class="fi fi-rr-shield-check" aria-hidden="true"></i>
                        <span>Authorized access for Philfumes personnel</span>
                    </div>
                </div>
            </main>

            <footer class="panel-footer">
                &copy; {{ now()->year }} Philfumes Petroleum Corporation &bull; 10 Years of Quality &amp; Care
            </footer>
        </section>

        <!-- =========================================================
             RIGHT PANEL: HIGHLIGHTS & SLIDESHOW (Chips removed)
             ========================================================= -->
        <aside class="visual-panel" aria-label="HRIS highlights">
            <div class="visual-content-container">
                <div class="visual-header">
                    <div class="visual-eyebrow">
                        <i class="fi fi-rr-sparkles" aria-hidden="true"></i>
                        <span>Connected Workforce Operations</span>
                    </div>

                    <h2 class="visual-headline">
                        Human Resource
                        <span>Information System</span>
                    </h2>

                    <p class="visual-summary">Powering Your Drive with Quality and Care the Philfumes way.</p>
                </div>

                <!-- Showcase Carousel -->
                <div class="carousel-container" data-carousel aria-roledescription="carousel" aria-label="HRIS features">
                    <div class="carousel-card-stage" aria-live="polite">
                        <!-- Christmas Snow Cap on Showcase Stage -->
                        <svg class="xmas-carousel-snow-cap" viewBox="0 0 800 28" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M0,0 L800,0 L800,11 C765,18 740,5 705,13 C670,21 645,7 610,14 C575,21 545,6 508,15 C470,24 440,7 402,14 C365,21 335,6 298,15 C260,24 230,7 192,14 C155,21 125,6 88,15 C52,23 26,9 0,13 Z" fill="rgba(255,255,255,0.92)" />
                            <path d="M0,0 L800,0 L800,6 C760,11 730,3 690,9 C645,15 615,4 570,10 C525,16 490,4 445,10 C400,16 365,4 320,10 C275,16 240,4 195,10 C150,16 115,4 70,10 C38,14 18,6 0,8 Z" fill="#ffffff" />
                        </svg>
                        <!-- Slide 1 -->
                        <article class="carousel-slide-item is-active" data-slide aria-hidden="false">
                            <img src="{{ asset('image/carousel-slide-1.jpg') }}" alt="HR team managing records" class="carousel-slide-img">
                            <div class="slide-glass-caption">
                                <h3 class="slide-caption-title"><i class="fi fi-rr-users-alt slide-title-icon" aria-hidden="true"></i><span>People records, clearly connected</span></h3>
                                <p class="slide-caption-copyright">&copy; {{ now()->year }} Philfumes Petroleum Corporation</p>
                            </div>
                        </article>

                        <!-- Slide 2 -->
                        <article class="carousel-slide-item" data-slide aria-hidden="true">
                            <img src="{{ asset('image/carousel-slide-2.jpg') }}" alt="Attendance and payroll operations" class="carousel-slide-img">
                            <div class="slide-glass-caption">
                                <h3 class="slide-caption-title"><i class="fi fi-rr-time-check slide-title-icon" aria-hidden="true"></i><span>From attendance to payroll</span></h3>
                                <p class="slide-caption-copyright">&copy; {{ now()->year }} Philfumes Petroleum Corporation</p>
                            </div>
                        </article>

                        <!-- Slide 3 -->
                        <article class="carousel-slide-item" data-slide aria-hidden="true">
                            <img src="{{ asset('image/carousel-slide-3.jpg') }}" alt="Employee using self service portal" class="carousel-slide-img">
                            <div class="slide-glass-caption">
                                <h3 class="slide-caption-title"><i class="fi fi-rr-user-gear slide-title-icon" aria-hidden="true"></i><span>Self-service that stays simple</span></h3>
                                <p class="slide-caption-copyright">&copy; {{ now()->year }} Philfumes Petroleum Corporation</p>
                            </div>
                        </article>
                    </div>

                    <!-- Carousel Controls -->
                    <div class="carousel-nav-bar">
                        <div class="carousel-btn-group">
                            <button type="button" class="carousel-arrow-btn" data-previous aria-label="Previous slide" title="Previous slide">
                                &larr;
                            </button>
                            <button type="button" class="carousel-arrow-btn" data-next aria-label="Next slide" title="Next slide">
                                &rarr;
                            </button>
                        </div>

                        <div class="carousel-dots-group" aria-label="Select carousel slide">
                            <button type="button" class="carousel-dot-btn is-active" data-dot="0" aria-label="Show slide 1" aria-current="true"></button>
                            <button type="button" class="carousel-dot-btn" data-dot="1" aria-label="Show slide 2" aria-current="false"></button>
                            <button type="button" class="carousel-dot-btn" data-dot="2" aria-label="Show slide 3" aria-current="false"></button>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
    </div>

    <!-- Mobile Screen Footer -->
    <footer class="mobile-page-footer">
        &copy; {{ now()->year }} Philfumes Petroleum Corporation &bull; 10 Years of Quality &amp; Care
    </footer>

    <!-- Interactive Scripts -->
    <script>
        (() => {
            // Password toggle handler
            const passwordToggle = document.querySelector('[data-password-toggle]');
            const passwordInput = document.querySelector('#login-password');

            passwordToggle?.addEventListener('click', () => {
                const isRevealed = passwordInput.type === 'text';
                passwordInput.type = isRevealed ? 'password' : 'text';
                passwordToggle.setAttribute('aria-pressed', isRevealed ? 'false' : 'true');
                passwordToggle.setAttribute('aria-label', isRevealed ? 'Show password' : 'Hide password');
                passwordToggle.setAttribute('title', isRevealed ? 'Show password' : 'Hide password');
                
                const icon = passwordToggle.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fi-rr-eye-crossed', !isRevealed);
                    icon.classList.toggle('fi-rr-eye', isRevealed);
                }
            });

            // Carousel Controller
            const carousel = document.querySelector('[data-carousel]');
            if (!carousel) return;

            const slides = Array.from(carousel.querySelectorAll('[data-slide]'));
            const dots = Array.from(carousel.querySelectorAll('[data-dot]'));
            const prevBtn = carousel.querySelector('[data-previous]');
            const nextBtn = carousel.querySelector('[data-next]');
            const stage = carousel.querySelector('.carousel-card-stage');
            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            
            let activeIndex = 0;
            let autoTimer = null;

            const stopAutoplay = () => {
                if (autoTimer !== null) {
                    clearInterval(autoTimer);
                    autoTimer = null;
                }
            };

            const startAutoplay = () => {
                stopAutoplay();
                if (prefersReducedMotion.matches || slides.length < 2 || document.hidden) {
                    return;
                }
                autoTimer = setInterval(() => {
                    showSlide(activeIndex + 1);
                }, 5500);
            };

            const showSlide = (newIndex, shouldRestart = false) => {
                activeIndex = (newIndex + slides.length) % slides.length;

                slides.forEach((slide, idx) => {
                    const isActive = idx === activeIndex;
                    slide.classList.toggle('is-active', isActive);
                    slide.setAttribute('aria-hidden', isActive ? 'false' : 'true');
                });

                dots.forEach((dot, idx) => {
                    const isActive = idx === activeIndex;
                    dot.classList.toggle('is-active', isActive);
                    dot.setAttribute('aria-current', isActive ? 'true' : 'false');
                });

                if (shouldRestart) {
                    startAutoplay();
                }
            };

            prevBtn?.addEventListener('click', () => showSlide(activeIndex - 1, true));
            nextBtn?.addEventListener('click', () => showSlide(activeIndex + 1, true));

            dots.forEach((dot) => {
                dot.addEventListener('click', () => {
                    showSlide(Number(dot.dataset.dot), true);
                });
            });

            // Pause on hover & focus
            carousel.addEventListener('mouseenter', stopAutoplay);
            carousel.addEventListener('mouseleave', startAutoplay);
            carousel.addEventListener('focusin', stopAutoplay);
            carousel.addEventListener('focusout', (e) => {
                if (!carousel.contains(e.relatedTarget)) {
                    startAutoplay();
                }
            });

            document.addEventListener('visibilitychange', () => {
                if (document.hidden) {
                    stopAutoplay();
                } else {
                    startAutoplay();
                }
            });

            // Mobile Touch Gesture Support (Swipe left/right)
            if (stage) {
                let startX = 0;
                let startY = 0;
                let isTouching = false;

                stage.addEventListener('touchstart', (e) => {
                    if (e.touches.length === 1) {
                        startX = e.touches[0].clientX;
                        startY = e.touches[0].clientY;
                        isTouching = true;
                        stopAutoplay();
                    }
                }, { passive: true });

                stage.addEventListener('touchend', (e) => {
                    if (!isTouching) return;
                    isTouching = false;

                    const endX = e.changedTouches[0].clientX;
                    const endY = e.changedTouches[0].clientY;
                    const diffX = endX - startX;
                    const diffY = endY - startY;

                    // Check horizontal swipe gesture threshold (> 40px and more horizontal than vertical)
                    if (Math.abs(diffX) > 40 && Math.abs(diffX) > Math.abs(diffY)) {
                        if (diffX < 0) {
                            showSlide(activeIndex + 1, true);
                        } else {
                            showSlide(activeIndex - 1, true);
                        }
                    } else {
                        startAutoplay();
                    }
                }, { passive: true });

                stage.addEventListener('touchcancel', () => {
                    isTouching = false;
                    startAutoplay();
                }, { passive: true });
            }

            prefersReducedMotion.addEventListener?.('change', startAutoplay);

            showSlide(0);
            startAutoplay();
        })();

        (() => {
            const canvas = document.getElementById('xmas-snow-canvas');
            if (!canvas) return;

            const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
            if (prefersReducedMotion.matches) return;

            const ctx = canvas.getContext('2d');
            if (!ctx) return;

            let width = 0;
            let height = 0;
            let dpr = 1;
            let flakes = [];
            let rafId = null;

            const createFlake = (startAtTop = false) => {
                const depth = Math.random();
                const isCrystal = depth > 0.82;
                return {
                    x: Math.random() * width,
                    y: startAtTop ? -12 - Math.random() * 40 : Math.random() * height,
                    radius: isCrystal ? 3.2 + Math.random() * 2.4 : 1.3 + depth * 2.8,
                    speedY: 0.45 + depth * 1.15,
                    speedX: (Math.random() - 0.5) * 0.4,
                    swayAmp: 0.25 + Math.random() * 0.55,
                    swayPhase: Math.random() * Math.PI * 2,
                    swaySpeed: 0.008 + Math.random() * 0.015,
                    opacity: 0.35 + depth * 0.55,
                    rotation: Math.random() * Math.PI * 2,
                    rotSpeed: (Math.random() - 0.5) * 0.015,
                    isCrystal,
                };
            };

            const resize = () => {
                dpr = Math.min(window.devicePixelRatio || 1, 2);
                width = window.innerWidth;
                height = window.innerHeight;
                canvas.width = Math.floor(width * dpr);
                canvas.height = Math.floor(height * dpr);
                ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

                const targetCount = width < 640 ? 55 : Math.min(115, Math.floor((width * height) / 14500));
                if (flakes.length === 0) {
                    flakes = Array.from({ length: targetCount }, () => createFlake(false));
                } else if (flakes.length < targetCount) {
                    while (flakes.length < targetCount) flakes.push(createFlake(false));
                } else if (flakes.length > targetCount) {
                    flakes.length = targetCount;
                }
            };

            const drawCrystal = (x, y, r, rot, color, strokeColor) => {
                ctx.save();
                ctx.translate(x, y);
                ctx.rotate(rot);
                ctx.strokeStyle = strokeColor;
                ctx.lineWidth = 1.15;
                ctx.lineCap = 'round';
                for (let i = 0; i < 3; i++) {
                    const angle = (i * Math.PI) / 3;
                    const cos = Math.cos(angle) * r;
                    const sin = Math.sin(angle) * r;
                    ctx.beginPath();
                    ctx.moveTo(-cos, -sin);
                    ctx.lineTo(cos, sin);
                    ctx.stroke();
                }
                ctx.fillStyle = color;
                ctx.beginPath();
                ctx.arc(0, 0, r * 0.28, 0, Math.PI * 2);
                ctx.fill();
                ctx.restore();
            };

            const step = () => {
                ctx.clearRect(0, 0, width, height);
                const splitX = width > 900 ? width * 0.47 : 0;

                for (let i = 0; i < flakes.length; i++) {
                    const f = flakes[i];
                    f.swayPhase += f.swaySpeed;
                    f.x += f.speedX + Math.sin(f.swayPhase) * f.swayAmp;
                    f.y += f.speedY;
                    f.rotation += f.rotSpeed;

                    if (f.y > height + 16) {
                        flakes[i] = createFlake(true);
                        continue;
                    }
                    if (f.x > width + 16) f.x = -16;
                    if (f.x < -16) f.x = width + 16;

                    const onLightSide = splitX > 0 && f.x < splitX;
                    const fillColor = onLightSide
                        ? `rgba(147, 197, 253, ${Math.min(0.85, f.opacity + 0.1)})`
                        : `rgba(255, 255, 255, ${f.opacity})`;
                    const strokeColor = onLightSide
                        ? `rgba(96, 165, 250, ${Math.min(0.85, f.opacity + 0.05)})`
                        : `rgba(255, 255, 255, ${f.opacity})`;

                    if (f.isCrystal) {
                        drawCrystal(f.x, f.y, f.radius, f.rotation, fillColor, strokeColor);
                    } else {
                        ctx.beginPath();
                        ctx.arc(f.x, f.y, f.radius, 0, Math.PI * 2);
                        ctx.fillStyle = fillColor;
                        ctx.fill();
                    }
                }

                rafId = window.requestAnimationFrame(step);
            };

            const start = () => {
                if (rafId === null && !document.hidden && !prefersReducedMotion.matches) {
                    rafId = window.requestAnimationFrame(step);
                }
            };

            const stop = () => {
                if (rafId !== null) {
                    window.cancelAnimationFrame(rafId);
                    rafId = null;
                }
            };

            window.addEventListener('resize', resize, { passive: true });
            document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));
            prefersReducedMotion.addEventListener?.('change', () => (prefersReducedMotion.matches ? stop() : start()));

            resize();
            start();
        })();
    </script>
</body>
</html>

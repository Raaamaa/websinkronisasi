@php
    $logoPath = null;
    if (file_exists(public_path('images/logo-bps-tegal.png'))) {
        $logoPath = asset('images/logo-bps-tegal.png');
    } elseif (file_exists(public_path('images/logo.png'))) {
        $logoPath = asset('images/logo.png');
    }
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ELKA BPS Kabupaten Tegal - Perpustakaan Bukti Dukung Kantor.">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>ELKA - BPS Kabupaten Tegal</title>
    @if ($logoPath)
        <link rel="icon" type="image/png" href="{{ $logoPath }}">
    @endif

    <style>
        /* Hallmark · shape: two-column sign-in card over image · genre: utilitarian · theme: BPS Kabupaten Tegal */
        @font-face {
            font-family: "Inter";
            src: url('{{ asset('fonts/InterVariable.woff2') }}') format('woff2');
            font-weight: 100 900;
            font-style: normal;
            font-display: swap;
        }

        :root {
            color-scheme: light;
            --font-sans: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;

            --bg-fallback: #081424;
            --overlay-gradient:
                linear-gradient(180deg, transparent 58%, rgba(5, 15, 30, 0.55) 100%),
                radial-gradient(ellipse at center, transparent 40%, rgba(4, 12, 24, 0.35) 100%),
                linear-gradient(180deg, rgba(8, 20, 36, 0.35), rgba(8, 20, 36, 0.70));

            --panel-left-bg: linear-gradient(135deg, #0C2238, #0F2D4A);
            --panel-left-ink: #FFFFFF;
            --panel-brand-ink: rgba(255, 255, 255, 0.92);
            --panel-left-muted: #AFC0D1;
            --panel-logo-bg: rgba(255, 255, 255, 0.12);
            --panel-logo-stroke: rgba(255, 255, 255, 0.80);
            --accent-bps-bar: linear-gradient(90deg, #0093DD 0 33.333%, #EB891B 33.333% 66.666%, #68B92E 66.666% 100%);
            --sso-bg: rgba(255, 255, 255, 0.08);
            --sso-bg-hover: rgba(255, 255, 255, 0.14);
            --sso-border: rgba(255, 255, 255, 0.28);

            --surface-solid: #FFFFFF;
            --surface-hover: #F6F8FA;
            --input-bg: #F3F5F8;
            --glass-bg: rgba(255, 255, 255, 0.96);

            --ink-primary: #0F1B2D;
            --ink-secondary: #526071;
            --ink-placeholder: #8A96A5;
            --ink-footer: rgba(255, 255, 255, 0.70);

            --brand-blue: #0077B6;
            --brand-blue-hover: #00629A;
            --brand-blue-ink: #FFFFFF;
            --brand-orange: #EB891B;

            --focus-ring: #0077B6;
            --focus-shadow: 0 0 0 3px rgba(0, 119, 182, 0.15);

            --alert-error-bg: #FEE2E2;
            --alert-error-border: #FCA5A5;
            --alert-error-ink: #991B1B;
            --alert-success-bg: #ECFDF5;
            --alert-success-border: #86EFAC;
            --alert-success-ink: #166534;

            --radius-card: 20px;
            --radius-control: 10px;
            --shadow-card: 0 24px 60px rgba(5, 15, 30, 0.35), 0 2px 6px rgba(5, 15, 30, 0.20);
            --shadow-btn: 0 1px 2px rgba(0, 119, 182, 0.25);
            --shadow-footer: 0 1px 2px rgba(0, 0, 0, 0.40);
        }

        *, *::before, *::after {
            box-sizing: border-box;
        }

        html {
            background-color: var(--bg-fallback);
            overflow-x: clip;
        }

        body {
            margin: 0;
            padding: 0;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            font-family: var(--font-sans);
            font-size: 16px;
            line-height: 1.5;
            color: var(--ink-primary);
            background-color: var(--bg-fallback);
            background-image: url('{{ asset('images/login-bg.jpg') }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            overflow-x: clip;
            position: relative;
            isolation: isolate;
        }

        input, button, select, textarea {
            font-family: inherit;
        }

        .login-backdrop {
            position: fixed;
            inset: 0;
            z-index: 0;
            pointer-events: none;
            background: var(--overlay-gradient);
        }

        :focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        .login-shell {
            position: relative;
            z-index: 1;
            flex: 1;
            min-height: 100dvh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }

        .login-card {
            width: 100%;
            max-width: 720px;
            border-radius: var(--radius-card);
            overflow: hidden;
            background-color: var(--glass-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: none;
            box-shadow: var(--shadow-card);
            color: var(--ink-primary);
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            animation: cardEnter 220ms ease-out both;
            will-change: opacity, transform;
        }

        @supports not (backdrop-filter: blur(1px)) {
            .login-card {
                background-color: var(--surface-solid);
            }
        }

        @keyframes cardEnter {
            from {
                opacity: 0;
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-panel-left {
            background: var(--panel-left-bg);
            color: var(--panel-left-ink);
            padding: 40px 36px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 24px;
            min-width: 0;
        }

        .login-brand {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
        }

        .login-logo {
            height: 28px;
            width: auto;
            object-fit: contain;
            flex-shrink: 0;
        }

        .login-brand-name {
            font-size: 13px;
            font-weight: 600;
            font-style: italic;
            line-height: 1.3;
            color: var(--panel-brand-ink);
        }

        .login-hero {
            min-width: 0;
        }

        .login-hero::before {
            content: "";
            display: block;
            width: 28px;
            height: 3px;
            margin-bottom: 12px;
            border-radius: 2px;
            background: var(--accent-bps-bar);
        }

        .login-title {
            margin: 0 0 8px;
            font-size: 44px;
            font-weight: 700;
            letter-spacing: -0.02em;
            line-height: 1.1;
            color: var(--panel-left-ink);
            overflow-wrap: break-word;
            min-width: 0;
        }

        .login-tagline {
            margin: 0;
            font-size: 15px;
            line-height: 1.5;
            color: var(--panel-left-muted);
        }

        .login-panel-left > div:last-child .login-tagline {
            font-size: 13px;
            margin-bottom: 10px;
        }

        .btn-sso {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 48px;
            height: 48px;
            padding: 0 16px;
            border: 1px solid var(--sso-border);
            border-radius: var(--radius-control);
            background-color: var(--sso-bg);
            color: var(--panel-left-ink);
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            transition: background-color 150ms ease-out, transform 150ms ease-out;
            will-change: transform;
        }

        .btn-sso:hover {
            background-color: var(--sso-bg-hover);
        }

        .btn-sso:active {
            transform: translateY(1px);
        }

        .btn-sso:focus-visible {
            outline: 3px solid var(--surface-solid);
            outline-offset: 2px;
        }

        .btn-sso-icon {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }

        .login-panel-right {
            background-color: var(--surface-solid);
            padding: 40px 36px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-width: 0;
        }

        .login-form-title {
            margin: 0 0 24px;
            font-size: 18px;
            font-weight: 600;
            letter-spacing: -0.02em;
            line-height: 1.25;
            color: var(--ink-primary);
            overflow-wrap: break-word;
            min-width: 0;
        }

        .login-alert {
            margin-bottom: 16px;
            padding: 10px 14px;
            border-radius: var(--radius-control);
            font-size: 14px;
            font-weight: 600;
            line-height: 1.45;
        }

        .login-alert-error {
            background-color: var(--alert-error-bg);
            border: 1px solid var(--alert-error-border);
            color: var(--alert-error-ink);
        }

        .login-alert-success {
            background-color: var(--alert-success-bg);
            border: 1px solid var(--alert-success-border);
            color: var(--alert-success-ink);
        }

        .login-form {
            display: flex;
            flex-direction: column;
        }

        .form-field + .form-field {
            margin-top: 18px;
        }

        .form-label {
            display: block;
            margin-bottom: 6px;
            font-size: 13px;
            font-weight: 500;
            line-height: 1.4;
            color: var(--ink-secondary);
        }

        .input-wrap {
            position: relative;
        }

        .form-input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1px solid transparent;
            border-radius: var(--radius-control);
            background-color: var(--input-bg);
            color: var(--ink-primary);
            font-size: 15px;
            line-height: 1.5;
        }

        .form-input-password {
            padding-right: 48px;
        }

        .form-input::placeholder {
            color: var(--ink-placeholder);
            opacity: 1;
        }

        .form-input:focus {
            background-color: var(--surface-solid);
            border-color: var(--focus-ring);
            box-shadow: var(--focus-shadow);
            outline: none;
        }

        .form-input:focus-visible {
            background-color: var(--surface-solid);
            border-color: var(--focus-ring);
            box-shadow: var(--focus-shadow);
            outline: 2px solid var(--focus-ring);
            outline-offset: 1px;
        }

        .btn-toggle-pw {
            position: absolute;
            right: 4px;
            top: 50%;
            transform: translateY(-50%);
            width: 40px;
            height: 40px;
            border: none;
            border-radius: var(--radius-control);
            background: transparent;
            color: var(--ink-placeholder);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-toggle-pw:hover {
            background-color: var(--surface-hover);
            color: var(--ink-secondary);
        }

        .form-check {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 18px;
        }

        .form-checkbox {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
            accent-color: var(--brand-blue);
            cursor: pointer;
        }

        .form-check-label {
            font-size: 14px;
            line-height: 1.4;
            color: var(--ink-secondary);
            cursor: pointer;
        }

        .btn-local {
            width: 100%;
            min-height: 48px;
            height: 48px;
            margin-top: 20px;
            padding: 0 16px;
            border: none;
            border-radius: var(--radius-control);
            background-color: var(--brand-blue);
            color: var(--brand-blue-ink);
            box-shadow: var(--shadow-btn);
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 150ms ease-out, transform 150ms ease-out;
            will-change: transform;
        }

        .btn-local:hover {
            background-color: var(--brand-blue-hover);
        }

        .btn-local:active {
            transform: translateY(1px);
        }

        .field-error {
            display: block;
            margin-top: 6px;
            font-size: 13px;
            font-weight: 600;
            color: var(--alert-error-ink);
        }

        .login-footer {
            margin-top: 20px;
            font-size: 12px;
            letter-spacing: 0.02em;
            line-height: 1.5;
            color: var(--ink-footer);
            text-shadow: var(--shadow-footer);
            text-align: center;
        }

        @media (max-width: 759px) {
            .login-shell {
                padding: 24px 16px;
            }

            .login-card {
                grid-template-columns: minmax(0, 1fr);
                max-width: 100%;
            }

            .login-panel-left,
            .login-panel-right {
                padding: 28px 24px;
            }

            .login-panel-left {
                gap: 20px;
            }

            .login-title {
                font-size: 36px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }

            .login-card,
            .btn-sso,
            .btn-local {
                will-change: auto;
            }

            .btn-sso:active,
            .btn-local:active {
                transform: none;
            }
        }
    </style>
</head>

<body>
    <div class="login-backdrop" aria-hidden="true"></div>

    <main class="login-shell">
        <section class="login-card" aria-labelledby="login-heading">
            <div class="login-panel-left">
                <div class="login-brand">
                    @if ($logoPath)
                        <img src="{{ $logoPath }}" alt="Logo BPS Kabupaten Tegal" class="login-logo">
                    @else
                        <svg class="login-logo" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                            <rect x="1.5" y="1.5" width="33" height="33" rx="8" fill="var(--panel-logo-bg)" stroke="var(--panel-logo-stroke)" stroke-width="1.5"/>
                            <path d="M11 8.5h9.5L25 13v14.5H11V8.5z" stroke="var(--panel-logo-stroke)" stroke-width="1.75" stroke-linejoin="round"/>
                            <path d="M20.5 8.5V13H25" stroke="var(--panel-logo-stroke)" stroke-width="1.75" stroke-linejoin="round"/>
                            <rect x="14" y="17.5" width="8" height="3" rx="1.5" fill="var(--brand-orange)"/>
                        </svg>
                    @endif
                    <span class="login-brand-name">BPS Kabupaten Tegal</span>
                </div>

                <div class="login-hero">
                    <h1 id="login-heading" class="login-title">ELKA</h1>
                    <p class="login-tagline">Perpustakaan bukti dukung</p>
                </div>

                <div>
                    <p class="login-tagline">Untuk pegawai BPS</p>
                    <a href="{{ route('auth.sso.login') }}" class="btn-sso" id="btn-login-sso">
                        <svg class="btn-sso-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                            <polyline points="10 17 15 12 10 7"/>
                            <line x1="15" y1="12" x2="3" y2="12"/>
                        </svg>
                        <span>Login SSO BPS</span>
                    </a>
                </div>
            </div>

            <div class="login-panel-right">
                <h2 class="login-form-title">Masuk sebagai Pengelola</h2>

                @if (session('error'))
                    <div class="login-alert login-alert-error" role="alert">
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                @if (session('success'))
                    <div class="login-alert login-alert-success" role="alert">
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                <form method="POST" action="{{ route('login', [], false) }}" class="login-form">
                    @csrf

                    <div class="form-field">
                        <label for="email" class="form-label">Email atau NIP</label>
                        <input
                            id="email"
                            type="text"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            class="form-input"
                            placeholder="nama@bps.go.id">
                        @error('email')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-field">
                        <label for="password" class="form-label">Kata Sandi</label>
                        <div class="input-wrap">
                            <input
                                id="password"
                                type="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                class="form-input form-input-password"
                                placeholder="Masukkan kata sandi">
                            <button
                                type="button"
                                id="togglePassword"
                                aria-label="Tampilkan kata sandi"
                                class="btn-toggle-pw">
                                <svg id="eyeShow" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.522 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.478 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg id="eyeHide" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true" style="display: none;">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.584 10.587A2 2 0 0013.413 13.4M9.88 5.09A9.77 9.77 0 0112 5c4.478 0 8.268 2.943 9.542 7a9.79 9.79 0 01-4.132 5.411M6.228 6.232A9.785 9.785 0 002.458 12c1.274 4.057 5.064 7 9.542 7a9.77 9.77 0 005.147-1.462" />
                                </svg>
                            </button>
                        </div>
                        @error('password')
                            <span class="field-error">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="form-check">
                        <input type="checkbox" name="remember" id="remember" class="form-checkbox">
                        <label for="remember" class="form-check-label">Ingat saya di peramban ini</label>
                    </div>

                    <button type="submit" class="btn-local" id="btn-login-local">
                        Masuk
                    </button>
                </form>
            </div>
        </section>

        <footer class="login-footer">
            &copy; 2026 BPS Kabupaten Tegal
        </footer>
    </main>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const toggle = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('password');
            const eyeShow = document.getElementById('eyeShow');
            const eyeHide = document.getElementById('eyeHide');

            if (toggle && passwordInput && eyeShow && eyeHide) {
                toggle.addEventListener('click', () => {
                    const isPassword = passwordInput.type === 'password';
                    passwordInput.type = isPassword ? 'text' : 'password';
                    eyeShow.style.display = isPassword ? 'none' : 'block';
                    eyeHide.style.display = isPassword ? 'block' : 'none';
                    toggle.setAttribute('aria-label', isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                });
            }
        });
    </script>
</body>
</html>

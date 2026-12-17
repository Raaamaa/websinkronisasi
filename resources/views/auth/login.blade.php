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
        /* Hallmark · shape: centered sign-in card over image · genre: utilitarian · theme: BPS Kabupaten Tegal */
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
                radial-gradient(ellipse at center, transparent 40%, rgba(4, 12, 24, 0.35) 100%),
                linear-gradient(180deg, rgba(8, 20, 36, 0.35), rgba(8, 20, 36, 0.70));

            --surface-solid: #FFFFFF;
            --surface-hover: #F6F8FA;
            --glass-bg: rgba(255, 255, 255, 0.96);
            --glass-border: rgba(255, 255, 255, 0.60);

            --ink-primary: #0F1B2D;
            --ink-secondary: #526071;
            --ink-placeholder: #526071;
            --ink-footer: rgba(255, 255, 255, 0.85);

            --brand-blue: #0077B6;
            --brand-blue-hover: #00629A;
            --brand-blue-ink: #FFFFFF;
            --brand-orange: #EB891B;

            --border-input: #94A3B8;
            --border-brand-divider: rgba(15, 27, 45, 0.12);
            --btn-icon-hover: rgba(15, 27, 45, 0.08);
            --focus-ring: #0077B6;

            --alert-error-bg: #FEE2E2;
            --alert-error-border: #FCA5A5;
            --alert-error-ink: #991B1B;
            --alert-success-bg: #ECFDF5;
            --alert-success-border: #86EFAC;
            --alert-success-ink: #166534;

            --radius-card: 14px;
            --radius-control: 8px;
            --shadow-card: 0 24px 60px rgba(4, 12, 24, 0.28), 0 6px 18px rgba(4, 12, 24, 0.12);
            --shadow-sso: 0 4px 14px rgba(0, 119, 182, 0.26);
            --ease-out: cubic-bezier(0.16, 1, 0.3, 1);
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
            max-width: 380px;
            padding: 20px;
            border-radius: var(--radius-card);
            background-color: var(--glass-bg);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid var(--glass-border);
            box-shadow: var(--shadow-card);
            color: var(--ink-primary);
            display: flex;
            flex-direction: column;
            animation: cardEnter 250ms var(--ease-out) both;
            will-change: opacity, transform;
        }

        @media (min-width: 640px) {
            .login-card {
                padding: 28px;
            }
        }

        @supports not (backdrop-filter: blur(1px)) {
            .login-card {
                background-color: var(--surface-solid);
            }
        }

        @keyframes cardEnter {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .login-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding-bottom: 16px;
            margin-bottom: 16px;
            border-bottom: 1px solid var(--border-brand-divider);
        }

        .login-logo {
            height: 32px;
            width: auto;
            object-fit: contain;
            flex-shrink: 0;
        }

        .login-brand-name {
            font-size: 15px;
            font-weight: 700;
            font-style: italic;
            line-height: 1.3;
            color: var(--ink-primary);
            white-space: nowrap;
        }

        .login-title {
            margin: 0 0 20px;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: -0.02em;
            line-height: 1.2;
            color: var(--ink-primary);
            text-align: center;
            overflow-wrap: break-word;
            min-width: 0;
        }

        .login-alert {
            margin-bottom: 16px;
            padding: 10px 14px;
            border-radius: var(--radius-control);
            font-size: 14px;
            font-weight: 600;
            line-height: 1.5;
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

        .btn-sso {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            min-height: 48px;
            padding: 10px 18px;
            border: 1px solid var(--brand-blue-hover);
            border-radius: var(--radius-control);
            background-color: var(--brand-blue);
            color: var(--brand-blue-ink);
            box-shadow: var(--shadow-sso);
            font-size: 16px;
            font-weight: 700;
            text-decoration: none;
            transition: transform 180ms var(--ease-out);
            will-change: transform;
        }

        .btn-sso:hover {
            background-color: var(--brand-blue-hover);
            transform: translateY(-2px);
        }

        .btn-sso:active {
            transform: translateY(0);
        }

        .btn-sso-icon {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }

        .login-local-details {
            margin-top: 12px;
        }

        .login-local-summary {
            list-style: none;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            min-height: 44px;
            padding: 8px 12px;
            border: none;
            border-radius: var(--radius-control);
            color: var(--brand-blue);
            font-size: 15px;
            font-weight: 600;
            line-height: 1.4;
            cursor: pointer;
            user-select: none;
        }

        .login-local-summary::-webkit-details-marker {
            display: none;
        }

        .login-local-summary:hover {
            color: var(--brand-blue-hover);
            text-decoration: underline;
        }

        .login-local-chevron {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            transition: transform 180ms var(--ease-out);
            will-change: transform;
        }

        .login-local-details[open] .login-local-chevron {
            transform: rotate(180deg);
        }

        .login-form {
            display: flex;
            flex-direction: column;
            margin-top: 12px;
        }

        .form-field + .form-field {
            margin-top: 16px;
        }

        .form-label {
            display: block;
            margin-bottom: 6px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.5;
            color: var(--ink-primary);
        }

        .input-wrap {
            position: relative;
        }

        .form-input {
            width: 100%;
            height: 48px;
            padding: 0 14px;
            border: 1.5px solid var(--border-input);
            border-radius: var(--radius-control);
            background-color: var(--surface-solid);
            color: var(--ink-primary);
            font-size: 16px;
            line-height: 1.5;
        }

        .form-input-password {
            padding-right: 48px;
        }

        .form-input::placeholder {
            color: var(--ink-placeholder);
            opacity: 1;
        }

        .form-input:focus-visible {
            border-color: var(--focus-ring);
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        .btn-toggle-pw {
            position: absolute;
            right: 2px;
            top: 50%;
            transform: translateY(-50%);
            width: 44px;
            height: 44px;
            border: none;
            border-radius: var(--radius-control);
            background: transparent;
            color: var(--ink-secondary);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-toggle-pw:hover {
            background-color: var(--btn-icon-hover);
            color: var(--ink-primary);
        }

        .form-check {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-top: 16px;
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
            line-height: 1.5;
            color: var(--ink-primary);
            cursor: pointer;
        }

        .btn-local {
            width: 100%;
            min-height: 48px;
            margin-top: 20px;
            padding: 10px 18px;
            border: 2px solid var(--brand-blue);
            border-radius: var(--radius-control);
            background-color: var(--surface-solid);
            color: var(--brand-blue);
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform 180ms var(--ease-out);
            will-change: transform;
        }

        .btn-local:hover {
            background-color: var(--surface-hover);
            border-color: var(--brand-blue-hover);
            color: var(--brand-blue-hover);
            transform: translateY(-1px);
        }

        .btn-local:active {
            transform: translateY(0);
        }

        .field-error {
            display: block;
            margin-top: 6px;
            font-size: 14px;
            font-weight: 600;
            color: var(--alert-error-ink);
        }

        .login-footer {
            margin-top: 20px;
            font-size: 14px;
            line-height: 1.5;
            color: var(--ink-footer);
            text-align: center;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }

            .login-card,
            .btn-sso,
            .btn-local,
            .login-local-chevron {
                will-change: auto;
            }

            .btn-sso:hover,
            .btn-local:hover {
                transform: none;
            }
        }
    </style>
</head>

<body>
    <div class="login-backdrop" aria-hidden="true"></div>

    <main class="login-shell">
        <section class="login-card" aria-labelledby="login-heading">
            <div class="login-brand">
                @if ($logoPath)
                    <img src="{{ $logoPath }}" alt="Logo BPS Kabupaten Tegal" class="login-logo">
                @else
                    <svg class="login-logo" viewBox="0 0 36 36" fill="none" aria-hidden="true">
                        <rect x="1.5" y="1.5" width="33" height="33" rx="8" fill="var(--surface-hover)" stroke="var(--brand-blue)" stroke-width="1.5"/>
                        <path d="M11 8.5h9.5L25 13v14.5H11V8.5z" stroke="var(--brand-blue)" stroke-width="1.75" stroke-linejoin="round"/>
                        <path d="M20.5 8.5V13H25" stroke="var(--brand-blue)" stroke-width="1.75" stroke-linejoin="round"/>
                        <rect x="14" y="17.5" width="8" height="3" rx="1.5" fill="var(--brand-orange)"/>
                    </svg>
                @endif
                <span class="login-brand-name">BPS Kabupaten Tegal</span>
            </div>

            <h1 id="login-heading" class="login-title">Masuk ke ELKA</h1>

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

            <a href="{{ route('auth.sso.login') }}" class="btn-sso" id="btn-login-sso">
                <svg class="btn-sso-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
                    <polyline points="10 17 15 12 10 7"/>
                    <line x1="15" y1="12" x2="3" y2="12"/>
                </svg>
                <span>Login SSO BPS</span>
            </a>

            <details class="login-local-details"@if ($errors->any() || session('error')) open @endif>
                <summary class="login-local-summary">
                    <span>Masuk sebagai Pengelola</span>
                    <svg class="login-local-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 8 10 12 14 8"/>
                    </svg>
                </summary>

                <form method="POST" action="{{ route('login', [], false) }}" class="login-form">
                    @csrf

                    <div class="form-field">
                        <label for="email" class="form-label">Email atau NIP Pengelola</label>
                        <input
                            id="email"
                            type="text"
                            name="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            class="form-input"
                            placeholder="nama@bps.go.id atau 19850101...">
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
            </details>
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

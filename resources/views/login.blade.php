<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Masuk — Presensi Digital Alwatesi</title>

    <!-- Plus Jakarta Sans Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CDN Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <style>
        :root {
            --app-font: 'Plus Jakarta Sans', sans-serif;
            --app-purple: #431268;
            --app-purple-hover: #350c54;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: var(--app-font);
        }

        body {
            min-height: 100vh;
            background-color: var(--app-purple);
            background-image: url('{{ asset('images/halaman_log-in.jpg') }}');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .login-wrapper {
            width: 100%;
            max-width: 1200px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 48px;
        }

        /* Left Side Banner */
        .brand-section {
            flex: 1;
            max-width: 580px;
            color: #ffffff;
        }

        .brand-logo-row {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 50px;
        }

        .brand-icon-box {
            width: 48px;
            height: 48px;
            background: rgba(255, 255, 255, 0.16);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: #ffffff;
            backdrop-filter: blur(4px);
        }

        .brand-title {
            font-size: 32px;
            font-weight: 800;
            letter-spacing: -0.5px;
            color: #ffffff;
        }

        .brand-headline {
            font-size: 44px;
            font-weight: 800;
            line-height: 1.25;
            color: #ffffff;
            letter-spacing: -0.5px;
        }

        /* Right Side Login Card */
        .card-login {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 24px;
            padding: 44px 38px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
        }

        .card-top-icon {
            width: 56px;
            height: 56px;
            background-color: var(--app-purple);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
            color: #ffffff;
            font-size: 24px;
        }

        .card-title {
            font-size: 22px;
            font-weight: 800;
            color: #0f172a;
            text-align: center;
            margin-bottom: 4px;
        }

        .card-subtitle {
            font-size: 13px;
            color: #64748b;
            text-align: center;
            margin-bottom: 24px;
        }

        .card-prompt {
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            margin-bottom: 18px;
        }

        /* Input Group */
        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 7px;
        }

        .input-wrapper {
            display: flex;
            align-items: center;
            gap: 12px;
            height: 48px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            padding: 0 16px;
            background: #ffffff;
            transition: all 0.15s ease;
        }

        .input-wrapper:focus-within {
            border-color: var(--app-purple);
            box-shadow: 0 0 0 3px rgba(67, 18, 104, 0.12);
        }

        .input-wrapper > i {
            color: #94a3b8;
            font-size: 16px;
        }

        .input-wrapper input {
            flex: 1;
            min-width: 0;
            width: 100%;
            border: none;
            outline: none;
            background: transparent;
            font-size: 14px;
            color: #1e293b;
        }

        .password-toggle {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            min-width: 44px;
            min-height: 44px;
            margin-right: -10px;
            border: none;
            border-radius: 8px;
            background: transparent;
            color: #64748b;
            cursor: pointer;
            transition: color 0.15s ease, background-color 0.15s ease;
        }

        .password-toggle i {
            color: inherit;
            font-size: 16px;
        }

        .password-toggle:hover {
            color: var(--app-purple);
            background-color: #f8fafc;
        }

        .password-toggle:active {
            color: var(--app-purple-hover);
            background-color: #f1f5f9;
        }

        .password-toggle:focus-visible {
            outline: 2px solid var(--app-purple);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            .input-wrapper,
            .password-toggle,
            .btn-submit {
                transition: none;
            }
        }

        .input-wrapper input::placeholder {
            color: #94a3b8;
        }

        /* Remember Me */
        .remember-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 4px 0 14px;
        }

        .remember-row input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: var(--app-purple);
            border-radius: 4px;
            cursor: pointer;
            margin: 0;
        }

        .remember-row label {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 13px;
            font-weight: 500;
            color: #64748b;
            cursor: pointer;
            user-select: none;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            height: 48px;
            background-color: var(--app-purple);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            margin-top: 10px;
            transition: background-color 0.15s ease, transform 0.05s ease;
        }

        .btn-submit:hover {
            background-color: var(--app-purple-hover);
        }

        .btn-submit:active {
            transform: scale(0.99);
        }

        /* Footnote */
        .card-footer-note {
            font-size: 12px;
            color: #94a3b8;
            text-align: center;
            margin-top: 22px;
            line-height: 1.5;
        }

        /* Alerts */
        .alert-error {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            padding: 10px 14px;
            border-radius: 8px;
            font-size: 12px;
            margin-bottom: 16px;
            line-height: 1.4;
        }

        /* Responsive */
        @media (max-width: 991px) {
            .login-wrapper {
                flex-direction: column;
                justify-content: center;
                gap: 32px;
            }

            .brand-section {
                text-align: center;
                max-width: 100%;
            }

            .brand-logo-row {
                justify-content: center;
                margin-bottom: 20px;
            }

            .brand-headline {
                font-size: 28px;
            }

            .card-login {
                padding: 32px 24px;
            }
        }
    </style>
</head>

<body>
    <div class="login-wrapper">
        <!-- Left Banner -->
        <div class="brand-section">
            <div class="brand-logo-row">
                <div class="brand-icon-box">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <h1 class="brand-title">Alwatesi Presensi</h1>
            </div>
            <p class="brand-headline">
                Presensi Digital<br>
                mencatat kehadiran siswa<br>
                lebih mudah dan teratur.
            </p>
        </div>

        <!-- Right Card -->
        <div class="card-login">
            <div class="card-top-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </div>
            <h2 class="card-title">Selamat Datang</h2>
            <p class="card-subtitle">Masuk ke akun Anda</p>

            <p class="card-prompt">Masukkan nama dan password untuk melanjutkan</p>

            @if (session('error'))
                <div class="alert-error">
                    <i class="fa-solid fa-circle-exclamation me-1"></i> {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert-error">
                    @foreach ($errors->all() as $err)
                        <div><i class="fa-solid fa-circle-exclamation me-1"></i> {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST">
                @csrf

                <x-input
                    variant="login"
                    name="username"
                    label="Username / NUPTK"
                    icon="fa-regular fa-user"
                    placeholder="budi.hartono"
                    :value="old('username')"
                    autocomplete="username"
                    required
                    autofocus
                />

                <x-input
                    variant="login"
                    type="password"
                    name="password"
                    label="Password"
                    icon="fa-solid fa-lock"
                    placeholder="••••••••••••"
                    autocomplete="current-password"
                    :toggle-password="true"
                    required
                />

                {{-- Opsi Remember Me agar sesi login tetap tersimpan --}}
                <div class="remember-row">
                    <input type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                    <label for="remember">Ingat saya</label>
                </div>

                <button type="submit" class="btn-submit">
                    Masuk
                </button>
            </form>

            <p class="card-footer-note">
                Sistem akan otomatis mengarahkan sesuai peran Anda
            </p>
        </div>
    </div>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.passwordToggle);
                if (!input) {
                    return;
                }

                const showPassword = input.type === 'password';
                input.type = showPassword ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(showPassword));
                button.setAttribute('aria-label', showPassword ? 'Sembunyikan password' : 'Tampilkan password');

                const icon = button.querySelector('i');
                if (icon) {
                    icon.classList.toggle('fa-eye', !showPassword);
                    icon.classList.toggle('fa-eye-slash', showPassword);
                }
            });
        });
    </script>
</body>

</html>

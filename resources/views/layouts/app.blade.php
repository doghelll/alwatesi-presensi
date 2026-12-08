<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>{{ $title ? $title . ' — ' : '' }}Presensi Digital</title>

    <!-- Plus Jakarta Sans Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CDN Tabler CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.5.1/dist/css/tabler.min.css">

    <!-- CDN Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- CDN jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- CDN DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/2.0.0/css/dataTables.dataTables.min.css" />

    <style>
        :root {
            --app-font-family: 'Plus Jakarta Sans', sans-serif;
            --app-purple: #431268;
            --app-purple-dark: #350c54;
            --app-purple-light: #5b218c;
            --app-purple-soft: #f4ecf9;
            --app-bg: #f8f9fd;
            --app-card-border: #edf0f5;
            --app-text-main: #1e293b;
            --app-text-muted: #64748b;

            /* Status Kehadiran PRD */
            --status-hadir: #22c55e;
            --status-sakit: #3b82f6;
            --status-izin: #f59e0b;
            --status-dispen: #14b8a6;
            --status-alpha: #ef4444;
        }

        body {
            font-family: var(--app-font-family);
            background-color: var(--app-bg);
            color: var(--app-text-main);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .page-title {
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
        }

        /* Buttons */
        .btn-primary, .btn-app-purple {
            background-color: var(--app-purple) !important;
            border-color: var(--app-purple) !important;
            color: #ffffff !important;
            font-weight: 600;
            border-radius: 8px;
            padding: 8px 18px;
            transition: all 0.15s ease-in-out;
        }

        .btn-primary:hover, .btn-app-purple:hover {
            background-color: var(--app-purple-dark) !important;
            border-color: var(--app-purple-dark) !important;
            color: #ffffff !important;
        }

        .btn-outline-purple {
            background-color: transparent !important;
            border: 1.5px solid var(--app-purple) !important;
            color: var(--app-purple) !important;
            font-weight: 600;
            border-radius: 8px;
            padding: 8px 18px;
        }

        .btn-outline-purple:hover {
            background-color: var(--app-purple) !important;
            color: #ffffff !important;
        }

        .btn-outline-danger-soft {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            font-weight: 600;
            border-radius: 8px;
        }

        .btn-outline-danger-soft:hover {
            background: #dc2626;
            color: #fff;
        }

        .btn-export-pdf {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            font-weight: 600;
            border-radius: 8px;
        }

        .btn-export-pdf:hover {
            background: #dc2626;
            color: #fff;
        }

        .btn-export-xls {
            background: #22c55e;
            border: 1px solid #22c55e;
            color: #fff;
            font-weight: 600;
            border-radius: 8px;
        }

        .btn-export-xls:hover {
            background: #16a34a;
            color: #fff;
        }

        .btn-status-pill {
            background-color: #ffffff;
            border: 1.5px solid #e2e8f0;
            color: #64748b;
            font-size: 13px;
            font-weight: 500;
            padding: 6px 18px;
            border-radius: 8px;
            transition: all 0.15s ease-in-out;
            outline: none !important;
        }

        .btn-status-pill:hover {
            background-color: #f8fafc;
            border-color: #cbd5e1;
            color: #334155;
        }

        .btn-status-pill.active-hadir {
            background-color: #f0fdf4 !important;
            border-color: #22c55e !important;
            color: #16a34a !important;
            font-weight: 700 !important;
        }

        .btn-status-pill.active-sakit {
            background-color: #eff6ff !important;
            border-color: #3b82f6 !important;
            color: #2563eb !important;
            font-weight: 700 !important;
        }

        .btn-status-pill.active-izin {
            background-color: #fffbeb !important;
            border-color: #f59e0b !important;
            color: #d97706 !important;
            font-weight: 700 !important;
        }

        .btn-status-pill.active-dispen {
            background-color: #f0fdfa !important;
            border-color: #14b8a6 !important;
            color: #0d9488 !important;
            font-weight: 700 !important;
        }

        .btn-status-pill.active-alpha {
            background-color: #fef2f2 !important;
            border-color: #ef4444 !important;
            color: #dc2626 !important;
            font-weight: 700 !important;
        }

        /* Cards */
        .card {
            background-color: #ffffff;
            border: 1px solid var(--app-card-border);
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
            transition: all 0.2s ease;
        }

        .app-th {
            background-color: #f8fafc;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
        }

        .dm-th {
            background-color: #f8fafc;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #64748b;
        }

        .card-header {
            background-color: transparent;
            border-bottom: 1px solid var(--app-card-border);
            padding: 18px 24px;
        }

        .card-body {
            padding: 24px;
        }

        /* Forms */
        .form-control, .form-select {
            border-radius: 8px;
            border-color: #e2e8f0;
            font-size: 14px;
            padding: 9px 14px;
        }

        .form-control:focus, .form-select:focus {
            border-color: var(--app-purple-light);
            box-shadow: 0 0 0 3px rgba(91, 33, 140, 0.15);
        }

        /* Status Badges */
        .badge-status {
            font-size: 12px;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge-hadir {
            background-color: #f0fdf4;
            color: #16a34a;
            border: 1px solid #bbf7d0;
        }

        .badge-sakit {
            background-color: #eff6ff;
            color: #2563eb;
            border: 1px solid #bfdbfe;
        }

        .badge-izin {
            background-color: #fffbeb;
            color: #d97706;
            border: 1px solid #fde68a;
        }

        .badge-dispen {
            background-color: #f0fdfa;
            color: #0d9488;
            border: 1px solid #99f6e4;
        }

        .badge-alpha {
            background-color: #fef2f2;
            color: #dc2626;
            border: 1px solid #fecaca;
        }

        /* KPI Metrik Cards */
        .stat-card {
            border-radius: 14px;
            background: #ffffff;
            border: 1px solid var(--app-card-border);
            padding: 20px 22px;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            bottom: 0;
            width: 5px;
        }

        .stat-card.stat-hadir::before { background-color: var(--status-hadir); }
        .stat-card.stat-sakit::before { background-color: var(--status-sakit); }
        .stat-card.stat-izin::before { background-color: var(--status-izin); }
        .stat-card.stat-dispen::before { background-color: var(--status-dispen); }
        .stat-card.stat-alpha::before { background-color: var(--status-alpha); }
        .stat-card.stat-pending::before { background-color: #64748b; }

        .stat-value {
            font-size: 32px;
            font-weight: 800;
            line-height: 1.1;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--app-text-muted);
        }

        /* Sub-navbar contextual bar (Jadwal/Detail info bar) */
        .context-bar {
            background-color: #ffffff;
            border-bottom: 1px solid #e5e7eb;
            padding: 12px 24px;
        }

        .password-input-group {
            align-items: center;
            gap: 12px;
            height: 48px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            padding: 0 16px;
            background: #ffffff;
            transition: all 0.15s ease;
        }

        .password-input-group:focus-within {
            border-color: var(--app-purple);
            box-shadow: 0 0 0 3px rgba(67, 18, 104, 0.12);
        }

        .password-input-group.is-invalid,
        .password-input-group.is-invalid:focus-within {
            border-color: var(--tblr-danger);
        }

        .password-input-group .form-control {
            flex: 1;
            min-width: 0;
            width: 100%;
            padding: 0;
            border: 0;
            border-radius: 0;
            outline: 0;
            background: transparent;
            background-image: none;
            box-shadow: none;
            font-size: 14px;
            color: #1e293b;
        }

        .password-input-group .form-control:focus {
            border: 0;
            box-shadow: none;
        }

        .password-input-group .password-toggle {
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

        .password-input-group .password-toggle i {
            color: inherit;
            font-size: 16px;
        }

        .password-input-group .password-toggle:hover {
            color: var(--app-purple);
            background-color: #f8fafc;
        }

        .password-input-group .password-toggle:active {
            color: var(--app-purple-dark);
            background-color: #f1f5f9;
        }

        .password-input-group .password-toggle:focus-visible {
            outline: 2px solid var(--app-purple);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            .password-input-group .password-toggle {
                transition: none;
            }
        }
    </style>
    @stack('styles')
</head>

<body>
    <div class="page">
        <x-navbar />

        @yield('context-bar')

        <div class="page-wrapper flex-grow-1">
            <div class="page-body py-4">
                <div class="container-xl">
                    <x-alert />
                    @yield('content')
                </div>
            </div>
            <x-footer />
        </div>
    </div>

    <!-- CDN Tabler JS -->
    <script src="https://cdn.jsdelivr.net/npm/@tabler/core@1.5.1/dist/js/tabler.min.js"></script>
    <script>
        if (typeof window.bootstrap === 'undefined' && typeof window.tabler !== 'undefined') {
            window.bootstrap = window.tabler.bootstrap || window.tabler;
        }
    </script>

    <!-- CDN DataTables -->
    <script src="https://cdn.datatables.net/2.0.0/js/dataTables.min.js"></script>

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

    @stack('scripts')
</body>

</html>

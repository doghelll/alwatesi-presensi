<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sesi Berakhir - Alwatesi Presensi</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@1.5.1/dist/css/tabler.min.css">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8fafc;
        }
        .error-card {
            max-width: 480px;
            text-align: center;
            padding: 40px 30px;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.05);
        }
        .btn-primary {
            background-color: #431268 !important;
            border-color: #431268 !important;
            color: #ffffff !important;
            font-weight: 600;
            border-radius: 8px;
        }
    </style>
</head>

<body>
    <div class="error-card">
        <div class="empty-header display-4 fw-bold text-purple" style="color: #57228a;">419</div>
        <h2 class="empty-title mt-2 fw-bold">Sesi Anda Telah Berakhir</h2>
        <p class="empty-subtitle text-secondary mt-2">
            Halaman ini telah kedaluwarsa karena tidak ada aktivitas selama beberapa saat. Silakan masuk kembali untuk melanjutkan.
        </p>
        <div class="empty-action mt-4">
            <x-button :href="route('login')" class="px-4 py-2">Masuk Kembali</x-button>
        </div>
    </div>
</body>

</html>

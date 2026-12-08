<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Laporan Kehadiran Murid</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #0f172a;
            margin: 24px;
        }
        .title {
            font-size: 16px;
            font-weight: bold;
            color: #431268;
            margin-bottom: 4px;
        }
        .subtitle {
            font-size: 11px;
            font-weight: bold;
            margin-bottom: 2px;
        }
        .meta {
            font-size: 9px;
            color: #64748b;
            margin-bottom: 10px;
        }
        .summary {
            font-size: 9px;
            margin-bottom: 16px;
            padding: 8px 10px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        th {
            background-color: #f8fafc;
            color: #64748b;
            font-size: 8px;
            text-transform: uppercase;
            text-align: left;
            padding: 6px 8px;
            border-bottom: 1px solid #cbd5e1;
        }
        th.num, td.num {
            text-align: right;
        }
        td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9px;
        }
        td.name {
            font-weight: bold;
        }
        .empty {
            color: #64748b;
            text-align: center;
            padding: 16px;
        }
        .footer {
            margin-top: 16px;
            font-size: 8px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="title">Laporan Kehadiran Murid</div>
    <div class="subtitle">{{ $hasil['judul'] }}</div>
    <div class="meta">Periode: {{ $hasil['periodeLabel'] }} &bull; {{ $hasil['hariEfektif'] }} hari efektif</div>

    @php($r = $hasil['ringkasan'])
    <div class="summary">
        {{ $r['murid'] }} murid &bull; {{ $r['pertemuan'] }} pertemuan &bull;
        rata-rata hadir {{ \App\Services\LaporanKehadiran::formatPersen($r['persen']) }} &bull;
        Sakit {{ $r['sakit'] }} &bull; Dispen {{ $r['dispen'] }} &bull; Izin {{ $r['izin'] }} &bull; Alpha {{ $r['alpha'] }}
    </div>

    <table>
        <thead>
            <tr>
                <th>NIS</th>
                <th>Nama Murid</th>
                <th class="num">Hadir</th>
                <th class="num">Sakit</th>
                <th class="num">Dispen</th>
                <th class="num">Izin</th>
                <th class="num">Alpha</th>
                <th class="num">Persen</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($hasil['rows'] as $row)
                <tr>
                    <td>{{ $row['nis'] }}</td>
                    <td class="name">{{ $row['nama'] }}</td>
                    <td class="num">{{ $row['hadir'] }}</td>
                    <td class="num">{{ $row['sakit'] }}</td>
                    <td class="num">{{ $row['dispen'] }}</td>
                    <td class="num">{{ $row['izin'] }}</td>
                    <td class="num">{{ $row['alpha'] }}</td>
                    <td class="num name">{{ \App\Services\LaporanKehadiran::formatPersen($row['persen']) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty">Tidak ada data absensi pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Data laporan bersifat rahasia dan hanya untuk kepentingan sekolah. Dicetak {{ now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>

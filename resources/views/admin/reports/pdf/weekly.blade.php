<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Weekly Attendance Report</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 16px;
        }
        .header h1 {
            font-size: 18px;
            margin: 0;
            color: #1a1a1a;
        }
        .header p {
            margin: 4px 0;
            color: #555;
        }
        .info-grid {
            display: table;
            width: 100%;
            margin-bottom: 12px;
        }
        .info-row {
            display: table-row;
        }
        .info-label {
            display: table-cell;
            width: 100px;
            font-weight: bold;
            padding: 3px 0;
        }
        .info-value {
            display: table-cell;
            padding: 3px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 4px;
            text-align: center;
            font-size: 9px;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        td.name-col {
            text-align: left;
        }
        .status-badge {
            display: inline-block;
            padding: 1px 5px;
            border-radius: 10px;
            font-size: 8px;
            font-weight: bold;
            white-space: nowrap;
        }
        .status-hadir { background: #d4edda; color: #155724; }
        .status-telat { background: #fff3cd; color: #856404; }
        .status-sakit { background: #cce5ff; color: #004085; }
        .status-izin { background: #e2d9f3; color: #5a32a3; }
        .status-alpa { background: #f8d7da; color: #721c24; }
        .total-cell {
            text-align: left;
            font-size: 8px;
            line-height: 1.4;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $schoolName }}</h1>
        <h2>Weekly Attendance Report</h2>
        <p>{{ $startDate }} - {{ $endDate }}</p>
    </div>

    <div class="info-grid">
        <div class="info-row">
            <span class="info-label">Kelas</span>
            <span class="info-value">{{ $className ?? 'Semua Kelas' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Jadwal Presensi</span>
            <span class="info-value">{{ $scheduleName ?? 'Semua Jadwal' }}</span>
        </div>
        <div class="info-row">
            <span class="info-label">Total Siswa</span>
            <span class="info-value">{{ $totalStudents ?? count($rows) }}</span>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th style="width: 30px;">No</th>
                <th style="width: 100px;" class="name-col">Nama</th>
                <th style="width: 55px;">Senin</th>
                <th style="width: 55px;">Selasa</th>
                <th style="width: 55px;">Rabu</th>
                <th style="width: 55px;">Kamis</th>
                <th style="width: 55px;">Jumat</th>
                <th style="width: 55px;">Sabtu</th>
                <th style="width: 55px;">Minggu</th>
                <th style="width: 120px;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td>{{ $row['no'] ?? $loop->iteration }}</td>
                    <td class="name-col">{{ $row['name'] ?? '-' }}</td>
                    @php
                        $dayKeys = ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'];
                    @endphp
                    @foreach ($dayKeys as $key)
                        <td>
                            @php
                                $status = $row[$key] ?? '-';
                                $statusClass = match($status) {
                                    'Hadir' => 'status-hadir',
                                    'Telat' => 'status-telat',
                                    'Sakit' => 'status-sakit',
                                    'Izin' => 'status-izin',
                                    'Alpa' => 'status-alpa',
                                    default => ''
                                };
                            @endphp
                            @if($status !== '-')
                                <span class="status-badge {{ $statusClass }}">{{ $status }}</span>
                            @else
                                -
                            @endif
                        </td>
                    @endforeach
<td class="total-cell" style="font-family: monospace;">
                            @php
                                $totals = $row['total'] ?? [];
                            @endphp
                            H:{{ $totals['hadir'] ?? 0 }} T:{{ $totals['terlambat'] ?? 0 }} S:{{ $totals['sakit'] ?? 0 }} I:{{ $totals['izin'] ?? 0 }} A:{{ $totals['alpa'] ?? 0 }}
                        </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 16px; text-align: right; font-size: 8px; color: #999;">
        Dicetak pada {{ date('d F Y H:i') }}
    </div>
</body>
</html>
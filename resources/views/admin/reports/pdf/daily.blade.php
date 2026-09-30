<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daily Attendance Report</title>
    <style>
        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
        }
        .header h1 {
            font-size: 20px;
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
            margin-bottom: 16px;
        }
        .info-row {
            display: table-row;
        }
        .info-label {
            display: table-cell;
            width: 120px;
            font-weight: bold;
            padding: 4px 0;
        }
        .info-value {
            display: table-cell;
            padding: 4px 0;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f5f5f5;
            font-weight: bold;
        }
        .text-center {
            text-align: center;
        }
        .status-badge {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: bold;
        }
        .status-hadir { background: #d4edda; color: #155724; }
        .status-telat { background: #fff3cd; color: #856404; }
        .status-sakit { background: #cce5ff; color: #004085; }
        .status-izin { background: #e2d9f3; color: #5a32a3; }
        .status-alpa { background: #f8d7da; color: #721c24; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $schoolName }}</h1>
        <h2>Daily Attendance Report</h2>
        <p>{{ $reportDate }}</p>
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
                <th class="text-center" style="width: 50px;">No</th>
                <th style="width: 200px;">Nama</th>
                <th style="width: 120px;">Jam Masuk</th>
                <th style="width: 100px;">Status</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $row)
                <tr>
                    <td class="text-center">{{ $row['no'] ?? $loop->iteration }}</td>
                    <td>{{ $row['name'] ?? '-' }}</td>
                    <td class="text-center">{{ $row['check_in_time'] ? date('H:i', strtotime($row['check_in_time'])) : '-' }}</td>
                    <td class="text-center">
                        @php
                            $status = $row['status'] ?? '-';
                            $statusClass = match($status) {
                                'Hadir' => 'status-hadir',
                                'Telat' => 'status-telat',
                                'Sakit' => 'status-sakit',
                                'Izin' => 'status-izin',
                                'Alpa' => 'status-alpa',
                                default => ''
                            };
                        @endphp
                        <span class="status-badge {{ $statusClass }}">{{ $status }}</span>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div style="margin-top: 20px; text-align: right; font-size: 10px; color: #999;">
        Dicetak pada {{ date('d F Y H:i') }}
    </div>
</body>
</html>
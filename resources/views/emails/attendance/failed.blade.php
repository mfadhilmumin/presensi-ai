<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Presensi Gagal</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; line-height: 1.6; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #dc2626; color: #fff; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { padding: 20px; background: #fef2f2; border-radius: 0 0 8px 8px; }
        .footer { text-align: center; padding: 10px; font-size: 12px; color: #6b7280; }
        .info-row { padding: 8px 0; border-bottom: 1px solid #fecaca; }
        .label { font-weight: bold; color: #374151; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>MAN 3 Bone</h1>
        <p>Notifikasi Presensi Gagal</p>
    </div>
    <div class="content">
        <p>Yth. <strong>{{ $parentName }}</strong>,</p>
        <p>Dengan ini kami informasikan bahwa presensi untuk:</p>

        <div class="info-row"><span class="label">Nama Siswa:</span> {{ $student->user->name ?? '-' }}</div>
        <div class="info-row"><span class="label">Kelas:</span> {{ $student->class?->name ?? '-' }}</div>
        <div class="info-row"><span class="label">NIS:</span> {{ $student->nis ?? '-' }}</div>

        <p><strong>Alasan:</strong> {{ $emailLog->error_message ?? 'Proses verifikasi gagal.' }}</p>
        <p>Silakan hubungi admin sekolah untuk penyelesaian.</p>
        <p>Terima kasih.</p>
    </div>
    <div class="footer">
        <p>Sistem Presensi AI - MAN 3 Bone</p>
    </div>
</div>
</body>
</html>
# 📸 Presensi AI — Sistem Monitoring Absensi Face Recognition & Liveness Location

> Sistem absensi sekolah modern yang memvalidasi kehadiran menggunakan **pengenalan wajah (*Face Recognition*)** dan **verifikasi lokasi aktif (*Liveness Location*)** untuk mencegah kecurangan titip absen.

## 🎯 Latar Belakang Masalah
Absensi manual maupun absensi berbasis formulir daring rentan terhadap titip absen, pemalsuan lokasi, dan rekapitulasi data yang lambat bagi pihak sekolah.

## 💡 Solusi & Hak Akses Pengguna
Sistem ini dirancang dengan **3 peran pengguna utama**:
- **👨‍🎓 Siswa:** Melakukan presensi harian melalui kamera (*face recognition*) dan verifikasi titik lokasi langsung (*liveness location*), serta memantau riwayat kehadiran pribadi.
- **👩‍🏫 Guru:** Memantau status kehadiran siswa secara *real-time* dan meninjau laporan absensi kelas.
- **🛡️ Admin:** Mengelola data master (siswa, guru, kelas, jadwal), pengaturan radius lokasi, serta rekapitulasi laporan kehadiran menyeluruh.

## 🛠️ Teknologi yang Digunakan
- **Web App & Backend:** PHP, Laravel, Blade, JavaScript
- **AI Service:** Python (*Face Recognition* & *Liveness Verification*)
- **Database:** MySQL / SQLite

## 📸 Tampilan Aplikasi
*(Tarik atau tempel file screenshot antarmuka aplikasi Anda ke baris ini saat mengedit)*

## ⚙️ Instalasi Lokal
```bash
git clone [https://github.com/mfadhilmumin/presensi-ai.git](https://github.com/mfadhilmumin/presensi-ai.git)
cd presensi-ai
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve

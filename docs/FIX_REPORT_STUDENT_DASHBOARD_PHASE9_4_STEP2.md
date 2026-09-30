# Laporan Perbaikan — Student Dashboard Data (Phase 9.4 Step 2)

**Tanggal:** 2026-09-22  
**Scope:** Dashboard siswa — profil, status terakhir, status presensi  
**Perubahan kode:** Ya (3 file)  
**Tidak diubah:** Face recognition, AI service, Admin dashboard, Admin management, Database migration

---

## Ringkasan Hasil

| Komponen | Hasil |
|----------|-------|
| `npm run build` | ✅ Success — 77 modules, 231.94 kB JS, 46.72 kB CSS |
| `php artisan test` | ✅ 193 tests passed (1108 assertions), 8.64s |

---

## File yang Berubah

### 1. `app/Http/Resources/Api/V1/UserResource.php` (2 baris)

**Alasan:** Dua syntax error fatal pada method call yang menggunakan format PHP yang salah.

| Baris | Sebelum | Sesudah |
|-------|---------|---------|
| 28 | `$last->get-status-label()` | `$last->getStatusLabel()` |
| 37 | `$today->get-status-label()` | `$today->getStatusLabel()` |

**Penjelasan:**
- PHP menginterpretasikan `$last->get-status-label()` sebagai `($last->get) - label()` — pengurangan antara method `get` dan pemanggilan fungsi global `label()` yang tidak ada → fatal error
- Method yang benar didefinisikan di `AttendanceRecord.php:95`: `public function getStatusLabel(): string`
- Bug ini menyebabkan API `/login` dan `/me` crash setiap siswa memiliki attendance records, membuat seluruh data dashboard tidak bisa dimuat

**Dampak perbaikan:**
- `last_attendance` (presensi terakhir) kini terisi dengan benar termasuk `status_label`
- `today_attendance` (status presensi hari ini) kini terisi dengan benar termasuk `status_label`
- `class` (kelas siswa) kini terisi dengan benar karena tidak ada fatal error yang mencegah serialisasi

---

### 2. `resources/js/pages/DashboardPage.js` (perubahan struktural)

**Alasan:** DashboardPage tidak memanggil API apapun — hanya membaca data dari localStorage yang di-set sekali saat login. Data menjadi stale setelah presensi.

**Perubahan:**
1. Menambahkan `import apiClient from '../api/client.js';`
2. `renderDashboardPage` berubah dari `function` menjadi `async function`
3. Menambahkan `apiClient.get('/me')` sebelum render konten — mengambil data segar dari backend
4. Jika API gagal, fallback ke data localStorage (mekanisme graceful degradation)

**Alur baru:**
```
renderDashboardPage()
├── Check authentication (same)
├── Get user from localStorage (same)
├── GET /api/v1/me → fresh student data (NEW)
│   ├── Success → use API data for student object
│   └── Fail → fallback to localStorage data
├── Render dashboard (same)
└── Attach handlers (same)
```

**Dampak perbaikan:**
- Kelas siswa selalu mengambil data terbaru dari database
- Presensi terakhir selalu mengambil data terbaru dari database
- Status presensi hari ini selalu mengambil data terbaru dari database
- Jika API tidak tersedia, dashboard tetap bisa menampilkan data dari localStorage

---

### 3. `resources/js/router.js` (1 baris)

**Alasan:** `renderDashboardPage` sekarang async, tapi router memanggil handler tanpa await. Perlu handle Promise yang dikembalikan.

**Perubahan di baris 51:**
```js
// Sebelum:
route.handler({ path, params, hash });

// Sesudah:
const result = route.handler({ path, params, hash });
if (result && typeof result.then === 'function') {
    result.catch(() => {});
}
```

**Penjelasan:**
- Handler sync tetap berfungsi normal (return value undefined, bukan Promise)
- Handler async mengembalikan Promise — ditangkap untuk mencegah unhandled promise rejection
- Handler async tetap berjalan walau tidak di-await: loading state tampil dulu, lalu konten diperbarui saat API response datang

---

## Verifikasi Masalah yang Dilaporkan (Audit Phase 9.4 Step 1)

| Masalah | Status setelah perbaikan |
|---------|--------------------------|
| Kelas siswa tampil "-" | ✅ Diperbaiki — UserResource kini serialisasi class dengan benar (tidak ada fatal error). DashboardPage juga mengambil data fresh dari API |
| Presensi terakhir "Belum ada data" | ✅ Diperbaiki — `getStatusLabel()` kini benar, `last_attendance` terisi. DashboardPage mengambil data fresh dari `/me` |
| Status presensi "Belum Presensi" | ✅ Diperbaiki — `getStatusLabel()` kini benar, `today_attendance` terisi. DashboardPage mengambil data fresh dari `/me` |

---

## Hasil Testing

### Frontend Build
```
vite v6.4.3 building for production...
✓ 77 modules transformed.
public/build/manifest.json            0.27 kB │ gzip: 0.15 kB
public/build/assets/app-B13DKiWp.css  46.72 kB │ gzip: 10.35 kB
public/build/assets/app-DSN3BMZX.js   231.94 kB │ gzip: 41.55 kB
✓ built in 977ms
```

### Backend Tests
```
Tests:    193 passed (1108 assertions)
Duration: 8.64s
```

Semua test lulus, termasuk test yang relevan:
- `AuthTest::login success with email` ✅
- `AuthTest::login success with nis` ✅
- `AuthTest::me success` ✅
- `StudentAttendanceHistoryTest` (semua 8 test) ✅
- `StudentAttendanceRequestTest` (semua 8 test) ✅
- `StudentManagementTest` (semua test) ✅
- `AttendanceMonitoringTest` (semua test) ✅
- `FaceEnrollmentTest` (semua test) ✅
- `ReportTest` (semua test) ✅
- Dan 160+ test lainnya ✅

---

## Catatan Penting

1. **Tidak mengubah flow absensi** — Proses check-in/check-out tetap sama
2. **Tidak membuat tabel baru** — Semua data dari existing API
3. **Tidak mengubah sistem face recognition/AI** — Hanya memperbaiki data serialization dan API fetching
4. **Tidak mengubah database/migration** — Tidak ada perubahan schema
5. **Fallback tetap tersedia** — Jika `/me` gagal, DashboardPage tetap menggunakan localStorage data

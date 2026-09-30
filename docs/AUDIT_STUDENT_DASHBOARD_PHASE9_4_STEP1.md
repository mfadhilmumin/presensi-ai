# AUDIT LAPORAN — Student Dashboard
## Phase 9.4 Step 1

**Tanggal:** 2026-09-22  
**Tujuan:** Audit sumber data dashboard siswa  
**Status:** Audit hanya (tidak ada perubahan kode)

---

## 1. Ringkasan Eksekutif

Dashboard siswa (`/dashboard`) memiliki 3 masalah utama yang saling terkait:
1. Kelas siswa tampil "-"
2. Presensi terakhir tampil "Belum ada data" padahal sudah presensi
3. Status presensi hari ini tampil "Belum Presensi" padahal sudah presensi

Root cause: Kombinasi bug di backend (`UserResource.php`) dan arsitektur frontend (DashboardPage tidak memanggil API).

---

## 2. Arsitektur Aliran Data Dashboard Siswa

```
┌─────────────┐     POST /api/v1/login      ┌──────────────────────┐
│  LoginPage   │ ───────────────────────────► │  AuthController      │
│  (Frontend)  │ ◄───────────────────────────  │  (Backend)           │
└─────────────┘     { token, user }           └──────────┬───────────┘
                                                         │
                                                         │ UserResource
                                                         │ (serialize)
                                                         ▼
                                               { student: { class, ...
                                                last_attendance, ...
                                                today_attendance } }
                                                         │
                                                         ▼
┌─────────────────────────────────────────────────────────────────────┐
│  localStorage: auth_user = { token, user }                          │
└─────────────────────────────────────────────────────────────────────┘
                         │
                         │ getUser()
                         ▼
┌─────────────────────────────────────────────────────────────────────┐
│  DashboardPage.js                                                 │
│  - Read getUser().student.class.name  → "Kelas"                    │
│  - Read getUser().student.last_attendance → "Presensi Terakhir"    │
│  - Read getUser().student.today_attendance → "Status Presensi"     │
│  ★ TIDAK ADA API CALL ★                                           │
└─────────────────────────────────────────────────────────────────────┘
```

---

## 3. Jawaban Pertanyaan Audit

### Q1: Endpoint API apa yang dipanggil DashboardPage?

**Jawaban: TIDAK ADA endpoint API yang dipanggil.**

`DashboardPage.js` **tidak mengimpor** `apiClient` dan **tidak memanggil** endpoint API manapun. Seluruh data diambil dari `getUser()` yang membaca dari `localStorage` (kunci `auth_user`).

File: `resources/js/pages/DashboardPage.js`
- Line 1: `import { getUser, logout, isAuthenticated } from '../auth/auth.js';`
- **Tidak ada** `import apiClient from '../api/client.js';`
- **Tidak ada** `apiClient.get(...)` atau `fetch(...)` dalam file.

Data mengalir dari 2 sumber:
| Sumber | Endpoint | Kapan |
|--------|----------|-------|
| `AuthController::login()` | `POST /api/v1/login` | Saat login |
| `AuthController::me()` | `GET /api/v1/me` | Tidak dipanggil oleh DashboardPage |

Kedua endpoint mengembalikan `UserResource` yang mencakup `student.class`, `student.last_attendance`, dan `student.today_attendance`.

**Catatan penting:** `routes/api.php` **tidak memiliki** endpoint `/api/v1/student/dashboard`. Satu-satunya dashboard endpoint adalah `/api/v1/admin/dashboard` (untuk admin).

---

### Q2: Data apa saja yang dikembalikan API?

Endpoint yang relevan (untuk data dashboard siswa) adalah `POST /api/v1/login` dan `GET /api/v1/me`. Keduanya mengembalikan `UserResource`.

**Struktur data `UserResource`** (`app/Http/Resources/Api/V1/UserResource.php`):

```
user (UserResource)
├── id
├── name
├── email
├── role
└── student (object, jika relation loaded)
    ├── id
    ├── nis
    ├── nisn
    ├── class_id
    ├── status
    ├── class (object, jika relation loaded)
    │   ├── id
    │   ├── name        ← DIGUNAKAN DashboardPage (student.class.name)
    │   ├── grade
    │   ├── major
    │   └── academic_year
    ├── last_attendance (object, jika ada record)
    │   ├── id
    │   ├── attendance_date
    │   ├── check_in_at
    │   ├── status
    │   └── status_label
    └── today_attendance (object, jika ada hari ini)
        ├── status
        └── status_label
```

**Data yang digunakan DashboardPage:**
| Field di DashboardPage | Sumber di UserResource | Default jika null |
|------------------------|------------------------|-------------------|
| `studentName` | `user.student.user.name` | `'Siswa'` |
| `className` | `user.student.class.name` | `'-'` |
| `lastAttendanceText` | `user.student.last_attendance` | `'Belum ada data'` |
| `attendanceStatusText` | `user.student.today_attendance` | `'Belum Presensi'` |

---

### Q3: Mengapa kelas siswa menjadi "-"?

**Lokasi kode yang bertanggung jawab:**

Frontend: `resources/js/pages/DashboardPage.js:112`
```js
const className = student?.class?.name || '-';
```

Backend (sumber data): `app/Http/Resources/Api/V1/UserResource.php:47`
```php
'class' => $student->relationLoaded('class') && $student->class ? [
    'id' => $student->class->id,
    'name' => $student->class->name,
    ...
] : null,
```

**Penyebab utama:**

`Student` memiliki relasi `class()` (`app/Models/Student.php:39`):
```php
public function class(): BelongsTo
{
    return $this->belongsTo(ClassModel::class, 'class_id');
}
```

`AuthController::login()` (line 110) dan `AuthController::me()` (line 132) memuat relasi:
```php
$user->load(['student.class', 'student.attendanceRecords' => ...]);
```

**Kemungkinan penyebab `class` menjadi null:**

1. **Bug `get-status-label()` (PRIMARY):** Baris 28 dan 37 di `UserResource.php` mengandung `$last->get-status-label()` dan `$today->get-status-label()`. Ini adalah **syntax error PHP** (dievaluasi sebagai `($last->get) - label()` yang akan fatal error karena fungsi `label()` tidak ada). Ketika error ini terjadi di dalam closure `whenLoaded('student', ...)`, seluruh serialisasi `UserResource` gagal, mengakibatkan respons API error 500. Siswa tidak bisa login sama sekali, ATAU jika ada mekanisme error handling, data `student` dalam respons tidak lengkap (termasuk `class`).

2. **Student tanpa kelas:** Jika student tidak memiliki `class_id` (null), `$student->class` akan null dan `'class'` di UserResource menjadi `null`.

3. **Stale data:** Jika class student diubah setelah login, perubahan tidak tercermin di localStorage karena DashboardPage tidak memanggil API refresh.

**Kesimpulan:** Akar masalah utama adalah bug `get-status-label()` yang mencegah UserResource diserialisasi dengan benar. Siswa yang pernah presensi tidak akan bisa login. Siswa yang belum pernah presensi mungkin bisa login, tapi jika `relationLoaded('class')` gagal karena alasan tertentu, class akan null → tampil "-".

---

### Q4: Mengapa data presensi terakhir tidak muncul?

**Lokasi kode yang bertanggung jawab:**

Frontend: `resources/js/pages/DashboardPage.js:116-126`
```js
const lastAttendance = student?.last_attendance;
let lastAttendanceText = 'Belum ada data';
if (lastAttendance && lastAttendance.check_in_at) { ... }
else if (lastAttendance && lastAttendance.attendance_date) { ... }
// Jika lastAttendance null → "Belum ada data"
```

Backend (sumber data): `app/Http/Resources/Api/V1/UserResource.php:20-29`
```php
$lastAttendance = null;
if ($student->relationLoaded('attendanceRecords') && $student->attendanceRecords->isNotEmpty()) {
    $last = $student->attendanceRecords->first();
    $lastAttendance = [
        ...
        'status_label' => $last->get-status-label(),  // ← BUG (line 28)
    ];
}
```

**Penyebab utama (2 faktor):**

**Faktor 1 — Bug `get-status-label()` di UserResource.php:28:**
```php
'status_label' => $last->get-status-label(),  // SALAH
```
Seharusnya:
```php
'status_label' => $last->getStatusLabel(),    // BENAR (didefinisikan di AttendanceRecord.php:95)
```

Metode `getStatusLabel()` didefinisikan di `app/Models/AttendanceRecord.php:95`:
```php
public function getStatusLabel(): string
```

Pemanggilan `$last->get-status-label()` dalam PHP diinterpretasikan sebagai `($last->get) - (label())`:
- `$last->get` → undefined method/property, menghasilkan null
- `label()` → fatal error: undefined function

Ini menyebabkan **seluruh API response gagal** dengan error 500 setiap ada student yang memiliki attendance records.

**Faktor 2 — Stale data di localStorage (kontributor):**
Bahkan jika bug diperbaiki, `DashboardPage.js` tidak memanggil API setelah presensi. Data `last_attendance` di localStorage hanya diisi saat login. Jika siswa melakukan presensi setelah login, perubahan di database tidak tercermin di dashboard.

**Alur error:**
```
Student punya attendance records → UserResource closure dieksekusi
→ $last->get-status-label() fatal error → API return 500
→ Student tidak bisa login / data tidak lengkap
→ DashboardPage: last_attendance = null → "Belum ada data"
```

---

### Q5: Mengapa status presensi hari ini tidak berubah?

**Lokasi kode yang bertanggung jawab:**

Frontend: `resources/js/pages/DashboardPage.js:128-134`
```js
const hasTodayAttendance = !!todayAttendance;
const attendanceStatusText = hasTodayAttendance ? 'Sudah Presensi' : 'Belum Presensi';
```

Backend (sumber data): `app/Http/Resources/Api/V1/UserResource.php:31-39`
```php
$todayAttendance = null;
if ($student->relationLoaded('attendanceRecords') && $student->attendanceRecords->isNotEmpty()) {
    $today = $student->attendanceRecords->firstWhere('attendance_date', today());
    if ($today) {
        $todayAttendance = [
            'status' => $today->status,
            'status_label' => $today->get-status-label(),  // ← BUG (line 37)
        ];
    }
}
```

**Penyebab utama (2 faktor):**

**Faktor 1 — Bug `get-status-label()` di UserResource.php:37:**
Sama persis dengan Q4, baris 37 menggunakan `$today->get-status-label()` alih-alih `$today->getStatusLabel()`.

**Faktor 2 — Stale data di localStorage (kontributor utama):**
Ini adalah alasan paling langsung untuk gejala ini:
1. Student login → `today_attendance = null` (belum presensi hari ini)
2. Student melakukan presensi (check-in) → database berubah, localStorage TIDAK
3. Student buka dashboard → `getUser().student.today_attendance` masih `null`
4. `hasTodayAttendance = !!null = false` → tampil "Belum Presensi"

**Mengapa API call tidak memperbaiki ini?**
DashboardPage **tidak memanggil** `GET /api/v1/me` atau endpoint lainnya untuk merefresh data. Seluruh data bergantung pada session login awal.

---

### Q6: File mana yang harus diperbaiki?

| Prioritas | File | Masalah | Deskripsi |
|-----------|------|---------|-----------|
| **Kritis** | `app/Http/Resources/Api/V1/UserResource.php` | Line 28: `$last->get-status-label()` | Ganti jadi `$last->getStatusLabel()` |
| **Kritis** | `app/Http/Resources/Api/V1/UserResource.php` | Line 37: `$today->get-status-label()` | Ganti jadi `$today->getStatusLabel()` |
| **Tinggi** | `resources/js/pages/DashboardPage.js` | Tidak ada API call | DashboardPage hanya baca localStorage — harus memanggil API (misal `GET /api/v1/me` atau `GET /api/v1/student/profile`) untuk refresh data |
| **Sedang** | `resources/js/pages/DashboardPage.js` | `today_attendance` tidak updates | Perlu re-fetch setelah presensi selesai |
| **Sedang** | `resources/js/auth/auth.js` | `login()` hanya set sekali | Perlu mechanism update user data di localStorage setelah perubahan profile/attendance |
| **Rendah** | `routes/api.php` | Tidak ada `/student/dashboard` endpoint | Bisa ditambahkan endpoint khusus dashboard siswa yang mengembalikan data ringkas |

**File utama yang HARUS diperbaiki:**
1. **`app/Http/Resources/Api/V1/UserResource.php`** — 2 bug syntax fatal (lines 28, 37)
2. **`resources/js/pages/DashboardPage.js`** — no API call, stale data

---

## 4. Detail Bug yang Ditemukan

### Bug 1: Syntax Error — `get-status-label()` di UserResource.php

**File:** `app/Http/Resources/Api/V1/UserResource.php`  
**Baris:** 28 dan 37

```php
// BARIS 28 — SALAH:
'status_label' => $last->get-status-label(),

// BARIS 37 — SALAH:
'status_label' => $today->get-status-label(),
```

**Penyebab:** PHP menginterpretasikan `$last->get-status-label()` sebagai `($last->get) - label()`. Fungsi `label()` tidak ada, menyebabkan fatal error. Juga method yang benar di `AttendanceRecord.php:95` adalah `getStatusLabel()` (camelCase).

**Dampak:**
- API login/me gagal total jika student punya attendance records
- Dashboard tidak bisa dimuat (atau data tidak lengkap)

**Perbaikan:**
```php
// BARIS 28 — BENAR:
'status_label' => $last->getStatusLabel(),

// BARIS 37 — BENAR:
'status_label' => $today->getStatusLabel(),
```

### Bug 2: DashboardPage Tidak Memanggil API

**File:** `resources/js/pages/DashboardPage.js`  
**Baris:** 1-30 (tidak ada import apiClient)

DashboardPage mengandalkan `getUser()` dari localStorage yang hanya diisi saat login. Tidak ada mechanism refresh data.

**Dampak:**
- Data setelah login tidak diperbarui (kelas, presensi, dll.)
- Presensi hari ini tidak berubah setelah check-in
- Perubahan kelas tidak tercermin

### Bug 3: Tidak Ada Endpoint Dashboard Siswa

**File:** `routes/api.php`  
**Observasi:** Hanya ada `/api/v1/admin/dashboard` (untuk admin). Tidak ada `/api/v1/student/dashboard` atau endpoint serupa untuk siswa.

---

## 5. Perbandingan: UserResource vs StudentResource

| Fitur | UserResource (login/me) | StudentResource (profile) |
|-------|------------------------|--------------------------|
| Endpoint | `/api/v1/login`, `/api/v1/me` | `/api/v1/student/profile` |
| Menyertakan `class` | ✅ (dengan relation check) | ✅ (dengan whenLoaded) |
| Menyertakan `last_attendance` | ✅ (dengan bug) | ❌ TIDAK ADA |
| Menyertakan `today_attendance` | ✅ (dengan bug) | ❌ TIDAK ADA |
| Digunakan DashboardPage | ✅ (via localStorage) | ❌ |

**Catatan:** `StudentResource` (`app/Http/Resources/Api/V1/StudentResource.php`) TIDAK menyertakan `last_attendance` dan `today_attendance`. Jika nanti dashboard dipindahkan ke endpoint `/student/profile`, fitur ini harus ditambahkan ke StudentResource.

---

## 6. Rantai Data Lengkap (Data Flow)

```
Student login (LoginPage.js:164)
    │
    ▼
POST /api/v1/login (routes/api.php:22)
    │
    ▼
AuthController::login() (AuthController.php:87)
    │
    ├── User::where('email', $identifier)->first()
    ├── Student::where('nis', $identifier)->first() (jika email tidak ditemukan)
    │
    ├── $user->load(['student.class', 'student.attendanceRecords' => ...])
    │
    ▼
return UserResource($user) (AuthController.php:117)
    │
    ├── whenLoaded('student') → closure
    │   ├── relationLoaded('attendanceRecords') → true
    │   ├── attendanceRecords not empty → true (jika ada record)
    │   ├── $last->get-status-label() → ★ FATAL ERROR ★ (line 28)
    │   ├── today->get-status-label() → ★ FATAL ERROR ★ (line 37)
    │   └── class → null atau array (tergantung status)
    │
    ▼
JSON response → LoginPage.js:170 → login(token, user) → localStorage: auth_user
    │
    ▼
DashboardPage.js → getUser() → renderMainContent(user, student)
    │
    ├── student.class?.name ?? '-' → "DashboardPage.js:112"
    ├── student.last_attendance → "DashboardPage.js:116"
    └── student.today_attendance → "DashboardPage.js:117"
```

---

## 7. Kesimpulan

Tiga masalah pada dashboard siswa semua berakar dari **dua faktor utama**:

1. **Fatal Bug di `UserResource.php` (lines 28 & 37):** Pemanggilan `$last->get-status-label()` dan `$today->get-status-label()` bukan method yang valid. Method yang benar adalah `getStatusLabel()` yang didefinisikan di `AttendanceRecord.php:95`. Bug ini menyebabkan API response gagal total saat student memiliki attendance records.

2. **Tidak ada API call di `DashboardPage.js`:** Dashboard hanya membaca data dari localStorage yang di-set sekali saat login. Perubahan data di database (presensi baru, perubahan kelas) tidak tercermin di dashboard tanpa re-login.

**Perbaikan prioritas:**
- `app/Http/Resources/Api/V1/UserResource.php` — Perbaiki 2 syntax error (lines 28, 37)
- `resources/js/pages/DashboardPage.js` — Tambahkan API call untuk refresh data dashboard

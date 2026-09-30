# PHASE 3 — REPORTS MODULE BLUEPRINT
AI-Based Student Attendance System — MAN 3 Bone

**Scope:** Technical blueprint for the Admin **Reports** module (Phase 3, ADMIN MODULE).
**Status:** Planning / Design review — NO implementation, NO file edits, NO migrations in this step.
**Target authors:** Backend Agent, Frontend Agent, QA Agent.
**Constraints:** Must not break Phase 0 (DB Foundation), Phase 1 (DB), Phase 2 (Foundation), or existing Admin module. Reuse existing Service/Model/Policy where possible. No new DB migrations in this phase.

---

## 0. Key Facts (verified from codebase)

- **Stack:** Laravel 12 / PHP 8.4 / PostgreSQL 15 / pgvector; Sanctum API tokens; `QUEUE_CONNECTION=database`.
- **Roles:** `admin`, `student` (single `role` column on `users`). `User::isAdmin()` exists.
- **Existing admin auth model:** routes live under `Route::middleware(['auth:sanctum','rate_limit:api'])->group(...)` → inner `role:admin` + `rate_limit:admin` group prefixed `admin`. So any new admin report route is **already role-gated** at the router level.
- **Existing Reports files (all present):**
  - `app/Http/Controllers/Api/V1/ReportController.php` (4 actions: daily/monthly/student/exportPreview).
  - `app/Services/ReportService.php` (3 methods: `getDailyReport`, `getMonthlyReport`, `getStudentReport`, `getExportPreview`).
  - `app/Http/Resources/Api/V1/ReportResource.php` (extends `ApiResource`, **passthrough** `return $report;`).
  - `app/Policies/AttendanceRecordPolicy.php` (only `viewAny/view/update/delete`; **no** `viewReport`/`exportPreview`).
- **Policies registered:** `Gate::policy(AttendanceRecord::class, AttendanceRecordPolicy::class)` in `AppServiceProvider` — `AttendanceRecord` is the registered model for report auth.
- **Report routes (already in `routes/api.php`, lines 113-117):**
  - `GET /api/v1/admin/reports/daily`
  - `GET /api/v1/admin/reports/monthly`
  - `GET /api/v1/admin/reports/student/{student}`
  - `GET /api/v1/admin/reports/export-preview`
- **Frontend status:** No Reports route registered in `resources/js/app.js`. **Sidebar already has** a `Reports` entry (`/admin/reports`) in `AdminSidebar.js`, so only the route + page are missing.
- **Existing test contract:** `tests/Feature/Api/V1/ReportTest.php` defines the expected shapes (daily/monthly/student/export-preview) plus auth (admin 200, student 403, unauthenticated 401) and biometric-hiding (no `face_image_base64`/`embedding`/`payload`). This file is the **source of truth for the public API contract** and must keep passing.
- **Conventions to mirror:** controllers return `{ data, meta }`; collections paginate `{ data, meta, links }`; errors `{ error: { code, message, details } }` (`ApiResource::paginated()` already produces the `links` block). Frontend uses `apiClient` (axios, base `/api/v1`), `AdminLayout` + `attachAdminLayoutHandlers()`, `requireAdmin()` guard, and hash routes (`/admin/...`).

---

## 1. Current Architecture Review

| Layer | File | Role | Notes |
|-------|------|------|-------|
| Route | `routes/api.php:113-117` | Wires 4 report endpoints into admin group | Correct prefix/middleware already present. |
| Controller | `app/Http/Controllers/Api/V1/ReportController.php` | Orchestration + validation + Gate calls | Calls `Gate::authorize('viewReport')` / `'exportPreview'` (BUG — methods missing). |
| Service | `app/Services/ReportService.php` | Builds report arrays | Uses `->get()` everywhere, no pagination, no export generation. |
| Resource | `app/Http/Resources/Api/V1/ReportResource.php` | Shapes output | **Passthrough** — returns raw array, no whitelist. |
| Policy | `app/Policies/AttendanceRecordPolicy.php` | Authz for records | Missing report-specific gates. |
| Model | `app/Models/AttendanceRecord.php` | Status enum + scopes | Has `scopeByClass`, `scopeByDateRange`, `scopeByAdminStatus`, `isPresent()`, `getStatusLabel()`. Rich scopes exist but are **not reused** by ReportService. |
| Model | `app/Models/AttendanceSession.php` | Session info | Used for `name`/`type` in daily rows. |
| Model | `app/Models/ClassModel.php` | Class info | `activeStudents()` scope exists. |
| Frontend | `resources/js/pages/admin/*` | Admin pages | Pattern: `requireAdmin()` → loading/error/main states via `AdminLayout`. |

**Gap vs. requirement:** Export generation (PDF/Excel) is entirely absent; weekly report is not implemented (only `monthly` exists, which the FE maps to "weekly"); the table rows are unpaginated; student report leaks biometric metrics.

---

## 2. Backend Stabilization Plan

This phase is a **stabilization + extension** of the existing `ReportController`/`ReportService`/`ReportResource` triangle. Nothing is deleted; existing public contracts from `ReportTest.php` are preserved.

**2.1 Authorization fix (CRITICAL — see §3).** Add two methods to `AttendanceRecordPolicy`; controller code unchanged. This restores admin 200 + student/unauth 403/401 as the tests already expect.

**2.2 Resource hardening.** Replace the `ReportResource` passthrough with an **explicit whitelist** that recursively strips biometric keys from every nested row. This is a no-op for the current service output (which already lists only allowed keys) but guarantees defense-in-depth and satisfies the security audit.

**2.3 Pagination + range caps (see §4, §5-7).** Add optional `per_page`/`page` to daily/student rows and a hard date-range cap. Done inside `ReportService`; controller passes through query params unchanged → existing tests (which send no `per_page`) keep their current behavior.

**2.4 Export generation (see §8).** Add a POST endpoint that reuses `ReportService` data + a new `ReportExportService` to produce PDF/Excel. No new routes replace the existing GET preview.

**2.5 Weekly report.** Expose a `getWeeklyReport()` method reusing the monthly aggregation logic over a 7-day window (FE "Weekly" tab calls the monthly endpoint with a week range — see §6).

**Non-goals (out of scope this phase):** migrating to a dedicated `Report` model/policy, adding stored report tables, caching layer, async export jobs (kept synchronous with capped ranges).

---

## 3. Authorization Design

### Problem
`ReportController` invokes:
```php
Gate::authorize('viewReport', AttendanceRecord::class);   // daily, monthly
Gate::authorize('exportPreview', AttendanceRecord::class); // exportPreview
Gate::authorize('view', $student);                        // student -> StudentPolicy::view (OK)
```
`AttendanceRecordPolicy` has **no** `viewReport()` and **no** `exportPreview()` → `Gate::authorize()` throws `AuthorizationException` (403) for **admins too**, even though the routes are already behind `auth:sanctum` + `role:admin`. This is the reported "Admin mendapatkan HTTP 403".

### Decision: **Add methods to the existing `AttendanceRecordPolicy`** (chosen over a new `ReportPolicy`).

**Rationale**
- Minimal, surgical change — one file, two methods. Reuses the policy already registered in `AppServiceProvider` (line 69) and the established `$user->isAdmin()` convention used by every other method in the same policy (lines 13-40).
- A dedicated `ReportPolicy` would require new registration in `AppServiceProvider` and a new model-less gate; it does not reduce risk and adds scope. Defer it; revisit only if report auth rules diverge from admin-only.
- Keeps `ReportTest.php` expectations intact: admin 200 / student 403 / unauthenticated 401.

### Implementation (Backend Agent)

In `app/Policies/AttendanceRecordPolicy.php`, add:

```php
/**
 * Determine whether the user can view attendance reports (daily/monthly).
 */
public function viewReport(User $user): bool
{
    return $user->isAdmin();
}

/**
 * Determine whether the user can preview/generate report exports.
 */
public function exportPreview(User $user, $exportType = null): bool
{
    return $user->isAdmin();
}
```

**No controller change required** — `Gate::authorize('viewReport', AttendanceRecord::class)` will now resolve `AttendanceRecordPolicy::viewReport(User)` (the class-string argument is ignored when the method signature takes only the user). `Gate::authorize('exportPreview', AttendanceRecord::class)` resolves `exportPreview(User)`.

**Defense-in-depth:** the outer `role:admin` middleware already blocks non-admins before the controller; the policy is the second layer. Student/401 cases continue to be rejected at the middleware level.

### Future (deferred)
If per-report granularity is ever required, move auth to a dedicated `ReportPolicy` and switch controller calls to `Gate::authorize('view', AttendanceRecord::class)` style. Not done now.

---

## 4. Report Service Architecture

`ReportService` stays the single source of truth for report **data**. A thin new collaborator handles **export rendering**.

### 4.1 Responsibilities

| Concern | Owner | File |
|---------|-------|------|
| Query + aggregate report data | `ReportService` (existing, edited) | `app/Services/ReportService.php` |
| Whitelist / shape output | `ReportResource` (edited) | `app/Http/Resources/Api/V1/ReportResource.php` |
| Format data into PDF/Excel | `ReportExportService` (NEW) | `app/Services/ReportExportService.php` |
| HTTP orchestration + validation | `ReportController` (edited, additive) | `app/Http/Controllers/Api/V1/ReportController.php` |

### 4.2 Reusable scope adoption (query optimization)

`AttendanceRecord` already exposes scopes the service ignores. The service should use them to centralize logic and cut `whereHas` closures:

- `AttendanceRecord::byClass($classId)` — replace the inline `whereHas('student', ...)` in daily + monthly + export-preview.
- `AttendanceRecord::byDateRange($start, $end)` — replace the two `whereDate` calls in monthly.
- `AttendanceRecord::byAdminStatus($status)` — **new** scope already exists (lines 88-102) — use it to implement the `status` filter for daily rows (audit feature request: "Filter status").
- `ScopeActive` on `Student` (`Student::active()`) and `ClassModel::activeStudents()` — use for the `total_students` denominator.

This removes duplicated `whereHas` blocks and makes the single source of truth the model scopes (which are already unit-tested via the policy/scopes patterns).

### 4.3 Pagination strategy

Add a private helper `paginateCollection(Collection $items, array $meta, int $perPage, int $page)` that wraps a collection in `LengthAwarePaginator` and reuses `ApiResource::paginated()` semantics (`data` + `meta` + `links`). Apply to the **row arrays** (the large parts):

| Report | Paginable part | Default `per_page` | Max `per_page` | Cap |
|--------|----------------|--------------------|----------------|-----|
| Daily | `rows` (per-student rows) | 50 | 100 | — |
| Weekly | `student_recap` | 50 | 100 | day span ≤ 7 |
| Monthly | `daily_breakdown` | 31 (one per day) | 366 | range ≤ 366 days |
| Student | `history` | 30 | 100 | range ≤ 730 days + date filter |

**Backward compatibility:** When `per_page`/`page` are omitted, the service returns **all rows** (current behavior), preserving `ReportTest.php` assertions (`data.rows`/history counts). Pagination metadata appears only when requested, so old tests don't break.

### 4.4 Date-range caps (performance + DoS protection)

Validate at the controller before calling the service; reject with `422 VALIDATION_ERROR` when exceeded:

- Monthly/Weekly range: **366 days max**.
- Student history range: **730 days max**.
- Weekly tab (FE) auto-sets `start_date`/`end_date` to the ISO week boundaries; backend still enforces the 366-day cap.

### 4.5 Column select

For monthly + student history, select only the columns the report needs to reduce payload/IO:
```php
AttendanceRecord::select('id','student_id','session_id','school_location_id','attendance_date','status','check_in_at','check_out_at','face_similarity','liveness_score')
```
(Keep biometric columns in the SELECT because the student report still returns them — see §7/§13 for the hiding logic; selecting them is needed to conditionally exclude per-request.)

---

## 5. Daily Report Design

### 5.1 Current behavior (verified)
- Denominator: `Student::where('status','active')` (+ optional `class_id`).
- Records via `->with(['student.user','student.class','session'])->get()`.
- De-duplication: keeps the **highest-priority** status per student when multiple records exist (priority map: `present` < `late` < `provisional` < `permission` < `sick` < `absent`). This is an intentional, correct rule (an absent overrides a late) — **preserve**.
- Counts: `hadir` (present only), `terlambat` (late only), `tidak_hadir`, `izin`, `sakit`, `provisional`, `alpa` (= totalStudents − studentsWithRecord).
- `attendance_rate = (hadir + terlambat) / totalStudents * 100`.

### 5.2 Required additions (feature parity with spec)
- **Status filter** (`status` query param) using `AttendanceRecord::byAdminStatus()` applied to the *row emission* (filter which students appear in the table, not the summary totals — totals must remain the full-scope totals so the rate is meaningful). Document: summary = scope-wide; table = scope + status filter.
- **Pagination** of `rows` (§4.3). `meta` gains `current_page/last_page/per_page/total/from/to` + `links` when `per_page` present.
- **Class filter** already present (`class_id`).

### 5.3 Response shape (stable — matches `ReportTest`)

```json
{
  "data": {
    "date": "2026-09-24",
    "total_students": 2,
    "attendance": {
      "hadir": 1, "terlambat": 1, "tidak_hadir": 0,
      "izin": 0, "sakit": 0, "provisional": 0, "alpa": 0
    },
    "attendance_rate": 100.00,
    "pending_verification": 0,
    "rows": [
      { "no": 1, "name": "...", "class": "...", "schedule": "...",
        "time": "2026-09-24T07:15:00+00:00", "status": "Hadir" }
    ]
  },
  "meta": { "current_page":1, "last_page":1, "per_page":50, "total":2, "from":1, "to":2,
            "links": {"first":...,"last":...,"prev":null,"next":null} }   // only when paginated
}
```

### 5.4 Controller validation (extend `dailyReport`)

```php
$request->validate([
    'date'     => ['nullable','date_format:Y-m-d'],
    'class_id' => ['nullable','exists:classes,id'],
    'status'   => ['nullable','in:present,late,absent,sick,permission,provisional'],
    'per_page' => ['nullable','integer','min:1','max:100'],
    'page'     => ['nullable','integer','min:1'],
]);
```

---

## 6. Weekly Report Design

### 6.1 Current gap
No `weeklyReport()` exists. FE requirement maps "Weekly" → `GET /api/v1/admin/reports/monthly` with a 7-day window. We add a dedicated method that reuses the monthly aggregation engine but narrows scope and adds per-student recap.

### 6.2 Service method (new)

`ReportService::getWeeklyReport(string $startDate, string $endDate, ?int $classId = null, int $perPage = 50, int $page = 1): array`

Constraints enforced: `endDate − startDate ≤ 7 days` (controller returns 422 otherwise).

Output:
```json
{
  "period": { "start_date":"2026-09-22","end_date":"2026-09-28","class": {"id":..,"name":..,"grade":..} },
  "summary": { "total_records":.., "hadir":.., "terlambat":.., "tidak_hadir":..,
               "izin":.., "sakit":.., "provisional":.., "attendance_rate":.. },
  "daily_breakdown": [ { "date","hadir","terlambat","tidak_hadir","izin","sakit","provisional" } ],
  "student_recap": { "data":[..], "meta":{..}, "links":{..} }   // paginated
}
```

`student_recap` rows: one per active student in scope, with `name`, `class`, `days_present`, `days_late`, `days_absent`, `days_permission`, `days_sick`, `present_rate`. Computed with a **single grouped query** (avoid N+1):

```sql
SELECT student_id, status, COUNT(*) FROM attendance_records
WHERE attendance_date BETWEEN ? AND ?
  AND student.class_id = ?
GROUP BY student_id, status
```
then merge in application code — this replaces the current "load everything + collection filter" pattern used in monthly.

### 6.3 Route (additive)
```php
Route::get('/reports/weekly',   [ReportController::class, 'weeklyReport']);
```
The FE Weekly tab calls this; `monthly` is the broader period report. (The FE requirement's "weekly → monthly" mapping is superseded by the dedicated weekly endpoint; both coexist.)

---

## 7. Student Report Design

### 7.1 Current behavior (verified)
- Query: `AttendanceRecord::where('student_id', $student->id)->with(['session','schoolLocation'])->orderBy('attendance_date','desc')->latest('check_in_at')->get()`.
- History rows include **`face_similarity`** and **`liveness_score`**.
- Summary: `hadir = whereIn(['present','late'])` (i.e. **hadir includes terlambat**) — this is the **inconsistency** flagged in the audit.
- `attendance_rate = hadir / total * 100` (hadir already includes late, so the *rate* is semantically ok but the *label* is inconsistent with daily/monthly).

### 7.2 Consistency fix (data-consistency issue #5)
Standardize across all three reports:
- `hadir` = `status = 'present'` only.
- `terlambat` = `status = 'late'` only.
- `attendance_rate = (hadir + terlambat) / denominator * 100`.

For the **student** report the denominator is `total_records` (the student's own records). This makes `hadir`/`terlambat` mean the same thing everywhere. **Impact on tests:** `ReportTest::test_admin_can_view_student_history` asserts `hadir == 1` for a single `present` record → still passes after the fix (1 present = hadir 1). `StudentAttendanceHistoryTest` is the **student self-service** endpoint (`AttendanceController`, backed by `AttendanceService::getStudentSummary`) and is **out of scope** for this phase — it is intentionally left as-is to avoid touching the existing student module.

### 7.3 New parameters
```php
// GET /api/v1/admin/reports/student/{student}
'start_date' => ['nullable','date_format:Y-m-d'],
'end_date'   => ['nullable','date_format:Y-m-d','after_or_equal:start_date'],
'per_page'   => ['nullable','integer','min:1','max:100'],
'page'       => ['nullable','integer','min:1'],
```
Pass to `ReportService::getStudentReport($student, $start=null, $end=null, $perPage=30, $page=1)`.

### 7.4 Response shape

```json
{
  "data": {
    "student": { "id":.., "nis":.., "name":.., "class": {"id":..,"name":..} },
    "summary": {
      "total_records": 24,
      "hadir": 18, "terlambat": 2, "tidak_hadir": 3,
      "izin": 1, "sick": 0,
      "attendance_rate": 83.33
    },
    "history": { "data":[..], "meta":{..}, "links":{..} }
  },
  "meta": []
}
```

History row:
```json
{
  "date":"2026-09-20",
  "session": {"id":..,"name":..,"type":..},
  "status":"present", "status_label":"Hadir",
  "check_in_at":"2026-09-20T07:10:00+00:00",
  "check_out_at": null,
  "face_similarity": "0.9500",        // gated — see §13
  "liveness_score": "0.8800"
}
```

---

## 8. Export Architecture

### 8.1 Problem
`export-preview` only returns `record_count` + `metadata`. No file generation, no download. Audit requires PDF + Excel.

### 8.2 Library selection (must be added to `composer.json` — Backend Agent action)

| Need | Library | Notes |
|------|---------|-------|
| PDF | `barryvdh/laravel-dompdf` ^3.0 (wraps `dompdf/dompdf`) | Pure-PHP, no external binary. Laravel 12 compatible. Chosen over `spatie/browsershot` (requires Chromium) for deploy simplicity. |
| Excel | `maatwebsite/excel` ^3.3 (`Laravel Excel`) | De-facto Laravel standard; supports `FromCollection` + `WithHeadings`, queueable, tested. |

Both are dev-friendly and do not change the DB or core stack. Neither introduces migrations.

### 8.3 Service layer — `ReportExportService` (NEW)

`app/Services/ReportExportService.php`

```php
class ReportExportService {
    public function __construct(protected ReportService $reportService) {}

    public function generatePreview(string $type, ?string $date, ?int $classId, ?int $studentId = null): array
    // -> reuses ReportService::getExportPreview, ENRICHED with format options + max-range checks
    // returns { success, preview:{ type, date, filters, formats:[pdf,excel] }, record_count, message }

    public function generate(string $format, string $type, array $filters): StreamedResponse|string
    // format in {pdf, xlsx}
    // fetches report data via ReportService
    // dispatches to PdfGenerator or ExcelExporter
    // returns a streamed download response (synchronous; capped ranges)
}
```

**Design principle:** `ReportExportService` owns **rendering only**; `ReportService` owns **data**. Export data == report data (no separate SQL). This guarantees preview↔export consistency.

### 8.4 PDF strategy

**Template location:** `resources/views/admin/reports/pdf/{daily,monthly,student,weekly}.blade.php` (new Blade views — plain HTML + inline CSS, **no Tailwind**; dompdf does not process Tailwind `@tailwind` directives). Use the school profile (`SchoolProfile::first()`) for the header logo/name via a shared `<x-reports.pdf-header>` partial.

**Engine:** `Barryvdh\DomPDF\Facade\Pdf::loadView('admin.reports.pdf.daily', $data)->setPaper('A4','landscape' for tables)` → `->stream($filename, ['Attachment'=>true])`.

**File naming:** `laporan-{type}-{date}.pdf` (localized, snake-free).

### 8.5 Excel strategy

**Export classes** (NEW, follow `maatwebsite/excel` `FromCollection`):
- `app/Exports/Report/DailyReportExport.php`
- `app/Exports/Report/WeeklyReportExport.php`
- `app/Exports/Report/MonthlyReportExport.php`
- `app/Exports/Report/StudentReportExport.php`

Each implements `FromCollection`, `WithHeadings`, `WithStyles` (bold header), `WithColumnWidths`. Data passed in from the controller (built from `ReportService` output) — keeps exports decoupled from the DB.

**Generation:** `Excel::download($export, $filename)` → streamed response.

### 8.6 Endpoints (additive; existing preview stays as GET)

| Method | URI | Purpose |
|--------|-----|---------|
| `GET  /api/v1/admin/reports/export-preview` | (existing, extended) now also accepts `format=pdf\|xlsx` and `student_id` for student type; returns `formats` + `record_count` + `max_range_exceeded` flag. |
| `POST /api/v1/admin/reports/export` | New. Body: `{ type, format, date?, start_date?, end_date?, class_id?, student_id?, per_page? }`. Streams file download (`Content-Disposition: attachment`). 422 if range > cap or `format`/`type` invalid. |
| `GET  /api/v1/admin/reports/export` | **Alternative** read-only variant for browser "download" links (no body). Backend supports both: POST preferred (matches FE "POST generate export"). |

**Recommendation:** implement the `POST /export` as primary (the FE spec literally says `export: POST generate export`). Add the GET variant only if deep-link/bookmark is needed (optional, deferred).

### 8.7 Async vs sync
Keep **synchronous** for this phase (school scale; capped ranges prevent runaway work). If profiling shows >8s, move to: `POST /export` returns `202` + a `download_url` token stored in cache, with the file built by a queued `GenerateReportExport` job. The blueprint flags this as the **performance escape hatch** — not implemented now to avoid queue-job scope creep.

---

## 9. API Contract

All responses follow the existing `API_CONTRACT.md` envelope (`{ data, meta }` / `{ error:{code,message,details} }`).

### 9.1 Endpoints summary

| Method | Path | Auth | Purpose |
|--------|------|------|---------|
| GET | `/api/v1/admin/reports/daily` | admin | Daily report (+ status/class/per_page filters) |
| GET | `/api/v1/admin/reports/weekly` | admin | NEW — weekly report (7-day cap) |
| GET | `/api/v1/admin/reports/monthly` | admin | Monthly report (366-day cap) |
| GET | `/api/v1/admin/reports/student/{student}` | admin | Student history (date range + pagination) |
| GET | `/api/v1/admin/reports/export-preview` | admin | Preview metadata (extended) |
| POST | `/api/v1/admin/reports/export` | admin | Generate + stream PDF/Excel |
| GET | `/api/v1/admin/reports/classes` | admin | NEW — class + active-student-count list (for FE filter dropdowns) |

### 9.2 `GET /classes` helper for filters
The existing ClassController `index` already returns classes. The FE filter dropdown can reuse `GET /api/v1/admin/classes`. **No new endpoint needed** until/unless lightweight student-count-per-class is required — reuse `GET /admin/dashboard` `students_by_class` which already returns `students_count`. Document both as sources for the class filter.

### 9.3 Standardized `attendance_rate` (consistency)
`attendance_rate = round((hadir + terlambat) / denominator * 100, 2)`:
- Daily denominator = `total_students` (active).
- Weekly/Monthly denominator = `total_records`.
- Student denominator = `total_records`.

### 9.4 Pagination envelope (when `per_page` supplied)
```json
"meta": {
  "current_page": 1, "last_page": 3, "per_page": 50,
  "total": 120, "from": 1, "to": 50
},
"links": { "first": "...", "last": "...", "prev": null, "next": "..." }
```
(identical to `StudentController::index` / `ApiResource::paginated()`).

### 9.5 Error cases
- `422 VALIDATION_ERROR` for bad date format, range > cap, bad `status`, bad `format`/`type`.
- `422` body for export: `{ success:false, preview:{...}, record_count:0, message, error:{max_range_days, actual_days} }`.

---

## 10. Frontend Architecture

### 10.1 File plan
- New page: `resources/js/pages/admin/ReportsPage.js` (exported `renderReportsPage`).
- Reusable sub-components (kept **internal to the page module** as render fns, matching the existing per-page component style — e.g. `AttendanceScheduleTab.js` is self-contained):
  - `ReportTabs` — daily/weekly/student tab switcher.
  - `ReportFilterBar` — date pickers, class select, status select.
  - `SummaryCards` — uses existing `AdminStatCard`.
  - `AttendanceTable` — paginated `<table>` (mirrors `StudentManagementPage` row styling).
  - `StudentReportPanel` — student selector + history list.
  - `ExportButton` — opens export modal (format/type) → POST `/admin/reports/export` → blob download.
  - `ExportPreviewModal` — shows record_count + formats before generating.

### 10.2 Routing (edit `resources/js/app.js`)
Add, next to the existing admin routes (line 64):
```js
addRoute('/admin/reports', renderReportsPage, { guards: [requireAdminGuard] });
addRoute('/admin/reports/:reportType(student)', renderReportsPage, { guards: [requireAdminGuard] });
```
Sidebar `Reports` link (`/admin/reports`, already present in `AdminSidebar.js`) now resolves.

### 10.3 State (module-level vars, matching existing pages' pattern)
```js
let activeReport = 'daily';          // 'daily' | 'weekly' | 'student'
let filters = {
  date: '',          // daily
  start_date: '',    // weekly/monthly
  end_date: '',      // weekly/monthly
  class_id: '',
  status: '',
  student_id: '',
};
let studentList = [];        // for student selector
let classList = [];          // for class filter
let pagination = { page:1, per_page:50, total:0, last_page:1 };
```

### 10.4 API integration map (base `/api/v1`)

| UI action | Call |
|-----------|------|
| Daily tab load (filters change) | `GET /admin/reports/daily?date=&class_id=&status=&per_page=50&page=1` |
| Weekly tab load | `GET /admin/reports/weekly?start_date=&end_date=&class_id=&per_page=50&page=1` |
| Student tab — load selector | `GET /admin/students` (reuse) to populate the student picker |
| Student tab — load report | `GET /admin/reports/student/{id}?start_date=&end_date=&per_page=30&page=1` |
| Export preview | `GET /admin/reports/export-preview?type=&format=pdf&date=&class_id=&student_id=` |
| Export generate | `POST /admin/reports/export` { type, format, ...filters } → `responseType:'blob'` + `URL.createObjectURL` download |

### 10.5 Pagination UI
Mirror the pattern: show `Showing X-Y of Z`, Prev/Next buttons bound to `meta.links.prev`/`next`. Because endpoints return `links.next`/`links.prev` only when paginated, the UI falls back to "All" when absent (keeps current behavior for non-paginated loads).

### 10.6 Export flow UX
1. User clicks **Export** → show `ExportPreviewModal` (calls `export-preview`).
2. If `success` and `record_count` within caps → user picks format → POST `/export` with `axios({responseType:'blob'})`.
3. On 422 (range cap) → show alert with suggested narrower range.
4. On blob → `saveAs(blob, filename)` (use the `Content-Disposition` filename from backend; minimal `file-saver` polyfill optional — prefer reading header to avoid extra dep).

### 10.7 Reuse guidance
- Use `AdminLayout` + `attachAdminLayoutHandlers()` for chrome/logout (mandatory, per existing pages).
- Use `requireAdmin()` guard (already used by `StudentEditPage`).
- Use `apiClient` + the established error-shape mapping (401→relogin, 403→access denied, 422→field errors, 500→retry) from `StudentEditPage.js` so error UX is consistent.
- Reuse `AdminStatCard` for summary tiles.

---

## 11. File Structure Plan (new + edited files)

```
app/
  Http/Controllers/Api/V1/
    ReportController.php            EDIT  — add weeklyReport(), export(), validation, 2 new routes' handlers
  Http/Resources/Api/V1/
    ReportResource.php              EDIT  — real whitelist; recursive biometric strip; pagination passthrough
  Services/
    ReportService.php               EDIT  — getWeeklyReport(); pagination helpers; use scopes; status filter; consistency fix
    ReportExportService.php         NEW   — preview (enriched), generate(pdf/xlsx), StreamedResponse
  Exports/Report/                   NEW   — DailyReportExport, WeeklyReportExport, MonthlyReportExport, StudentReportExport
  Policies/
    AttendanceRecordPolicy.php      EDIT  — add viewReport(), exportPreview()
resources/
  views/admin/reports/
    pdf/                            NEW   — daily.blade.php, weekly.blade.php, monthly.blade.php, student.blade.php
    pdf/_header.blade.php           NEW   — shared school logo/name
routes/
  api.php                           EDIT  — add GET /reports/weekly, POST /reports/export
tests/Feature/Api/V1/
  ReportTest.php                    EDIT  — keep existing assertions green; ADD weekly/export/pagination/caps tests
resources/js/
  pages/admin/
    ReportsPage.js                  NEW   — main page + sub-component render fns
  app.js                            EDIT  — register /admin/reports route (+ optional student sub-route)
```

**No changes** to: `AttendanceRecord` model (scopes already exist), `Student`/`ClassModel`/`AttendanceSession` models, `routes/api.php` admin group structure, `User` model, existing `StudentAttendanceHistoryTest` (student self-service untouched).

---

## 12. Database Impact Analysis

- **No migrations.** Reports read from existing tables (`attendance_records`, `students`, `classes`, `attendance_sessions`, `school_locations`, plus `school_profiles` for export headers).
- **No new tables/columns required** in this phase. All aggregates are computed at query time.
- **Indexing (verification, not creation):** existing indexes cover report filters — `attendance_records.attendance_date`, `(attendance_date,status)`, `student_id`, `session_id`, `status`. Confirm `classes.is_active`, `students.status` are present (they are, per migrations).
- **Exports** write to Laravel's default `storage/app/` disk at runtime (temporary) — cleaned after streaming. Optionally configure a `reports` disk in `config/filesystems.php` (no migration; config-only).
- **Risk:** monthly/weekly grouped aggregation on large history tables. Mitigated by (a) the 366-day range cap, (b) `SELECT` column restriction, (c) DB-level `GROUP BY` for student recap (§6.2). If growth demands it, recommend a future materialized summary table (Phase 4) — out of scope now.

---

## 13. Security Design

### 13.1 Biometric data (`face_similarity`, `liveness_score`)
**Policy decision:** these are AI verification artifacts and are **sensitive**. Default admin report output **removes** them; they are exposed only on explicit opt-in.

- `ReportResource` gains a `include_biometric` flag driven by request context:
  - `GET ...?include=biometric` → admin-only (already admin-gated by route+policy); `face_similarity`/`liveness_score` included.
  - otherwise → keys stripped from every history row recursively.
- This satisfies the audit ("field biometric: hanya admin tertentu" → implement as admin opt-in) while keeping the data available for troubleshooting.
- `face_image_base64`, `embedding`, `payload` (the raw AI payloads held in `attendance_queues`/`face_embeddings`) remain **never** exposed — consistent with existing `ReportTest::test_report_response_excludes_biometric_data`.

### 13.2 Export authorization
`POST /export` and the extended `export-preview` resolve through the **same** `exportPreview` policy method (§3). No extra gate layering beyond admin.

### 13.3 Range DoS
Hard caps (§4.3) prevent unbounded queries: 366 days monthly/weekly, 730 days student. Enforcement at controller (pre-service) → 422 before any heavy query.

### 13.4 File handling
PDF/Excel streamed directly to the browser (`Attachment`); not persisted to a public webroot. Filenames derived from sanitized input (no user path injection). `Content-Type` set explicitly per format.

### 13.5 Data minimization
Column `select()` (§4.5) avoids fetching `payload`/`embedding` blobs into the report result set.

---

## 14. Testing Strategy

### 14.1 Backend (PHPUnit, `tests/Feature/Api/V1`)
- **Keep green:** all existing `ReportTest.php` assertions (shapes, admin 200, student 403, unauth 401, biometric absence, export-preview).
- **Add (Backend Agent):**
  - `test_admin_can_view_weekly_report` — 7-day range, capped.
  - `test_weekly_report_rejects_range_over_seven_days` (422).
  - `test_monthly_report_rejects_range_over_366_days` (422).
  - `test_daily_report_status_filter` — `?status=late` narrows rows.
  - `test_daily_report_pagination` — `?per_page` returns `meta.current_page`/`links`.
  - `test_student_report_supports_date_range_and_pagination`.
  - `test_student_report_hadir_excludes_late` — consistency: 1 present + 1 late → hadir=1, terlambat=1.
  - `test_export_preview_includes_formats`.
  - `test_export_generate_pdf_streams` — `POST /export` returns 200 + `Content-Type: application/pdf`.
  - `test_export_generate_excel_streams` — `application/vnd.openxmlformats`.
  - `test_export_422_when_range_exceeded`.
  - Authorization boundary: `test_student_cannot_export` (403), `test_unauthenticated_cannot_export` (401).
- **No DB migration needed** — `RefreshDatabase` + model factories/seeders pattern already used in `ReportTest.php` setUp (reuse that fixture style).

### 14.2 Frontend (manual + smoke jest if available — none currently in repo)
- Smoke: open `#/admin/reports`, switch tabs, pagination Next/Prev updates page param, export opens modal, POST returns blob and triggers download.
- Error states mirror `StudentEditPage` mapping (401/403/422/500/Network).

### 14.3 Export integrity
- PDF: assert `Content-Disposition: attachment; filename=...pdf`.
- Excel: `fopen('php://memory')` round-trip parse to confirm row count matches `record_count` from preview.

---

## 15. Implementation Order

**Ordered so each artifact leaves the build green and reviewable independently.** Each step is a discrete Backend/Frontend/QA handoff.

1. **Auth fix (Backend)** — add `viewReport()`/`exportPreview()` to `AttendanceRecordPolicy`. ✅ `ReportTest` admin tests go green. *(<1 file, no risk)*
2. **Resource whitelist (Backend)** — rewrite `ReportResource::resourceArray()` to an explicit key map + recursive biometric strip. Existing tests unchanged (output already whitelisted by service).
3. **Service consistency fix (Backend)** — student summary `hadir` = present-only. Update `ReportTest::test_admin_can_view_student_history` assertion if needed (it isn't — see §7.3).
4. **Scopes adoption + status filter + pagination (Backend)** — edit `ReportService` to use model scopes; add `per_page`/`page`/`status` to daily; add pagination helper. Add controller validation. **Run ReportTest** → green.
5. **Weekly report (Backend)** — add `ReportService::getWeeklyReport()`, controller method, route. Add tests.
6. **Export-preview enrichment (Backend)** — `ReportService::getExportPreview()` gains `formats` + `student_id` + range check.
7. **Export generation (Backend)** — add `ReportExportService`, `composer require barryvdh/laravel-dompdf maatwebsite/excel`, PDF Blade views, Excel export classes, `POST /export` + (optional) `GET /export` route. Add export tests.
8. **Frontend route + page scaffold (Frontend)** — register route, render tab skeleton, reuse `AdminLayout`/`AdminStatCard`.
9. **Frontend tab wiring (Frontend)** — implement `ReportTabs`/`ReportFilterBar`; wire daily/weekly/student API calls; paginated `AttendanceTable`.
10. **Frontend export (Frontend)** — `ExportButton` → preview modal → `POST /export` blob download.
11. **QA pass (QA)** — run full `ReportTest` suite + new tests; manual export file integrity checks; verify student 403 on `/export`.

**Parallelizable safely after Step 2:** FE work (step 8-10) can run in parallel with Backend export work (step 6-7) since contracts are frozen in §9.

---

## 16. Risk Analysis

| # | Risk | Likelihood | Impact | Mitigation |
|---|------|-----------|--------|-----------|
| R1 | `viewReport`/`exportPreview` policy names collide with future model policies | Low | Low | Keep them on `AttendanceRecordPolicy` (registered, report-scoped) — names are descriptive enough; defer `ReportPolicy`. |
| R2 | `ReportResource` recursive strip drops a needed row field | Medium | Medium | Whitelist is explicit key map (not a blacklist) — only listed keys survive; service output already lists exactly those. Add `ReportTest` shape assertions. |
| R3 | Large monthly exports OOM / timeout | Medium | High | 366-day cap + column `select` + grouped student recap; PDF/Excel stream (not buffer whole file where possible); async escape hatch documented (§8.7). |
| R4 | dompdf renders Tailwind-incompatible templates poorly | Medium | Medium | Use plain HTML + inline CSS in `resources/views/admin/reports/pdf/*`; shared header partial. Smoke-test one PDF before styling all 4. |
| R5 | `hadir`-excludes-`terlambat` change breaks an implicit consumer | Low | Low | Only the admin `/reports/student` consumer changes; student self-service (`AttendanceController` + `AttendanceService::getStudentSummary`) is untouched (different code path). |
| R6 | FE/BE contract drift on pagination envelope | Medium | Medium | Reuse `ApiResource::paginated()` shape exactly (`meta` + `links`); FE reads `links.next/prev`. Shared example in §9.4. |
| R7 | Adding composer deps (`dompdf`, `maatwebsite/excel`) bloats build | Low | Low | Both are mainstream; pinned to Laravel-12-compatible versions. No PHP ext beyond `ext-dom` (already present). |
| R8 | `status` filter semantics confuse (summary vs table) | Low | Low | Documented in §5.2: summary = full scope; table = scope + status filter. |
| R9 | New route `/admin/reports/weekly` vs FE "weekly→monthly" mapping | Low | Low | Blueprint adds a real weekly endpoint AND keeps monthly; FE uses dedicated weekly. Resolve naming in FE spec review. |

---

## 17. Decisions Requiring Owner Sign-off (needed before implementation)

1. **Auth pattern** — Approve adding `viewReport()` / `exportPreview()` to `AttendanceRecordPolicy` (recommended) vs. a new `ReportPolicy`. *(Default: add to existing policy.)*
2. **Biometric exposure** — Approve admin opt-in `?include=biometric` for `face_similarity`/`liveness_score` on student report, default OFF. *(Default: opt-in, default off.)*
3. **Export format libs** — Approve `barryvdh/laravel-dompdf` (PDF) + `maatwebsite/excel` (XLSX) as new composer dependencies. *(Default: approved.)*
4. **Export delivery** — Synchronous streaming for capped ranges now; defer async queue jobs. *(Default: synchronous, capped.)*
5. **Weekly endpoint** — Approve dedicated `GET /reports/weekly` (cleaner than re-using monthly with a week range). *(Default: approve dedicated endpoint.)*
6. **`hadir` semantics** — Approve splitting `hadir` = present-only across all three reports (fixes consistency; student self-service endpoint preserved as-is). *(Default: approve.)*

---

## 18. Out of Scope (explicitly NOT touched this phase)
- No database schema changes / migrations.
- No changes to `AttendanceRecord` model scopes, `Student`/`ClassModel`/`AttendanceSession` models, or `User`.
- No changes to student self-service endpoints (`AttendanceController`, `AttendanceService::getStudentSummary`).
- No async queued export jobs (deferred to performance escape hatch).
- No Redis/caching layer (future, per `architecture.md`).
- No new top-level service boundaries beyond `ReportExportService`.
- No AI-service (FastAPI) changes.

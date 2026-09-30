# CODEBASE AUDIT REPORT
## AI-Based Student Attendance System — MAN 3 Bone

**Audit Date:** 2026-09-20  
**Project Phase:** Phase 3 (AI Service Foundation & Laravel Integration)  
**Auditor:** Code Agent  
**Status:** Pending Approval — No changes implemented

---

## 1. CURRENT ARCHITECTURE STATUS

### Overview

| Layer | Technology | Status |
|-------|-----------|--------|
| Backend Framework | Laravel 12.x | In use |
| Language | PHP 8.4 | In use |
| Database | PostgreSQL 15 + pgvector | Configured |
| AI Service | Python FastAPI 0.109+ | In `ai-service/` directory |
| Face Detection | MediaPipe | In AI service |
| Face Recognition | InsightFace (buffalo_l) | In AI service |
| Liveness Detection | MediaPipe + Custom CNN | In AI service |
| Queue | Laravel Database Queue | In use (sync in tests) |
| Auth | Laravel Sanctum | In use |
| Email | SMTP (log driver) | Configured |

### Component Inventory

**Controllers (13):**
- `AuthController`, `StudentController`, `AttendanceController`, `AttendanceSessionController`, `AttendanceMonitoringController`, `ClassController`, `DashboardController`, `EmailLogController`, `FaceEnrollmentController`, `HealthController`, `ParentController`, `ReportController`, `SchoolLocationController`

**Services (14):**
- `AttendanceService`, `AttendanceSessionService`, `AttendanceMonitoringService`, `ClassService`, `DashboardService`, `EmailLogService`, `EmailNotificationService`, `FaceEnrollmentService`, `FaceRegistrationService`, `ParentService`, `ReportService`, `SchoolLocationService`, `StudentService`, `AiServiceClient`

**Policies (9):**
- `StudentPolicy`, `AttendanceSessionPolicy`, `AttendanceRecordPolicy`, `AttendanceQueuePolicy`, `ClassPolicy`, `EmailLogPolicy`, `FaceEmbeddingPolicy`, `ParentPolicy`, `SchoolLocationPolicy`

**Requests (14 FormRequest classes):**
- `ApiFormRequest` (base), `LoginRequest`, `LogoutRequest`, `EnrollFaceRequest`, `AdminEnrollFaceRequest`, `StoreStudentRequest`, `UpdateStudentRequest`, `UpdateProfileRequest`, `StoreAttendanceSessionRequest`, `UpdateAttendanceSessionRequest`, `StoreSchoolLocationRequest`, `UpdateSchoolLocationRequest`, `StoreClassRequest`, `UpdateClassRequest`, `StoreParentRequest`, `UpdateParentRequest`, `CheckInRequest`, `CheckOutRequest`

**Models (11):**
- `User`, `Student`, `StudentParent`, `ClassModel`, `AttendanceSession`, `AttendanceRecord`, `AttendanceQueue`, `FaceEmbedding`, `SchoolLocation`, `EmailLog`

**Events (3):** `AttendanceRecorded`, `AttendanceFailed`, `AttendanceSessionStarted`

**Listeners (3):** `LogAttendanceRecorded`, `LogAttendanceFailed`, `NotifyParentOnAttendance`

**Jobs (2):** `ProcessAttendanceQueueJob`, `SendAttendanceEmailJob`

### Clean Architecture Adherence

| Layer | Status | Notes |
|-------|--------|-------|
| Controller | Partially compliant | Some methods use inline `$request->validate()` instead of FormRequest |
| Request | Good | `ApiFormRequest` base provides standardized validation error format |
| Policy | Good | All models have policies, Gate::authorize used in most controllers |
| Service | Good | Business logic properly isolated in services |
| Model | Good | Eloquent models with proper relationships and scopes |

**Test Results:** 91 passed, 578 assertions, duration 4.58s (see Section 8)

---

## 2. FITUR SESUAI WORKFLOW (Features Matching Workflow)

### Admin Workflow — All Present

| Workflow Step | Implementation | File | Status |
|---|---|---|---|
| Login | `AuthController::login()` — supports email and NIS | `app/Http/Controllers/Api/V1/AuthController.php:18` | Complete |
| Dashboard | `DashboardController::index()` → `DashboardService::getAdminDashboard()` | `app/Http/Controllers/Api/V1/DashboardController.php:22` | Complete |
| Create Student | `StudentController::store()` → `StudentService::register()` | `app/Http/Controllers/Api/V1/StudentController.php:77` | Complete |
| Update Student | `StudentController::update()` → `StudentService::update()` | `app/Http/Controllers/Api/V1/StudentController.php:109` | Complete |
| Delete Student | `StudentController::destroy()` → soft delete | `app/Http/Controllers/Api/V1/StudentController.php:126` | Complete |
| Face Enrollment | `FaceEnrollmentController::adminEnroll()` → `FaceEnrollmentService::enroll()` → `AiServiceClient::extractEmbedding()` → FastAPI `/face/embed` | `app/Http/Controllers/Api/V1/FaceEnrollmentController.php:82` | Complete |
| Face Embedding Toggle | `FaceEnrollmentController::toggleEmbedding()` | `app/Http/Controllers/Api/V1/FaceEnrollmentController.php:126` | Complete |
| School Location CRUD | `SchoolLocationController` (index, store, show, update, destroy, active, default, toggleActive, setDefault) | `app/Http/Controllers/Api/V1/SchoolLocationController.php` | Complete |
| Attendance Session CRUD | `AttendanceSessionController` (index, store, show, update, destroy, activate) | `app/Http/Controllers/Api/V1/AttendanceSessionController.php` | Complete |
| Session Activation/Deactivation | `AttendanceSessionController::activate()` → `AttendanceSessionService::toggleActive()` | `app/Http/Controllers/Api/V1/AttendanceController.php:164` | Complete |
| Monitor Attendance | `AttendanceMonitoringController` (today, todayByClass, queueStats, pendingQueues, failedQueues, retryQueue) | `app/Http/Controllers/Api/V1/AttendanceMonitoringController.php` | Complete |
| View Attendance Queue | `AttendanceMonitoringService::getPendingQueues()` → `AttendanceQueueResource` | `app/Services/AttendanceMonitoringService.php:108` | Complete |
| View Processing/Result | `AttendanceMonitoringService::getQueueStats()`, `getFailedQueues()` | `app/Services/AttendanceMonitoringService.php:94` | Complete |
| Generate Report | `ReportController` (dailyReport, monthlyReport, studentReport, exportPreview) → `ReportService` | `app/Http/Controllers/Api/V1/ReportController.php` | Complete |
| Send Parent Email | `EmailNotificationService::queueAttendanceNotification()` → `SendAttendanceEmailJob` → `AttendanceNotificationMailable` | `app/Services/EmailNotificationService.php:15` | Complete |

### Student Workflow — Core Flow Present

| Workflow Step | Implementation | File | Status |
|---|---|---|---|
| Registration | `StudentService::register()` — creates user + student record, prepares face embedding | `app/Services/StudentService.php:25` | Complete |
| Face Enrollment | `FaceEnrollmentController::enroll()` → `FaceEnrollmentService::enroll()` → `AiServiceClient::extractEmbedding()` | `app/Http/Controllers/Api/V1/FaceEnrollmentController.php:30` | Complete |
| Login | `AuthController::login()` — NIS + password | `app/Http/Controllers/Api/V1/AuthController.php:24` | Complete |
| Check-in | `AttendanceController::checkIn()` → `AttendanceService::initiateCheckIn()` → creates provisional record + `ProcessAttendanceQueueJob` | `app/Http/Controllers/Api/V1/AttendanceController.php:27` | Complete |
| AI Verification | `ProcessAttendanceQueueJob::handle()` → `AiServiceClient::verifyFace()` → FastAPI `/face/verify` | `app/Jobs/ProcessAttendanceQueueJob.php:33` | Complete |
| Attendance Record | `AttendanceService::initiateCheckIn()` creates `AttendanceRecord` | `app/Services/AttendanceService.php:55` | Complete |
| Parent Notification | `AttendanceRecorded` event → `NotifyParentOnAttendance` → `EmailNotificationService` | `app/Listeners/NotifyParentOnAttendance.php:19` | Complete |

### AI Flow — Compliant

```
Face Enrollment:
Laravel → AiServiceClient::extractEmbedding() → FastAPI /face/embed → {embedding, quality_score} → face_embeddings table

Attendance:
Laravel Queue → ProcessAttendanceQueueJob → AiServiceClient::verifyFace() → FastAPI /face/verify → {matched, similarity, liveness} → attendance_records
```

### Database Schema — Compliant

All required tables exist with proper foreign keys, indexes, and soft deletes:
- `users`, `students`, `parents`, `classes`, `face_embeddings`, `school_locations`, `attendance_sessions`, `attendance_records`, `attendance_queue`, `email_logs`

---

## 3. FITUR DI LUAR WORKFLOW (Features Outside Workflow)

### 3.1 Dead Code — `AttendanceSessionStarted` Event

| Nama Fitur | `AttendanceSessionStarted` event |
|---|---|
| Lokasi | `app/Events/AttendanceSessionStarted.php` |
| Imported | `app/Providers/AppServiceProvider.php:7` |
| Alasan tidak sesuai workflow | Event defined and imported but **never dispatched** anywhere in the codebase. No listener registered for it. Dead code. |

**Evidence:** Grep for `AttendanceSessionStarted` finds only the class definition and the unused import in `AppServiceProvider`. No `event(new AttendanceSessionStarted(...))` call exists anywhere.

### 3.2 Duplicate Face Status Endpoints

| Nama Fitur | Two student face-status endpoints |
|---|---|
| Lokasi | `routes/api.php:123` and `routes/api.php:133` |
| Alasan tidak sesuai workflow | `/student/face-status` (StudentController, uses `FaceRegistrationService`) and `/student/face/status` (FaceEnrollmentController, uses `FaceEnrollmentService`) both return face enrollment status for the authenticated student. The API contract (`docs/api/API_CONTRACT.md:243`) only documents `/student/face/status`. Duplicate functionality with inconsistent logic (see 4.4). |

**Evidence:**
- `StudentController::faceStatus` at `app/Http/Controllers/Api/V1/StudentController.php:164` uses `FaceRegistrationService::getStatus()`
- `FaceEnrollmentController::status` at `app/Http/Controllers/Api/V1/FaceEnrollmentController.php:192` uses `FaceEnrollmentService::getStatus()`

### 3.3 Student Self-Service Endpoints Not in Workflow

These endpoints exist but are not explicitly documented in either the workflow diagrams or the API contract:

| Endpoint | Controller Method | Notes |
|---|---|---|
| `GET /student/profile` | `StudentController::profile` | Student views own profile — reasonable but not in workflow |
| `PUT /student/profile` | `StudentController::updateProfile` | **BROKEN** — see Section 5.1 |
| `GET /student/attendance/history` | `AttendanceController::studentHistory` | Student views attendance history — reasonable supporting feature |
| `GET /student/attendance/summary` | `AttendanceController::studentSummary` | Student views attendance summary — reasonable supporting feature |
| `GET /student/face-status` | `StudentController::faceStatus` | Duplicate of `/student/face/status` — see 3.2 |

These are not strictly "outside workflow" but are undocumented supporting features. The student workflow diagram only shows: Registration → Login → Attendance. These endpoints provide post-attendance visibility which enhances UX but were not specified in the original workflow.

---

## 4. FITUR YANG KURANG (Missing Features / Gaps)

### 4.1 Location Validation Missing (Critical)

**Workflow step not implemented:**
```
↓
Request Browser Location
↓
Calculate School Radius
↓
Valid?
Jika tidak: Tolak presensi
```

**Current state:** `AttendanceController::checkIn()` accepts `latitude`, `longitude`, and `school_location_id` parameters but **never validates** whether the student is within the school location radius. The `SchoolLocation` model has `calculateDistance()` and `isWithinRadius()` methods (lines 51-71) that implement the Haversine formula, but they are **never called** in the attendance flow.

**Impact:** Students can check in from anywhere. Location-based fraud prevention is not enforced.

**Evidence:** `app/Http/Controllers/Api/V1/AttendanceController.php:27-88` — no distance calculation or radius check.

### 4.2 Student Cannot Check Active Sessions (Critical)

**Workflow step not implemented:**
```
Student Login
↓
Check Attendance Session
↓
Session Active?
Jika tidak: Tampilkan "Presensi belum dibuka"
```

**Current state:** The `activeForClass` and `activeNow` endpoints exist in `AttendanceSessionController` but are under `role:admin` middleware (`/api/v1/admin/sessions/active/class` and `/api/v1/admin/sessions/active/now`). Students have **no API endpoint** to discover if a session is active. The `checkIn` method accepts a `session_id` but students have no way to discover which session IDs are available.

**Impact:** Student attendance flow is broken — students cannot discover active sessions.

**Evidence:** `routes/api.php:88-89` — both `active/class` and `active/now` are under `role:admin` middleware.

### 4.3 Duplicate Face Status Logic Inconsistency

**Current state:** `FaceRegistrationService::getStatus()` and `FaceEnrollmentService::getStatus()` both compute `face_registered` differently:

| Service | `face_registered` logic |
|---|---|
| `FaceRegistrationService` | `is_active && quality_score > 0.500` |
| `FaceEnrollmentService` | `enrollment_count > 0` |

The `FaceEnrollmentService` (Phase 3) uses `enrollment_count > 0` for `face_registered` and `is_active && quality_score > threshold` for `face_ready`. The `FaceRegistrationService` (pre-Phase 3) uses `is_active && quality_score > 0.500` for both `face_registered` and `face_ready`.

**Impact:** Students hitting `/student/face-status` get different results than `/student/face/status`.

### 4.4 Missing `AuthorizationException` Handler

**Current state:** When `Gate::authorize()` fails, Laravel throws `Illuminate\Auth\Access\AuthorizationException`. There is no render callback for this exception in `bootstrap/app.php`. The default Laravel handler returns `{"message": "This action is unauthorized."}` (without the standard `error.code`/`error.message`/`error.details` envelope).

**Impact:** Authorization failures from `Gate::authorize()` use the old error format, inconsistent with the API contract.

**Evidence:** `bootstrap/app.php:28-119` — handlers exist for `AuthenticationException`, `AccessDeniedHttpException`, `ApiException`, etc., but NOT for `AuthorizationException`.

### 4.5 Non-Standard Error Responses from Middleware/Controllers

Several error paths return non-standard formats:

| Location | Returns | Should Return |
|---|---|---|
| `RoleMiddleware::handle()` (401, 403) | `{"message": "..."}` | `{"error": {"code": ..., "message": ..., "details": []}}` |
| `AuthController::login()` (invalid credentials) | `{"message": "Invalid credentials."}` | `{"error": {"code": ..., "message": ..., "details": []}}` |
| `EmailLogController::retry()` (validation failure) | `{"message": "..."}` | `{"error": {"code": ..., "message": ..., "details": []}}` |

### 4.6 Auth Response Format Does Not Match API Contract

The API contract (`docs/api/API_CONTRACT.md`) specifies:
```json
// Login success:
{ "data": { "token": "...", "user": {...} }, "meta": {} }

// Logout:
{ "data": { "message": "..." }, "meta": {} }

// Me:
{ "data": {...user fields...}, "meta": {} }
```

But `AuthController` returns:
```json
// Login success:
{ "token": "...", "user": {...} }   // missing data/meta wrapper

// Logout:
{ "message": "..." }   // missing data/meta wrapper

// Me:
{ "user": {...} }      // uses "user" key instead of "data"
```

**Impact:** Response format inconsistent with API contract. Breaking change risk if frontend already integrated.

### 4.7 Missing Tests for Student Module

| Test File | Coverage Needed |
|---|---|
| `StudentManagementTest.php` | Admin CRUD, student authorization, validation (duplicate NIS, invalid class) |
| `StudentProfileTest.php` | Student views/updates own profile, cannot view other students' profiles |
| `StudentAttendanceTest.php` | Active session check-in, inactive session, duplicate attendance, unauthorized access |

### 4.8 Missing Rate Limiting on Attendance Endpoints

**API contract** (`docs/api/API_CONTRACT.md:110`) specifies attendance endpoints should have a 30/min rate limit. However, the attendance routes (`/student/check-in`, `/student/check-out`) use only the default `rate_limit:api` (120/min):

**Evidence:** `routes/api.php:126-127` — no `rate_limit:attendance` applied.

---

## 5. FILE YANG HARUS DIREFACTOR (Files Requiring Refactoring)

### 5.1 `app/Http/Controllers/Api/V1/StudentController.php` — `updateProfile` Method (Critical Bug)

**Problem:** Route `PUT /student/profile` (line 122 of `routes/api.php`) does NOT include a `{student}` route parameter, but the method signature is `updateProfile(UpdateProfileRequest $request, Student $student)`. Laravel resolves `Student $student` from the container as a **new, empty instance** (user_id = null). The `$user->id !== $student->user_id` check always fails because `$student->user_id` is `null`, so every student gets a 403.

**Fix:** Resolve student from authenticated user like the `profile()` method does. Remove manual `$user->id` check, use `Gate::authorize('update', $student)`.

```php
// Current (broken):
public function updateProfile(UpdateProfileRequest $request, Student $student): JsonResponse
{
    $user = $request->user();
    if ($user->id !== $student->user_id) {  // Always true — $student is empty model
        return response()->json(['error' => ['code' => 'UNAUTHORIZED', ...]], 403);
    }
    Gate::authorize('update', $student);
    // ...
}

// Fixed:
public function updateProfile(UpdateProfileRequest $request): JsonResponse
{
    $user = $request->user();
    $student = $user->student;
    if (! $student) {
        return response()->json(['error' => ['code' => 'BAD_REQUEST', ...]], 400);
    }
    Gate::authorize('update', $student);
    // ...
}
```

### 5.2 `app/Http/Controllers/Api/V1/AuthController.php` — Error & Response Format (Phase 3 Task 1)

**Problem:** 
1. Login failure returns `{"message": "Invalid credentials."}` instead of `{"error": {"code": ..., "message": ..., "details": []}}`.
2. Login/logout/me success responses don't use `data`/`meta` envelope per API contract.

**Fix:** Throw `AuthenticationException` for invalid credentials (rendered by existing handler), and wrap responses in `data`/`meta` per API contract.

### 5.3 `app/Services/EmailNotificationService.php` — Wrong Method Name (Bug)

**Problem:** Line 111 calls `$record->getStatusBarLabel()` which does not exist on `AttendanceRecord`. The correct method is `$record->getStatusLabel()` (defined at `app/Models/AttendanceRecord.php:95`).

**Evidence:** Grep confirms `getStatusBarLabel` appears only in `EmailNotificationService.php:111`. `getStatusLabel` is the correct method in `AttendanceRecord` model and `ReportService.php:149`.

**Fix:** Change `getStatusBarLabel()` → `getStatusLabel()`.

### 5.4 `app/Services/ReportService.php` — Unnecessary Fallback Logic (Bug Risk)

**Problem:** Line 132: `$student->student_id ?? $student->id`. Since the method receives a `Student` model (not `User`), `$student->student_id` is always `null`. This works but is misleading and suggests copy-paste from a context expecting a `User` model.

**Fix:** Remove `?? $student->id` — just use `$student->id`.

### 5.5 `app/Policies/EmailLogPolicy.php` — Style Inconsistency

**Problem:** Uses `$user->role === 'admin'` instead of `$user->isAdmin()` (inconsistent with all other policies). Also, `view()` and `retry()` methods omit the model parameter.

**Fix:** Use `isAdmin()` for consistency. Add `EmailLog` parameter to method signatures.

### 5.6 Controllers Using Inline `$request->validate()` — Violation of Clean Architecture

The following controllers use inline validation instead of dedicated FormRequest classes, violating the "Request: Semua validation" rule:

| File | Method | Line | Missing FormRequest |
|---|---|---|---|
| `StudentController.php` | `updateStatus` | 147 | `UpdateStudentStatusRequest` |
| `ReportController.php` | `dailyReport` | 34 | `DailyReportRequest` |
| `ReportController.php` | `monthlyReport` | 61 | `MonthlyReportRequest` |
| `ReportController.php` | `exportPreview` | 110 | `ExportPreviewRequest` |
| `ParentController.php` | `linkStudent` | 140 | `LinkStudentRequest` |
| `FaceEnrollmentController.php` | `toggleEmbedding` | 130 | `ToggleEmbeddingRequest` |
| `EmailLogController.php` | `index` | 35 | `EmailLogFilterRequest` |

### 5.7 `app/Http/Middleware/RoleMiddleware.php` — Non-Standard Error Format

**Problem:** Returns `{"message": "..."}` for 401 and 403 instead of `{"error": {"code": ..., "message": ..., "details": []}}`.

**Fix:** Return standard error format matching `ApiFormRequest::failedAuthorization()`.

### 5.8 `bootstrap/app.php` — Missing `AuthorizationException` Handler

**Problem:** No render callback for `Illuminate\Auth\Access\AuthorizationException`, so `Gate::authorize()` failures return non-standard error format.

**Fix:** Add:
```php
$exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e) {
    return response()->json([
        'error' => [
            'code' => 'FORBIDDEN',
            'message' => 'This action is unauthorized.',
            'details' => [],
        ],
    ], 403);
});
```

### 5.9 `routes/api.php` — Missing Attendance Rate Limiting

**Problem:** `config/rate-limiter.php` defines `attendance` group (30/min) but no attendance routes use `rate_limit:attendance`.

**Fix:** Add `rate_limit:attendance` middleware to `/student/check-in` and `/student/check-out` routes.

### 5.10 `AttendanceSessionController` — Missing Authorization on `activeForClass` and `activeNow`

**Problem:** Methods `activeForClass()` (line 130) and `activeNow()` (line 146) have no `Gate::authorize()` call.

### 5.11 Duplicate Face Status Route

`routes/api.php:123` (`GET /student/face-status` → `StudentController::faceStatus`) duplicates `routes/api.php:133` (`GET /student/face/status` → `FaceEnrollmentController::status`). The latter is documented in the API contract.

---

## 6. FILE YANG HARUS DIPERTAHANKAN (Files To Maintain Unchanged)

### Architecture-Compliant Files (No Changes Needed)

**Models** — All properly defined with correct relationships, scopes, and casts:
- `app/Models/User.php` — `isAdmin()`, `isStudent()`, `student()` HasOne
- `app/Models/Student.php` — `user()`, `class()`, `parent()`, `faceEmbedding()`, SoftDeletes
- `app/Models/AttendanceRecord.php` — `student()`, `session()`, `schoolLocation()`, `getStatusLabel()`
- `app/Models/AttendanceSession.php` — `isWithinSession()`, `isLate()`, `scopeActive()`, `scopeForClass()`
- `app/Models/SchoolLocation.php` — `calculateDistance()` (Haversine), `isWithinRadius()`
- `app/Models/FaceEmbedding.php` — `getEmbedding()`/`setEmbedding()` with JSON serialization

**Services** — Clean business logic isolation:
- `app/Services/AttendanceService.php` — `initiateCheckIn()` correctly creates provisional records + queues
- `app/Services/StudentService.php` — `register()` uses DB transaction for atomic registration
- `app/Services/FaceEnrollmentService.php` — `enroll()` properly calls AI service and persists embeddings
- `app/Services/AttendanceSessionService.php` — `getActiveCheckIn()`, `getActiveCheckOut()` with time-based queries

**Jobs** — Correct AI flow implementation:
- `app/Jobs/ProcessAttendanceQueueJob.php` — Loads reference embedding, calls `AiServiceClient::verifyFace()`, updates record status based on result, fires events
- `app/Jobs/SendAttendanceEmailJob.php` — Sends email via mailable, handles failures

**Policies** — All properly structured (except EmailLogPolicy style):
- `app/Policies/StudentPolicy.php` — `viewAny`, `view`, `create`, `update`, `delete`, `viewFaceStatus`
- `app/Policies/AttendanceRecordPolicy.php` — `viewReport`, `view`, `exportPreview`
- `app/Policies/AttendanceQueuePolicy.php` — `viewAny`, `view`, `retry`, `update`, `delete`

**Infrastructure** — No changes needed:
- `app/Jobs/ProcessAttendanceQueueJob.php` — AI verification flow is correct
- `app/Listeners/NotifyParentOnAttendance.php` — Event listener properly wired
- `app/Events/AttendanceRecorded.php` — Event with loaded relations
- `config/ai.php` — All endpoints and defaults configured
- `config/rate-limiter.php` — Rate limit groups defined
- Database migrations — All tables properly structured

---

## 7. REFACTOR PLAN

### Priority: CRITICAL (Blocks Phase 4 Student Module)

| # | Task | Files | Rationale |
|---|------|-------|-----------|
| 1 | Fix `updateProfile` routing bug + use `Gate::authorize()` | `StudentController.php:209`, `routes/api.php:122` | Endpoint completely broken — no student can update profile |
| 2 | Fix `EmailNotificationService::getStatusBarLabel()` → `getStatusLabel()` | `EmailNotificationService.php:111` | Parent email notification will crash at runtime when student has a parent |
| 3 | Add `AuthorizationException` handler to exception handler | `bootstrap/app.php:28` | Ensures `Gate::authorize()` failures return standard error format |
| 4 | Fix AuthController login error format | `AuthController.php:33-37` | Phase 3 Task 1: login failure uses inconsistent error format |

### Priority: HIGH (Impacts API Contract Compliance)

| # | Task | Files | Rationale |
|---|------|-------|-----------|
| 5 | Add `AuthorizationException` handler | `bootstrap/app.php` | All `Gate::authorize()` calls depend on this for consistent error format |
| 6 | Fix missing `Gate::authorize` on `activeForClass` / `activeNow` | `AttendanceSessionController.php:130,146` | Clean architecture — every controller method should have authorization |
| 7 | Apply `rate_limit:attendance` to attendance routes | `routes/api.php:126-127` | API contract specifies 30/min for attendance endpoints |
| 8 | Fix `RoleMiddleware` error format | `RoleMiddleware.php:16,23` | Consistent error format per API contract |
| 9 | Fix `EmailLogController::retry()` error format | `EmailLogController.php:97-101` | Returns plain `message` instead of `error` envelope |
| 10 | Fix `ReportService::getStudentReport()` unnecessary fallback | `ReportService.php:132` | Misleading code, potential bug if model changes |

### Priority: MEDIUM (Code Quality & Consistency)

| # | Task | Files | Rationale |
|---|------|-------|-----------|
| 11 | Fix `EmailLogPolicy` style inconsistency | `EmailLogPolicy.php` | Use `isAdmin()` and add model parameter |
| 12 | Replace inline `$request->validate()` with FormRequest classes | 7 controller methods | Clean architecture: all validation in Request layer |
| 13 | Consolidate duplicate face status endpoints | `StudentController.php:164`, `FaceEnrollmentController.php:192`, `routes/api.php:123,133` | Remove `/student/face-status`, keep only `/student/face/status` |
| 14 | Update existing `AuthTest` for new error format | `tests/Feature/Api/V1/Auth/AuthTest.php:126-137` | Test must match new response format |
| 15 | Add `AuthorizationException` test coverage | New tests | Verify 403 returns standard error format |

### Priority: Phase 4 Preparation (Test Coverage)

| # | Task | Files | Rationale |
|---|------|-------|-----------|
| 16 | Create `StudentManagementTest.php` | `tests/Feature/Api/V1/StudentManagementTest.php` | Admin CRUD, authorization, validation |
| 17 | Create `StudentProfileTest.php` | `tests/Feature/Api/V1/StudentProfileTest.php` | Profile view/update, cross-student access denial |
| 18 | Create `StudentAttendanceTest.php` | `tests/Feature/Api/V1/StudentAttendanceTest.php` | Check-in/out flow, session states, duplicate prevention |

### Priority: LOW (Future Work)

| # | Task | Files | Rationale |
|---|------|-------|-----------|
| 19 | Implement location validation in check-in | `AttendanceController.php:27` | Workflow requires Haversine radius check |
| 20 | Add student-facing active session endpoint | New route + controller method | Students need to discover active sessions |
| 21 | Remove dead `AttendanceSessionStarted` event | `app/Events/AttendanceSessionStarted.php` | Never dispatched, import is unused |

### Implementation Order

```
Phase 1 (Critical — fixes active bugs):
  1 → 2 → 3 → 4

Phase 2 (High — contract compliance):
  5 → 6 → 7 → 8 → 9 → 10

Phase 3 (Medium — code quality):
  11 → 12 → 13 → 14 → 15

Phase 4 (Testing):
  16 → 17 → 18 (parallel)

Phase 5 (Future):
  19 → 20 → 21
```

---

## 8. TEST RESULT

### Current Test Suite

```
Tests:    91 passed (578 assertions)
Duration: 4.58s
```

### Test Files

| File | Tests | Status | Coverage Area |
|---|---|---|---|
| `tests/Unit/ExampleTest.php` | 1 | ✓ Pass | Basic sanity check |
| `tests/Unit/ProcessAttendanceQueueJobTest.php` | 4 | ✓ Pass | AI queue job processing |
| `tests/Feature/Api/V1/Auth/AuthTest.php` | 13 | ✓ Pass | Login, logout, me, role middleware |
| `tests/Feature/Api/V1/AttendanceMonitoringTest.php` | 11 | ✓ Pass | Admin monitoring, queue stats, retry |
| `tests/Feature/Api/V1/EmailLogTest.php` | 13 | ✓ Pass | Email logs CRUD, retry, statistics |
| `tests/Feature/Api/V1/FaceEnrollmentTest.php` | 9 | ✓ Pass | Face enrollment, check-in flow |
| `tests/Feature/Api/V1/AdminFaceEnrollmentTest.php` | 10 | ✓ Pass | Admin face enrollment, AI service errors |
| `tests/Feature/Api/V1/FaceEmbeddingManagementTest.php` | 11 | ✓ Pass | Embedding toggle, reset, resource |
| `tests/Feature/Api/V1/ReportTest.php` | 12 | ✓ Pass | Daily/monthly reports, student history, export |
| `tests/Feature/ExampleTest.php` | 1 | ✓ Pass | Basic application test |

### Test Coverage Gaps

| Missing Test File | Required Coverage | Status |
|---|---|---|
| `tests/Feature/Api/V1/StudentManagementTest.php` | Admin: list, create, update, delete students; Authorization: student blocked from admin endpoints; Validation: duplicate NIS, invalid class | **Missing** |
| `tests/Feature/Api/V1/StudentProfileTest.php` | Student views own profile; Student updates own profile; Student cannot view other student's profile | **Missing** |
| `tests/Feature/Api/V1/StudentAttendanceTest.php` | Active session check-in; Inactive session rejection; Duplicate attendance prevention; Unauthorized access | **Missing** |

### Existing Test Issues

1. **`AuthTest::test_login_invalid_credentials`** (line 126-137) asserts the OLD error format:
   ```php
   ->assertJson(['message' => 'Invalid credentials.'])
   ```
   Must be updated to assert the standard `error` format after Task 1 fix.

2. All test classes use `@test` doc-comment annotations (deprecated in PHPUnit 12). Should migrate to `#[Test]` attributes.

3. No test verifies `AuthorizationException` response format (from `Gate::authorize()` failures).

### Test Configuration

- **DB:** SQLite in-memory (`DB_DATABASE=:memory:`)
- **Queue:** Sync (`QUEUE_CONNECTION=sync`)
- **Mail:** Array (`MAIL_MAILER=array`)
- **Rate limiting:** Not faked — tests may hit rate limit thresholds with large test suites
- **AI Service:** Mocked via `$this->mock(AiServiceClient::class, ...)` pattern

---

## SUMMARY OF CRITICAL FINDINGS

| Severity | Issue | Impact | File |
|---|---|---|---|
| CRITICAL | `updateProfile` routing bug — `Student $student` unresolved from route | Profile update completely broken | `StudentController.php:209` |
| CRITICAL | `getStatusBarLabel()` non-existent method in `EmailNotificationService` | Parent email notification crashes at runtime | `EmailNotificationService.php:111` |
| CRITICAL | Login failure returns non-standard error format | API inconsistency, breaks client error handling | `AuthController.php:33` |
| CRITICAL | No `AuthorizationException` handler in exception handler | `Gate::authorize()` failures return wrong format | `bootstrap/app.php:28` |
| HIGH | No location validation in check-in flow | Students can attend from anywhere | `AttendanceController.php:27` |
| HIGH | No student endpoint to check active sessions | Student attendance flow broken | `AttendanceSessionController.php:130` |
| HIGH | Missing `Gate::authorize` on `activeForClass`/`activeNow` | Authorization bypass risk | `AttendanceSessionController.php:130,146` |
| MEDIUM | Duplicate face status endpoints with inconsistent logic | Confusing API, data inconsistency | `StudentController.php:164`, `FaceEnrollmentController.php:192` |
| MEDIUM | Inline `$request->validate()` violates clean architecture | Validation not isolated in Request layer | 7 controllers |
| MEDIUM | `RoleMiddleware` returns non-standard error format | Inconsistent error responses | `RoleMiddleware.php` |
| LOW | Dead `AttendanceSessionStarted` event | Unused code, maintenance burden | `AppServiceProvider.php:7` |

---

*Audit complete. Awaiting approval before implementing changes.*

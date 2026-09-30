# API Contract — Laravel ↔ FastAPI Integration

**Version**: 1.1
**Last Updated**: 2026-09-19
**Base URL**: `https://api.presensi-ai.local/api/v1`

---

## Authentication

All protected endpoints require `Authorization: Bearer <token>` header.
Tokens issued by `/api/v1/login` with `psa_` prefix.

### Token Expiration
- Default: 30 days (43200 minutes)
- Configurable via `SANCTUM_TOKEN_EXPIRATION`

---

## Error Response Format

All error responses follow this envelope:

```json
{
  "error": {
    "code": "ERROR_CODE",
    "message": "Human-readable message",
    "details": {}
  }
}
```

### HTTP Status Codes

| Code | Error Code | Description |
|------|------------|-------------|
| 400 | `BAD_REQUEST` | Malformed request |
| 401 | `UNAUTHENTICATED` | Missing/invalid token |
| 403 | `FORBIDDEN` | Insufficient role/permission |
| 404 | `NOT_FOUND` | Resource not found |
| 405 | `METHOD_NOT_ALLOWED` | HTTP method not supported |
| 422 | `VALIDATION_ERROR` | Validation failed (see `details`) |
| 429 | `RATE_LIMIT_EXCEEDED` | Rate limit hit (see `Retry-After`) |
| 500 | `INTERNAL_SERVER_ERROR` | Unexpected server error |

### Validation Error Details

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The given data was invalid.",
    "details": {
      "field_name": ["Error message 1", "Error message 2"]
    }
  }
}
```

---

## Success Response Format

### Single Resource
```json
{
  "data": { ... },
  "meta": { ... }
}
```

### Collection (Paginated)
```json
{
  "data": [{ ... }, { ... }],
  "meta": {
    "current_page": 1,
    "last_page": 5,
    "per_page": 15,
    "total": 72,
    "from": 1,
    "to": 15
  },
  "links": {
    "first": "https://...?page=1",
    "last": "https://...?page=5",
    "prev": null,
    "next": "https://...?page=2"
  }
}
```

---

## Rate Limiting

Headers on every response:
- `X-RateLimit-Limit`: Max requests per window
- `X-RateLimit-Remaining`: Remaining requests
- `X-RateLimit-Reset`: Unix timestamp when limit resets
- `Retry-After`: Seconds until next request allowed (on 429)

### Limits by Endpoint Group

| Group | Endpoints | Limit | Window |
|-------|-----------|-------|--------|
| `auth` | `/login` | 60 | 1 min |
| `api` | Default API | 120 | 1 min |
| `attendance` | `/attendance/*` | 30 | 1 min |
| `admin` | `/admin/*` | 200 | 1 min |

Configurable via `.env`:
```
RATE_LIMIT_API_MAX=120
RATE_LIMIT_API_DECAY=1
RATE_LIMIT_AUTH_MAX=60
...
```

---

## Endpoints

### Auth

#### POST `/login`
Authenticate user (admin via email, student via NIS).

**Request:**
```json
{
  "identifier": "admin@school.edu | 1234567890",
  "password": "string (min 8)",
  "device_name": "optional string"
}
```

**Response (200):**
```json
{
  "data": {
    "token": "psa_...",
    "user": {
      "id": 1,
      "name": "Admin User",
      "email": "admin@school.edu",
      "role": "admin",
      "email_verified_at": "2026-01-15T10:30:00Z",
      "created_at": "2026-01-01T00:00:00Z",
      "student": null
    }
  },
  "meta": {}
}
```

#### POST `/logout`
Revoke current access token.

**Response (200):**
```json
{
  "data": { "message": "Logged out successfully." },
  "meta": {}
}
```

#### GET `/me`
Get current authenticated user.

**Response (200):**
```json
{
  "data": {
    "id": 2,
    "name": "Student Name",
    "email": "student@school.edu",
    "role": "student",
    "email_verified_at": null,
    "created_at": "2026-01-10T00:00:00Z",
    "student": {
      "id": 1,
      "nis": "1234567890",
      "nisn": "123456789012",
      "class_id": 3,
      "status": "active"
    }
  },
  "meta": {}
}
```

---

## Face Enrollment & Verification

### POST `/student/face/enroll`

Enroll or update a student's face embedding. Requires authenticated student token.

**Request:**
```json
{
  "face_image": "data:image/jpeg;base64,/9j/4AAQ..."
}
```

**Response (200):**
```json
{
  "data": {
    "student": { "id": 1, "nis": "1234567890", ... },
    "enrollment": {
      "success": true,
      "status": "active",
      "message": "Face enrollment completed successfully.",
      "student_id": 1,
      "embedding_id": 5,
      "quality_score": 0.85,
      "dimension": 512
    }
  },
  "meta": { "message": "Face enrollment completed successfully." }
}
```

**Response (422 — low quality):**
```json
{
  "data": {
    "student": { ... },
    "enrollment": {
      "success": true,
      "status": "pending",
      "message": "Face enrolled but quality below threshold.",
      ...
    }
  }
}
```

### GET `/student/face/status`

Get face enrollment status for the authenticated student.

**Response (200):**
```json
{
  "data": {
    "student_id": 1,
    "face_registered": true,
    "face_ready": true,
    "embedding_id": 5,
    "quality_score": 0.850,
    "enrollment_count": 1,
    "is_active": true,
    "enrolled_at": "2026-09-18T10:30:00Z",
    "message": "Face registration completed."
  }
}
```

### POST `/student/check-in` (with face image)

When `face_image` is provided, the attendance record is created with status `provisional` and the AI verification is queued asynchronously.

**Request:**
```json
{
  "session_id": 5,
  "face_image": "data:image/jpeg;base64,/9j/4AAQ...",
  "latitude": -4.12345,
  "longitude": 119.56789,
  "school_location_id": 2
}
```

**Response (201):**
```json
{
  "data": {
    "record": { ... },
    "queue": { ... },
    "already_recorded": false
  },
  "meta": { "message": "Check-in successful." }
}
```

---

## FastAPI Integration Contract

### Face Verification Endpoint (FastAPI)

**Endpoint**: `POST /face/verify` (FastAPI service)

**Request from Laravel Queue Worker:**
```json
{
  "student_id": 123,
  "face_image_base64": "data:image/jpeg;base64,/9j/4AAQ...",
  "reference_embedding": [0.123, 0.456, ...],  // 512-dim vector from face_embeddings table
  "embedding_dimension": 512,
  "metadata": {
    "queue_id": 456,
    "record_id": 789,
    "session_id": 456,
    "attendance_date": "2026-09-18",
    "captured_at": "2026-09-18T08:15:00Z",
    "latitude": -4.12345,
    "longitude": 119.56789
  },
  "timestamp": "2026-09-18T10:30:00Z"
}
```

**Response from FastAPI:**
```json
{
  "matched": true,
  "similarity": 0.94,
  "liveness_score": 0.98,
  "liveness_passed": true,
  "face_detected": true,
  "face_count": 1,
  "face_quality": 0.90,
  "processing_time_ms": 245,
  "model_version": "insightface_buffalo_l"
}
```

### Face Embedding Extraction Endpoint (FastAPI)

**Endpoint**: `POST /face/embed` (FastAPI service)

**Request from Laravel Enrollment Controller:**
```json
{
  "face_image_base64": "data:image/jpeg;base64,/9j/4AAQ..."
}
```

**Response from FastAPI:**
```json
{
  "embedding": [0.123, 0.456, ...],
  "dimension": 512,
  "quality_score": 0.85,
  "face_count": 1,
  "model_version": "insightface_buffalo_l"
}
```

### Laravel Queue Job Payload

```php
// ProcessAttendanceQueueJob payload
[
  'student_id' => 123,
  'session_id' => 456,
  'school_location_id' => 789,
  'attendance_date' => '2026-09-18',
  'payload' => [
    'face_image_base64' => '...',
    'latitude' => -4.12345,
    'longitude' => 119.56789,
    'record_id' => 1,
    'reference_embedding' => [0.123, 0.456, ...],
    'embedding_dimension' => 512,
  ],
]
```

### Expected Laravel → FastAPI Flow

1. Laravel validates location (Haversine) → saves to `attendance_queue` (pending)
2. Attendance record created with status `provisional` (awaiting AI verification)
3. Queue worker dispatches `ProcessAttendanceQueueJob`
4. Job loads student's `FaceEmbedding` reference_embedding from database
5. Job sends payload to FastAPI `/face/verify` with reference_embedding + face_image_base64
6. FastAPI returns verification result (matched, similarity, liveness)
7. Job updates `attendance_records` status: `present` (if matched + liveness passed) or `absent` (if failed)
8. Job updates `attendance_queue` (completed)
9. Event `AttendanceRecorded` fires → email notification to parent

---

## Data Models (Reference)

### User
```json
{
  "id": 1,
  "name": "string",
  "email": "string",
  "role": "admin|student",
  "email_verified_at": "ISO8601|null",
  "created_at": "ISO8601"
}
```

### Student
```json
{
  "id": 1,
  "user_id": 1,
  "class_id": 3,
  "parent_id": 5,
  "nis": "1234567890",
  "nisn": "123456789012",
  "birth_date": "2010-05-15",
  "gender": "M|F",
  "address": "string",
  "phone": "string",
  "enrollment_date": "2024-07-01",
  "status": "active|inactive|graduated"
}
```

### AttendanceRecord
```json
{
  "id": 1,
  "student_id": 1,
  "session_id": 5,
  "school_location_id": 2,
    "status": "present|late|absent|sick|permission|provisional",
  "check_in_at": "ISO8601",
  "check_out_at": "ISO8601|null",
  "latitude": -4.12345,
  "longitude": 119.56789,
  "face_verified": true,
  "similarity_score": 0.94,
  "liveness_score": 0.98,
  "verified_by": 1,
  "created_at": "ISO8601"
}
```

### SchoolLocation
```json
{
  "id": 1,
  "name": "Main Gate",
  "latitude": -4.12345,
  "longitude": 119.56789,
  "radius_meters": 100,
  "is_active": true
}
```

---

## Webhooks / Events (Future)

| Event | Payload | Description |
|-------|---------|-------------|
| `attendance.recorded` | AttendanceRecord | Student checked in/out |
| `attendance.failed` | AttendanceQueue | Face verification failed |
| `student.enrolled` | Student | New student registered |

---

## Versioning

- URL versioning: `/api/v1/`
- Breaking changes → new version
- Deprecation notice: 3 months via `Sunset` header

---

## Security

- All endpoints: HTTPS only
- Face embeddings: AES-256 encrypted at rest
- API keys for Laravel ↔ FastAPI: `X-API-Key` header
- CORS: Restricted to known frontend origins
- Audit log: All admin actions logged
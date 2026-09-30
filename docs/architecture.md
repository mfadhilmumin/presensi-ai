# Arsitektur Sistem Presensi Siswa Berbasis Face Recognition

## Overview

Sistem presensi sekolah dengan dua aktor utama: **Admin** dan **Siswa**. Menggunakan arsitektur microservice terpisah antara Backend (Laravel) dan AI Service (FastAPI).

## High-Level Architecture

```
┌─────────────────────────────────────────────────────────────────┐
│                        LARAVEL 12 (Monolith API)                │
├─────────────────────────────────────────────────────────────────┤
│  ┌──────────────┐ ┌──────────────┐ ┌──────────────┐ ┌────────┐ │
│  │ Auth & ACL   │ │ Student Mgmt │ │ Attendance   │ │ Queue  │ │
│  │ (Sanctum)    │ │ (CRUD, Foto) │ │ (Check-in/out)│ │ Worker │ │
│  └──────────────┘ └──────────────┘ └──────────────┘ └────────┘ │
│  ┌──────────────┐ ┌──────────────┐ ┌──────────────┐ ┌────────┐ │
│  │ Location     │ │ Notification │ │ Reporting    │ │ Config │ │
│  │ Validation   │ │ (Email/SMTP) │ │ (Export/PDF) │ │ System │ │
│  └──────────────┘ └──────────────┘ └──────────────┘ └────────┘ │
└─────────────────────────────────────────────────────────────────┘
                              │ HTTP/REST
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                    PYTHON FASTAPI (ML Service)                  │
├─────────────────────────────────────────────────────────────────┤
│  ┌──────────────┐ ┌──────────────┐ ┌──────────────┐ ┌────────┐ │
│  │ Face         │ │ Liveness     │ │ Embedding    │ │ Health │ │
│  │ Detection    │ │ Detection    │ │ Extraction   │ │ Check  │ │
│  │ (MediaPipe)  │ │ (MediaPipe + │ │ (InsightFace)│ │        │ │
│  │              │ │  Texture)    │ │              │ │        │ │
│  └──────────────┘ └──────────────┘ └──────────────┘ └────────┘ │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────────┐
│                      POSTGRESQL (Primary DB)                    │
├─────────────────────────────────────────────────────────────────┤
│  users, students, classes, attendances, attendance_queues,     │
│  face_embeddings (BYTEA/VECTOR), locations, notifications,     │
│  audit_logs, settings                                           │
└─────────────────────────────────────────────────────────────────┘
```

## Technology Stack

| Layer | Technology | Version |
|-------|------------|---------|
| Backend Framework | Laravel | 12.x |
| Language | PHP | 8.4 |
| Database | PostgreSQL | 15+ |
| AI Service Framework | FastAPI | 0.109+ |
| Face Detection | MediaPipe | 0.10+ |
| Face Recognition | InsightFace (buffalo_l) | 0.7+ |
| Liveness Detection | MediaPipe + Custom CNN | - |
| Model Runtime | ONNX Runtime | 1.16+ |
| Queue | Laravel Database Queue | - |
| Email | SMTP (Mailgun/SendGrid) | - |
| Auth | Laravel Sanctum | - |

## Service Boundaries

### Laravel (Backend) Responsibilities
- User authentication & authorization (Sanctum)
- Student/Parent/Class CRUD management
- Attendance session configuration
- Attendance queue management (async processing)
- Location validation (Haversine formula)
- Email notification dispatch
- Reporting & data export
- API gateway for frontend

### FastAPI (AI Service) Responsibilities
- Face detection & alignment (MediaPipe)
- Face embedding extraction (InsightFace ArcFace)
- Liveness detection (blink, head pose, texture analysis)
- Face verification (cosine similarity)
- Health monitoring & model status

## Data Flow: Attendance Check-in

```
1. Siswa buka aplikasi → Capture foto wajah + GPS
2. Laravel: Validasi lokasi (Haversine) → Simpan ke attendance_queue (pending)
3. Queue Worker: Kirim payload ke FastAPI /face/verify
4. FastAPI: Detect → Align → Embedding → Liveness → Match
5. FastAPI: Return {matched: bool, similarity: float, liveness: float}
6. Queue Worker: Update attendance_records + attendance_queue (completed)
7. Event: AttendanceRecorded → Listener: Send email to parent
8. Laravel: Return response ke Siswa
```

## Security Considerations

- Face embeddings encrypted at rest (AES-256)
- API keys for Laravel ↔ FastAPI communication
- Rate limiting on attendance endpoints
- Input validation on all endpoints
- Audit logging for admin actions
- GDPR-compliant data retention policies

## Scalability Patterns

- Horizontal scaling: Multiple FastAPI workers behind load balancer
- Queue workers: Horizontal scaling via supervisor
- Database: Read replicas for reporting
- Caching: Redis for session/config (future)
- CDN: For frontend assets (future)

## Deployment Architecture

```
┌─────────────┐     ┌─────────────┐     ┌─────────────┐
│   Nginx     │────▶│  Laravel    │────▶│ PostgreSQL  │
│  (Reverse   │     │  (PHP-FPM)  │     │  (Primary)  │
│   Proxy)    │     │             │     │             │
└─────────────┘     └─────────────┘     └─────────────┘
                           │
                           ▼
                    ┌─────────────┐     ┌─────────────┐
                    │   Redis     │     │  FastAPI    │
                    │  (Queue/    │     │  (Docker/   │
                    │   Cache)    │     │   K8s)      │
                    └─────────────┘     └─────────────┘
```

## Authentication Strategy

The system uses Laravel Sanctum.

Authentication:

Admin:
- Email + Password

Student:
- NIS + Password

Token:
- Sanctum Personal Access Token

Token expiration:
- 30 days

Guards:

Web:
- Laravel session authentication

API:
- Sanctum token authentication
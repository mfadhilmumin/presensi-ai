# PROJECT CONTEXT DOCUMENT

## Project

AI-Based Student Attendance System with:

- Face Recognition
- Liveness Detection
- Location Validation
- Attendance Queue
- Email Notification


## Institution

MAN 3 Bone


## Current Architecture

Backend:
Laravel 12
PHP 8.4


Database:
PostgreSQL 15
pgvector


AI Service:

Python FastAPI

OpenCV
InsightFace
MediaPipe
ONNX Runtime


## Current Phase

Phase 3 — AI Service Foundation & Laravel Integration.

Phase 0–2 (Database Foundation, Laravel Foundation, API Polish) completed:
- PostgreSQL configured
- pgvector enabled
- migrations completed
- seeders completed
- Laravel models, controllers, services, policies, resources, routes
- API contract, validation, rate limiting, auth, documentation

Phase 3 (in progress):
- FastAPI ai-service: `/health`, `/face/detect`, `/face/embed`, `/face/liveness`, `/face/verify`
- Laravel `FaceEnrollmentService` + `FaceEnrollmentController` + `EnrollFaceRequest`
- `AiServiceClient::extractEmbedding()` for face enrollment
- `ProcessAttendanceQueueJob` updated to pass `reference_embedding` and set AI-driven record status
- `AttendanceService::initiateCheckIn()` creates `provisional` records when face image provided
- 59 Python tests passing
- 30 Laravel tests passing (130 assertions)


## Rules

Do not change architecture.

Read this document before coding.

Do not create large features without approval.
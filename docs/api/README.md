# API Documentation

## Structure

```
docs/api/
├── README.md           # This file
├── API_CONTRACT.md     # Full API contract for Laravel ↔ FastAPI integration
└── openapi.yaml        # OpenAPI 3.0 spec (future)
```

## Quick Reference

### Base URL
```
Local:  http://localhost:8000/api/v1
Prod:   https://api.presensi-ai.local/api/v1
```

### Authentication
```
Authorization: Bearer psa_<token>
```

### Common Headers
```
Accept: application/json
Content-Type: application/json
X-RateLimit-Limit: 120
X-RateLimit-Remaining: 119
X-RateLimit-Reset: 1726656000
```

### Error Format
```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The given data was invalid.",
    "details": { "field": ["message"] }
  }
}
```

## Endpoints Summary

| Method | Endpoint | Auth | Rate Limit | Description |
|--------|----------|------|------------|-------------|
| POST | `/login` | ❌ | auth (60/min) | Login with email or NIS |
| POST | `/logout` | ✅ | api (120/min) | Logout current token |
| GET | `/me` | ✅ | api (120/min) | Current user profile |

## Testing

Run auth tests:
```bash
php artisan test tests/Feature/Api/V1/Auth/AuthTest.php
```

## FastAPI Integration

See [API_CONTRACT.md](API_CONTRACT.md) for:
- Face verification endpoint contract
- Queue job payload structure
- Data flow between Laravel and FastAPI
- Shared data models

## Environment Variables

```env
# Sanctum
SANCTUM_TOKEN_EXPIRATION=43200
SANCTUM_TOKEN_PREFIX=psa_

# Rate Limiting
RATE_LIMIT_API_MAX=120
RATE_LIMIT_API_DECAY=1
RATE_LIMIT_AUTH_MAX=60
RATE_LIMIT_AUTH_DECAY=1
RATE_LIMIT_ATTENDANCE_MAX=30
RATE_LIMIT_ATTENDANCE_DECAY=1
RATE_LIMIT_ADMIN_MAX=200
RATE_LIMIT_ADMIN_DECAY=1
```
"""
FastAPI application entry point.

AI Service for the Presensi AI Student Attendance System.
Provides face detection, embedding extraction, liveness detection, and face verification.
"""
import time
from fastapi import FastAPI, Request
from fastapi.responses import JSONResponse
from starlette.exceptions import HTTPException as StarletteHTTPException

from app.core.config import settings
from app.core.logging import logger
from app.api.routes import health, face

app = FastAPI(
    title="Presensi AI — Face Recognition Service",
    description="FastAPI service for face detection, embedding, liveness, and verification.",
    version="1.0.0",
    docs_url="/docs",
    redoc_url="/redoc",
    openapi_url="/openapi.json",
)

# Include routers
app.include_router(health.router)
app.include_router(face.router)

_start_time = time.time()


@app.on_event("startup")
def startup_event():
    """Initialize on startup."""
    logger.info("AI Service starting up")
    logger.info(f"Model directory: {settings.MODEL_DIR}")
    logger.info(f"Embedding dimension: {settings.EMBEDDING_DIMENSION}")
    logger.info(f"Similarity threshold: {settings.SIMILARITY_THRESHOLD}")
    logger.info(f"Liveness threshold: {settings.LIVENESS_THRESHOLD}")


@app.on_event("shutdown")
def shutdown_event():
    """Cleanup on shutdown."""
    logger.info("AI Service shutting down")


@app.exception_handler(StarletteHTTPException)
async def http_exception_handler(request: Request, exc: StarletteHTTPException):
    """
    Custom HTTP exception handler.

    FastAPI/Starlette wraps HTTPException.detail in a {"detail": ...} envelope.
    This handler unwraps it and returns the contract-compliant
    {"error": {"code", "message", "details"}} format directly.
    """
    detail = exc.detail

    # If detail is already the error envelope format, pass through
    if isinstance(detail, dict) and "error" in detail:
        content = detail
    elif isinstance(detail, dict) and "code" in detail and "message" in detail:
        content = {"error": detail}
    else:
        # Fallback for unexpected formats
        content = {"error": {"code": "ERROR", "message": str(detail), "details": {}}}

    return JSONResponse(
        status_code=exc.status_code,
        content=content,
    )


@app.exception_handler(Exception)
async def global_exception_handler(request: Request, exc: Exception):
    """Global exception handler — ensures no biometric data is logged."""
    logger.error(f"Unhandled exception on {request.url.path}: {type(exc).__name__}: {exc}")
    return JSONResponse(
        status_code=500,
        content={
            "error": {
                "code": "INTERNAL_ERROR",
                "message": "An internal error occurred.",
                "details": {},
            }
        },
    )

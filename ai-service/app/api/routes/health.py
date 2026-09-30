"""
Health check endpoint.
Public endpoint — does not require API key.
"""
import time
from fastapi import APIRouter, HTTPException
from app.schemas.health import HealthResponse
from app.core.config import settings
from app.core.logging import logger

router = APIRouter()

_start_time = time.time()


@router.get("/health", response_model=HealthResponse, tags=["health"])
def health_check():
    """Check AI service health and model readiness."""
    from app.services.model_registry import model_registry

    try:
        model_status = model_registry.get_status()
        ready = model_status.get("embedding_model_loaded", False) or \
                model_status.get("face_detector_ready", False)

        if not ready:
            logger.warning("Health check: model not ready")
            raise HTTPException(
                status_code=503,
                detail={
                    "error": {
                        "code": "MODEL_UNAVAILABLE",
                        "message": "AI model is not loaded or ready.",
                        "details": model_status,
                    }
                },
            )

        return HealthResponse(
            status="ok",
            version="1.0.0",
            models=model_status,
            uptime_seconds=round(time.time() - _start_time, 2),
        )

    except HTTPException:
        raise
    except Exception as e:
        logger.error(f"Health check error: {e}")
        raise HTTPException(
            status_code=503,
            detail={
                "error": {
                    "code": "MODEL_UNAVAILABLE",
                    "message": "AI model is not loaded or ready.",
                    "details": {"error": str(e)},
                }
            },
        )

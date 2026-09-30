"""
Face API routes — /face/detect, /face/embed, /face/enroll, /face/liveness, /face/verify.

All biometric endpoints require X-API-Key authentication.
"""
import logging
from fastapi import APIRouter, Depends, HTTPException, status
from pydantic import ValidationError

from app.core.config import settings
from app.core.security import get_api_key
from app.schemas.face import (
    FaceRequest,
    FaceVerifyRequest,
    FaceVerifyResponse,
    FaceDetectResponse,
    FaceEmbedResponse,
    FaceEnrollResponse,
    FaceLivenessResponse,
)
from app.schemas.common import ErrorResponse
from app.services.face_verifier import FaceVerifier
from app.services.image_processor import ImageProcessor
from app.services.model_registry import model_registry

logger = logging.getLogger("app")
router = APIRouter(prefix="/face", tags=["face"])

# Singleton verifier instance
_verifier: FaceVerifier = None


def get_verifier() -> FaceVerifier:
    global _verifier
    if _verifier is None:
        _verifier = FaceVerifier()
    return _verifier


@router.post("/detect", response_model=FaceDetectResponse, responses={
    400: {"description": "Invalid image", "content": {"application/json": {"examples": {}}}},
    401: {"description": "Unauthorized"},
})
def detect_face(request: FaceRequest, api_key: str = Depends(get_api_key)):
    """Detect faces in an image."""
    verifier = get_verifier()
    try:
        result = verifier.detect_face(request.face_image_base64)
    except ValueError as e:
        error_code = "INVALID_IMAGE"
        if "base64" in str(e).lower():
            error_code = "INVALID_IMAGE"
        return _error_response(error_code, str(e), 400)
    except Exception as e:
        logger.error(f"Detect error: {e}")
        return _error_response("INTERNAL_ERROR", str(e), 500)

    if "error" in result:
        return _error_response(
            result["error"]["code"],
            result["error"]["message"],
            400,
        )

    return FaceDetectResponse(
        face_detected=result["face_detected"],
        face_count=result["face_count"],
        faces=[
            {
                "bbox": f["bbox"],
                "landmarks": f["landmarks"],
                "quality_score": f["quality_score"],
            }
            for f in result.get("faces", [])
        ],
    )


@router.post("/embed", response_model=FaceEmbedResponse, responses={
    400: {"description": "No face or invalid image"},
    401: {"description": "Unauthorized"},
})
def extract_embedding(request: FaceRequest, api_key: str = Depends(get_api_key)):
    """Extract face embedding from an image."""
    verifier = get_verifier()
    try:
        result = verifier.extract_embedding(request.face_image_base64)
    except ValueError as e:
        return _error_response("INVALID_IMAGE", str(e), 400)
    except Exception as e:
        logger.error(f"Embed error: {e}")
        return _error_response("INTERNAL_ERROR", str(e), 500)

    if "error" in result:
        return _error_response(
            result["error"]["code"],
            result["error"]["message"],
            400,
        )

    return FaceEmbedResponse(
        embedding=result["embedding"],
        dimension=result["dimension"],
        quality_score=result["quality_score"],
        face_count=result["face_count"],
        model_version=result["model_version"],
        model_mode=result.get("model_mode", model_registry.model_mode),
    )


@router.post("/enroll", response_model=FaceEnrollResponse, responses={
    400: {"description": "No face, multiple faces, or quality below threshold"},
    401: {"description": "Unauthorized"},
})
def enroll_face(request: FaceRequest, api_key: str = Depends(get_api_key)):
    """Enroll a face: detection → embedding → quality check. Returns embedding vector."""
    verifier = get_verifier()
    try:
        result = verifier.enroll(request.face_image_base64)
    except ValueError as e:
        return _error_response("INVALID_IMAGE", str(e), 400)
    except Exception as e:
        logger.error(f"Enroll error: {e}")
        return _error_response("INTERNAL_ERROR", str(e), 500)

    if "error" in result:
        return _error_response(
            result["error"]["code"],
            result["error"]["message"],
            400,
        )

    return FaceEnrollResponse(
        embedding=result["embedding"],
        dimension=result["dimension"],
        quality_score=result["quality_score"],
        success=result["success"],
        model_mode=result.get("model_mode", model_registry.model_mode),
    )


@router.post("/liveness", response_model=FaceLivenessResponse, responses={
    400: {"description": "No face detected"},
    401: {"description": "Unauthorized"},
})
def detect_liveness(request: FaceRequest, api_key: str = Depends(get_api_key)):
    """Detect liveness in a face image."""
    verifier = get_verifier()
    try:
        result = verifier.detect_liveness(request.face_image_base64)
    except ValueError as e:
        return _error_response("INVALID_IMAGE", str(e), 400)
    except Exception as e:
        logger.error(f"Liveness error: {e}")
        return _error_response("INTERNAL_ERROR", str(e), 500)

    if "error" in result:
        return _error_response(
            result["error"]["code"],
            result["error"]["message"],
            400,
        )

    return FaceLivenessResponse(
        is_live=result["is_live"],
        liveness_score=result["liveness_score"],
        details=result["details"],
    )


@router.post("/verify", response_model=FaceVerifyResponse, responses={
    400: {"description": "No face, multiple faces, or dimension mismatch"},
    401: {"description": "Unauthorized"},
    503: {"description": "Model unavailable"},
})
def verify_face(request: FaceVerifyRequest, api_key: str = Depends(get_api_key)):
    """Verify a face against a reference embedding."""
    verifier = get_verifier()
    try:
        result = verifier.verify(
            request.face_image_base64,
            request.reference_embedding,
            request.embedding_dimension,
        )
    except ValueError as e:
        return _error_response("INVALID_IMAGE", str(e), 400)
    except Exception as e:
        logger.error(f"Verify error: {e}")
        return _error_response("INTERNAL_ERROR", str(e), 500)

    # Check if error response
    if "error" in result:
        error_code = result["error"]["code"]
        status_code = 400 if error_code not in ("MODEL_UNAVAILABLE",) else 503
        return _error_response(error_code, result["error"]["message"], status_code, result["error"]["details"])

    return FaceVerifyResponse(
        matched=result["matched"],
        similarity=result["similarity"],
        liveness_score=result["liveness_score"],
        liveness_passed=result["liveness_passed"],
        face_detected=result["face_detected"],
        face_count=result["face_count"],
        face_quality=result["face_quality"],
        processing_time_ms=result["processing_time_ms"],
        model_version=result["model_version"],
        model_mode=result.get("model_mode", model_registry.model_mode),
    )


def _error_response(code: str, message: str, status_code: int = 400, details=None):
    """Return standardized error HTTP response."""
    raise HTTPException(
        status_code=status_code,
        detail={
            "error": {
                "code": code,
                "message": message,
                "details": details or {},
            }
        },
    )

"""
Common schemas used across all endpoints.
"""
from pydantic import BaseModel, Field
from typing import Any, Optional, Dict


class ErrorDetail(BaseModel):
    code: str
    message: str
    details: Optional[Dict[str, Any]] = None


class ErrorResponse(BaseModel):
    error: ErrorDetail


class BaseErrorResponse:
    """Factory for standard error responses matching the FastAPI contract."""

    @staticmethod
    def no_face_detected() -> Dict[str, Any]:
        return {
            "error": {
                "code": "NO_FACE_DETECTED",
                "message": "No face detected in the provided image.",
                "details": {"face_count": 0},
            }
        }

    @staticmethod
    def multiple_faces(count: int) -> Dict[str, Any]:
        return {
            "error": {
                "code": "MULTIPLE_FACES",
                "message": f"Multiple faces ({count}) detected. Exactly one face is required.",
                "details": {"face_count": count},
            }
        }

    @staticmethod
    def invalid_image(reason: str) -> Dict[str, Any]:
        return {
            "error": {
                "code": "INVALID_IMAGE",
                "message": reason,
                "details": {},
            }
        }

    @staticmethod
    def dimension_mismatch(actual: int, expected: int) -> Dict[str, Any]:
        return {
            "error": {
                "code": "DIMENSION_MISMATCH",
                "message": f"Embedding dimension mismatch: got {actual}, expected {expected}.",
                "details": {"actual": actual, "expected": expected},
            }
        }

    @staticmethod
    def model_unavailable() -> Dict[str, Any]:
        return {
            "error": {
                "code": "MODEL_UNAVAILABLE",
                "message": "AI model is not loaded or ready.",
                "details": {},
            }
        }

    @staticmethod
    def internal_error(message: str = "An internal error occurred.") -> Dict[str, Any]:
        return {
            "error": {
                "code": "INTERNAL_ERROR",
                "message": message,
                "details": {},
            }
        }

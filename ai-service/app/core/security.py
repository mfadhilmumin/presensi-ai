"""
Security module for API key validation.
"""
import os
from fastapi import Security, HTTPException, status
from fastapi.security.api_key import APIKeyHeader

from app.core.config import settings

# API key header dependency — required for biometric endpoints
api_key_header = APIKeyHeader(name=settings.API_KEY_HEADER, auto_error=False)


def get_api_key(
    api_key: str = Security(api_key_header),
):
    """Validate API key for biometric endpoints. Returns the key if valid."""
    expected_key = settings.API_KEY

    if not expected_key or expected_key == "dev-secret-key-change-me":
        # In development mode without a configured key, allow access but log warning
        import logging
        logging.getLogger("app").warning(
            "AI_SERVICE_API_KEY not configured — running in insecure mode"
        )
        return api_key

    if api_key is None or api_key != expected_key:
        raise HTTPException(
            status_code=status.HTTP_401_UNAUTHORIZED,
            detail={
                "error": {
                    "code": "UNAUTHORIZED",
                    "message": "Invalid or missing API key.",
                    "details": {},
                }
            },
        )

    return api_key

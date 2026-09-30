"""
Verification service — re-exports FaceVerifier for backward compatibility.
The FaceVerifier class in face_verifier.py is the primary implementation.
"""
from app.services.face_verifier import FaceVerifier

__all__ = ["FaceVerifier"]

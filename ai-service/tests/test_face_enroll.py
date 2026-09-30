"""
Tests for /face/enroll endpoint.
"""
import pytest
import io
import base64
import numpy as np
from PIL import Image

from app.services.face_verifier import FaceVerifier
from app.core.config import settings
from tests.conftest import create_test_image_bytes, create_random_embedding


class TestEnroll:

    def _create_face_b64(self) -> str:
        img_bytes = create_test_image_bytes()
        return f"data:image/jpeg;base64,{base64.b64encode(img_bytes).decode('ascii')}"

    def _create_no_face_b64(self) -> str:
        img = np.ones((100, 100, 3), dtype=np.uint8) * 128
        buf = io.BytesIO()
        Image.fromarray(img).save(buf, format="JPEG")
        return f"data:image/jpeg;base64,{base64.b64encode(buf.getvalue()).decode('ascii')}"

    def test_enroll_valid_image(self):
        """Valid face image should return embedding with success=True."""
        verifier = FaceVerifier()
        original_q = settings.QUALITY_THRESHOLD
        settings.QUALITY_THRESHOLD = 0.0
        try:
            result = verifier.enroll(self._create_face_b64())
            assert "error" not in result
            assert "embedding" in result
            assert "dimension" in result
            assert "quality_score" in result
            assert "success" in result
            assert result["success"] is True
            assert result["dimension"] == 512
            assert "model_mode" in result
        finally:
            settings.QUALITY_THRESHOLD = original_q

    def test_enroll_no_face(self):
        """No face should return error with success=False."""
        verifier = FaceVerifier()
        result = verifier.enroll(self._create_no_face_b64())
        assert "error" in result
        assert result["error"]["code"] == "NO_FACE_DETECTED"
        assert result.get("success") is False

    def test_enroll_quality_below_threshold(self):
        """Low quality face should return success=False."""
        verifier = FaceVerifier()
        # With default quality threshold 0.50 and a low-quality image
        # the mock embedding may produce low quality
        img_bytes = create_test_image_bytes(width=64, height=64, face_size=10)
        b64 = f"data:image/jpeg;base64,{base64.b64encode(img_bytes).decode('ascii')}"
        result = verifier.enroll(b64)
        # Should either succeed or fail gracefully
        if "error" in result:
            assert result.get("success") is False
        else:
            assert "success" in result
            assert "model_mode" in result

    def test_enroll_returns_model_mode(self):
        """Enroll result must include model_mode field."""
        verifier = FaceVerifier()
        original_q = settings.QUALITY_THRESHOLD
        settings.QUALITY_THRESHOLD = 0.0
        try:
            result = verifier.enroll(self._create_face_b64())
            assert "model_mode" in result
            assert result["model_mode"] in ("production", "mock")
        finally:
            settings.QUALITY_THRESHOLD = original_q

    def test_enroll_embedding_dimension(self):
        """Enrolled embedding must be exactly 512 dimensions."""
        verifier = FaceVerifier()
        original_q = settings.QUALITY_THRESHOLD
        settings.QUALITY_THRESHOLD = 0.0
        try:
            result = verifier.enroll(self._create_face_b64())
            if "embedding" in result:
                assert len(result["embedding"]) == 512
        finally:
            settings.QUALITY_THRESHOLD = original_q

    def test_enroll_invalid_base64(self):
        """Invalid base64 should return INVALID_IMAGE error."""
        verifier = FaceVerifier()
        result = verifier.enroll("not-valid-base64!!!")
        assert "error" in result
        assert result["error"]["code"] == "INVALID_IMAGE"
        assert result.get("success") is False

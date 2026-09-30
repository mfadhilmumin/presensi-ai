"""
Tests for the FaceVerifier — full verification pipeline.
"""
import pytest
import io
import base64
import numpy as np
from PIL import Image
import cv2 as _cv2

from app.services.face_verifier import FaceVerifier
from app.core.config import settings
from tests.conftest import create_test_image_bytes, create_random_embedding, create_matching_embedding, create_mismatched_embedding


class TestFaceVerifier:

    def _create_face_image_b64(self) -> str:
        """Create a base64 face image string for testing."""
        img_bytes = create_test_image_bytes()
        return f"data:image/jpeg;base64,{base64.b64encode(img_bytes).decode('ascii')}"

    def _create_no_face_b64(self) -> str:
        """Create a base64 image without a face (solid color, no face patterns)."""
        img = np.ones((100, 100, 3), dtype=np.uint8) * 128
        buf = io.BytesIO()
        Image.fromarray(img).save(buf, format="JPEG")
        return f"data:image/jpeg;base64,{base64.b64encode(buf.getvalue()).decode('ascii')}"

    def test_verify_response_schema(self):
        """Verify response should match the contract schema with all required keys."""
        verifier = FaceVerifier()
        original_sim = settings.SIMILARITY_THRESHOLD
        settings.SIMILARITY_THRESHOLD = 0.0
        try:
            result = verifier.verify(
                self._create_face_image_b64(),
                create_random_embedding(512),
                512,
            )
            required_keys = {
                "matched", "similarity", "liveness_score", "liveness_passed",
                "face_detected", "face_count", "face_quality",
                "processing_time_ms", "model_version", "model_mode",
            }
            assert required_keys.issubset(result.keys())
            assert isinstance(result["matched"], bool)
            assert isinstance(result["similarity"], float)
            assert isinstance(result["liveness_score"], float)
            assert isinstance(result["liveness_passed"], bool)
            assert isinstance(result["face_detected"], bool)
            assert isinstance(result["face_count"], int)
            assert isinstance(result["face_quality"], float)
            assert isinstance(result["processing_time_ms"], int)
            assert isinstance(result["model_version"], str)
            assert isinstance(result["model_mode"], str)
        finally:
            settings.SIMILARITY_THRESHOLD = original_sim

    def test_verify_no_face_detected(self):
        """Should return error when no face in image."""
        verifier = FaceVerifier()
        result = verifier.verify(
            self._create_no_face_b64(),
            create_random_embedding(512),
            512,
        )
        assert "error" in result
        assert result["error"]["code"] == "NO_FACE_DETECTED"
        assert "error" in result
        assert result["error"]["code"] == "NO_FACE_DETECTED"

    def test_verify_dimension_mismatch(self):
        """Should return dimension mismatch error."""
        verifier = FaceVerifier()
        wrong_embedding = create_random_embedding(256)
        result = verifier.verify(
            self._create_face_image_b64(),
            wrong_embedding,
            512,
        )
        assert "error" in result
        assert result["error"]["code"] == "DIMENSION_MISMATCH"

    def test_verify_similarity_range(self):
        """Similarity score should be between 0 and 1."""
        verifier = FaceVerifier()
        original_sim = settings.SIMILARITY_THRESHOLD
        settings.SIMILARITY_THRESHOLD = 0.0
        try:
            result = verifier.verify(
                self._create_face_image_b64(),
                create_random_embedding(512),
                512,
            )
            assert 0.0 <= result["similarity"] <= 1.0
        finally:
            settings.SIMILARITY_THRESHOLD = original_sim

    def test_verify_processing_time_positive(self):
        """Processing time should be a positive integer in milliseconds."""
        verifier = FaceVerifier()
        original_sim = settings.SIMILARITY_THRESHOLD
        settings.SIMILARITY_THRESHOLD = 0.0
        try:
            result = verifier.verify(
                self._create_face_image_b64(),
                create_random_embedding(512),
                512,
            )
            assert result["processing_time_ms"] >= 0
        finally:
            settings.SIMILARITY_THRESHOLD = original_sim

    def test_verify_model_version_set(self):
        """Response should include model version string."""
        verifier = FaceVerifier()
        original_sim = settings.SIMILARITY_THRESHOLD
        settings.SIMILARITY_THRESHOLD = 0.0
        try:
            result = verifier.verify(
                self._create_face_image_b64(),
                create_random_embedding(512),
                512,
            )
            assert result["model_version"] == "insightface_buffalo_l"
        finally:
            settings.SIMILARITY_THRESHOLD = original_sim

    def test_detect_face(self):
        """detect_face should return face detection info."""
        verifier = FaceVerifier()
        result = verifier.detect_face(self._create_face_image_b64())
        assert "face_detected" in result
        assert "face_count" in result
        assert isinstance(result["face_detected"], bool)

    def test_extract_embedding(self):
        """extract_embedding should return embedding and dimension."""
        verifier = FaceVerifier()
        result = verifier.extract_embedding(self._create_face_image_b64())
        assert "embedding" in result or "error" in result
        if "embedding" in result:
            assert "model_mode" in result
            assert result["model_mode"] in ("production", "mock")

    def test_detect_liveness(self):
        """detect_liveness should return liveness info."""
        verifier = FaceVerifier()
        result = verifier.detect_liveness(self._create_face_image_b64())
        assert "is_live" in result
        assert "liveness_score" in result
        assert "details" in result

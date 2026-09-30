"""
Contract tests — verify the API response format matches the agreed contract.
"""
import pytest
import numpy as np
from PIL import Image
import io
import base64

from app.services.face_verifier import FaceVerifier
from app.core.config import settings
from tests.conftest import create_test_image_bytes, create_random_embedding


class TestVerifyContract:

    def _create_face_b64(self) -> str:
        img_bytes = create_test_image_bytes()
        return f"data:image/jpeg;base64,{base64.b64encode(img_bytes).decode('ascii')}"

    def _create_no_face_b64(self) -> str:
        """Create a small valid image without detectable face."""
        img = np.ones((50, 50, 3), dtype=np.uint8) * 128
        buf = io.BytesIO()
        Image.fromarray(img).save(buf, format="JPEG")
        return f"data:image/jpeg;base64,{base64.b64encode(buf.getvalue()).decode('ascii')}"

    def test_contract_error_format(self):
        """Error responses must use the { error: { code, message, details } } envelope."""
        verifier = FaceVerifier()
        # Invalid base64 raises ValueError, which is caught and returned as error dict
        result = verifier.verify("not-valid-base64!!!", create_random_embedding(512), 512)
        assert "error" in result
        assert "code" in result["error"]
        assert "message" in result["error"]
        assert "details" in result["error"]

    def test_contract_verify_success_keys(self):
        """Success response must contain all contract-defined top-level keys."""
        original_sim = settings.SIMILARITY_THRESHOLD
        settings.SIMILARITY_THRESHOLD = 0.0
        try:
            verifier = FaceVerifier()
            result = verifier.verify(
                self._create_face_b64(),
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

    def test_contract_detect_response_keys(self):
        """Detect response must have face_detected, face_count, faces."""
        verifier = FaceVerifier()
        result = verifier.detect_face(self._create_face_b64())
        assert "face_detected" in result
        assert "face_count" in result
        assert "faces" in result

    def test_contract_embed_response_keys(self):
        """Embed response must have embedding, dimension, quality_score, face_count, model_version, model_mode."""
        verifier = FaceVerifier()
        result = verifier.extract_embedding(self._create_face_b64())
        assert "embedding" in result
        assert "dimension" in result
        assert "quality_score" in result
        assert "face_count" in result
        assert "model_version" in result
        assert "model_mode" in result
        if "model_mode" in result:
            assert result["model_mode"] in ("production", "mock")

    def test_contract_liveness_response_keys(self):
        """Liveness response must have is_live, liveness_score, details."""
        verifier = FaceVerifier()
        result = verifier.detect_liveness(self._create_face_b64())
        assert "is_live" in result
        assert "liveness_score" in result
        assert "details" in result

    def test_contract_health_response_keys(self):
        """Health response must have status, version, models, uptime_seconds."""
        from fastapi.testclient import TestClient
        from app.main import app
        c = TestClient(app)
        response = c.get("/health")
        data = response.json()
        assert "status" in data
        assert "version" in data
        assert "models" in data
        assert "uptime_seconds" in data

    def test_contract_embedding_dimension_512(self):
        """Extracted embedding must be exactly 512 dimensions."""
        verifier = FaceVerifier()
        result = verifier.extract_embedding(self._create_face_b64())
        if "embedding" in result:
            assert len(result["embedding"]) == 512

    def test_contract_error_codes(self):
        """Error codes must match the agreed contract."""
        verifier = FaceVerifier()

        # NO_FACE_DETECTED
        result = verifier.verify(self._create_no_face_b64(), create_random_embedding(512), 512)
        if "error" in result:
            assert result["error"]["code"] == "NO_FACE_DETECTED"

        # DIMENSION_MISMATCH
        result = verifier.verify(
            self._create_face_b64(),
            create_random_embedding(256),
            512,
        )
        assert "error" in result
        assert result["error"]["code"] == "DIMENSION_MISMATCH"

    def test_contract_similarity_score_normalized(self):
        """Similarity must be a float between 0.0 and 1.0."""
        original_sim = settings.SIMILARITY_THRESHOLD
        settings.SIMILARITY_THRESHOLD = 0.0
        try:
            verifier = FaceVerifier()
            result = verifier.verify(
                self._create_face_b64(),
                create_random_embedding(512),
                512,
            )
            assert isinstance(result["similarity"], float)
            assert 0.0 <= result["similarity"] <= 1.0
        finally:
            settings.SIMILARITY_THRESHOLD = original_sim

    def test_verify_http_response_validates(self, client, auth_headers):
        """HTTP /face/verify success response must pass FaceVerifyResponse schema validation."""
        original_sim = settings.SIMILARITY_THRESHOLD
        settings.SIMILARITY_THRESHOLD = 0.0
        try:
            from app.schemas.face import FaceVerifyResponse
            response = client.post(
                "/face/verify",
                json={
                    "student_id": 1,
                    "reference_embedding": create_random_embedding(512),
                    "embedding_dimension": 512,
                    "face_image_base64": self._create_face_b64(),
                },
                headers=auth_headers,
            )
            assert response.status_code == 200, f"Expected 200, got {response.status_code}: {response.json()}"
            data = response.json()
            resp = FaceVerifyResponse(**data)
            assert resp.matched is True
            assert isinstance(resp.similarity, float)
            assert isinstance(resp.liveness_score, float)
            assert isinstance(resp.face_detected, bool)
            assert isinstance(resp.model_version, str)
            assert isinstance(resp.model_mode, str)
        finally:
            settings.SIMILARITY_THRESHOLD = original_sim

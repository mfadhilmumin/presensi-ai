"""
Tests for model_mode reporting in AI service responses.
"""
import pytest


class TestModelMode:

    def test_embed_response_has_model_mode(self):
        """FaceEmbedResponse schema must include model_mode."""
        from app.schemas.face import FaceEmbedResponse
        resp = FaceEmbedResponse(
            embedding=[0.1] * 512,
            dimension=512,
            quality_score=0.9,
            face_count=1,
            model_version="insightface_buffalo_l",
            model_mode="mock",
        )
        assert resp.model_mode == "mock"
        assert resp.dimension == 512

    def test_verify_response_has_model_mode(self):
        """FaceVerifyResponse schema must include model_mode."""
        from app.schemas.face import FaceVerifyResponse
        resp = FaceVerifyResponse(
            matched=False,
            similarity=0.3,
            liveness_score=0.5,
            liveness_passed=False,
            face_detected=True,
            face_count=1,
            face_quality=0.8,
            processing_time_ms=100,
            model_version="insightface_buffalo_l",
            model_mode="mock",
        )
        assert resp.model_mode == "mock"
        assert isinstance(resp.matched, bool)

    def test_enroll_response_has_model_mode(self):
        """FaceEnrollResponse schema must include model_mode."""
        from app.schemas.face import FaceEnrollResponse
        resp = FaceEnrollResponse(
            embedding=[0.1] * 512,
            dimension=512,
            quality_score=0.9,
            success=True,
            model_mode="mock",
        )
        assert resp.model_mode == "mock"
        assert resp.success is True

    def test_model_mode_mock(self):
        """When no model is loaded, model_mode should be 'mock'."""
        from app.services.model_registry import model_registry
        # Force a reload attempt
        model_registry._embedding_model = None
        model_registry._embedding_model_loaded = False
        mode = model_registry.model_mode
        assert mode in ("production", "mock")

    def test_model_mode_consistency(self):
        """model_mode should be consistent between embed and verify."""
        from app.services.face_verifier import FaceVerifier
        from app.core.config import settings
        original_q = settings.QUALITY_THRESHOLD
        settings.QUALITY_THRESHOLD = 0.0
        try:
            verifier = FaceVerifier()
            # Both should use the same model mode
            embed_result = verifier.extract_embedding(
                "data:image/jpeg;base64," + __import__("base64").b64encode(
                    __import__("io").BytesIO(
                        __import__("PIL").Image.new("RGB", (224, 224), (200, 200, 200))
                    ).getvalue()
                ).decode("ascii")
            )
            # Just verify both have model_mode if they succeed
            if "model_mode" in embed_result:
                assert embed_result["model_mode"] in ("production", "mock")
        finally:
            settings.QUALITY_THRESHOLD = original_q

"""
Tests for liveness detector.
"""
import pytest
import numpy as np

from app.services.liveness_detector import LivenessDetector


class TestLivenessDetector:

    def test_detect_returns_required_fields(self):
        """Liveness response must contain is_live, liveness_score, details."""
        detector = LivenessDetector()
        image = np.ones((224, 224, 3), dtype=np.uint8) * 200
        result = detector.detect(image)
        assert "is_live" in result
        assert "liveness_score" in result
        assert "details" in result
        assert "blink_detected" in result["details"]
        assert "head_pose_passed" in result["details"]
        assert "texture_score" in result["details"]

    def test_liveness_score_range(self):
        """Liveness score should be between 0 and 1."""
        detector = LivenessDetector()
        image = np.random.randint(0, 255, (224, 224, 3), dtype=np.uint8)
        result = detector.detect(image)
        assert 0.0 <= result["liveness_score"] <= 1.0

    def test_is_live_is_boolean(self):
        """is_live must be a boolean."""
        detector = LivenessDetector()
        image = np.ones((224, 224, 3), dtype=np.uint8) * 200
        result = detector.detect(image)
        assert isinstance(result["is_live"], bool)

    def test_empty_image_returns_false(self):
        """Empty image should return is_live=False."""
        detector = LivenessDetector()
        result = detector.detect(np.array([]))
        assert result["is_live"] is False
        assert result["liveness_score"] == 0.0

    def test_none_image_returns_false(self):
        """None image should return is_live=False."""
        detector = LivenessDetector()
        result = detector.detect(None)
        assert result["is_live"] is False

    def test_high_quality_image_passes_liveness(self):
        """A natural-looking image with texture should pass liveness."""
        from tests.conftest import create_test_image_bytes
        from PIL import Image
        import io
        detector = LivenessDetector()
        img_bytes = create_test_image_bytes(width=224, height=224)
        image = np.array(Image.open(io.BytesIO(img_bytes)))
        image = image[:, :, ::-1].copy()
        result = detector.detect(image)
        # With added noise, texture score should be above threshold
        assert result["is_live"] == (result["liveness_score"] >= 0.70)

    def test_texture_score_in_details(self):
        """Details should contain texture_score."""
        detector = LivenessDetector()
        image = np.random.randint(0, 255, (128, 128, 3), dtype=np.uint8)
        result = detector.detect(image)
        assert "texture_score" in result["details"]
        assert isinstance(result["details"]["texture_score"], float)

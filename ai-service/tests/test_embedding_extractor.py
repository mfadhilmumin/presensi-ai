"""
Tests for embedding extractor.
"""
import pytest
import io
import base64
import numpy as np
from PIL import Image

from app.services.embedding_extractor import EmbeddingExtractor
from app.services.face_detector import FaceDetector
from tests.conftest import create_test_image_bytes


class TestEmbeddingExtractor:

    def test_extract_valid_face(self):
        """Should extract a 512-dim embedding from a valid face image."""
        img_bytes = create_test_image_bytes(width=224, height=224)
        image = np.array(Image.open(io.BytesIO(img_bytes)))
        image = image[:, :, ::-1].copy()  # RGB to BGR
        detector = FaceDetector()
        extractor = EmbeddingExtractor(detector)
        result = extractor.extract(image)
        assert "embedding" in result
        assert "dimension" in result
        assert "quality_score" in result
        assert result["dimension"] == 512

    def test_extract_no_face_raises(self):
        """Should raise ValueError when no face is detected."""
        extractor = EmbeddingExtractor(FaceDetector())
        image = np.ones((100, 100, 3), dtype=np.uint8) * 128
        with pytest.raises(ValueError, match="NO_FACE_DETECTED"):
            extractor.extract(image)

    def test_embedding_dimension_512(self):
        """Extracted embedding must be exactly 512 dimensions."""
        img_bytes = create_test_image_bytes(width=224, height=224)
        image = np.array(Image.open(io.BytesIO(img_bytes)))
        image = image[:, :, ::-1].copy()
        detector = FaceDetector()
        extractor = EmbeddingExtractor(detector)
        result = extractor.extract(image)
        assert len(result["embedding"]) == 512

    def test_embedding_normalized(self):
        """Embedding should be L2-normalized (norm ≈ 1.0)."""
        img_bytes = create_test_image_bytes(width=224, height=224)
        image = np.array(Image.open(io.BytesIO(img_bytes)))
        image = image[:, :, ::-1].copy()
        detector = FaceDetector()
        extractor = EmbeddingExtractor(detector)
        result = extractor.extract(image)
        norm = np.linalg.norm(result["embedding"])
        assert abs(norm - 1.0) < 0.01

    def test_embedding_reproducible(self):
        """Same image should produce same embedding (deterministic)."""
        img_bytes = create_test_image_bytes(width=224, height=224)
        image1 = np.array(Image.open(io.BytesIO(img_bytes)))[:, :, ::-1].copy()
        image2 = np.array(Image.open(io.BytesIO(img_bytes)))[:, :, ::-1].copy()
        detector = FaceDetector()
        extractor = EmbeddingExtractor(detector)
        result1 = extractor.extract(image1)
        result2 = extractor.extract(image2)
        np.testing.assert_array_almost_equal(
            result1["embedding"],
            result2["embedding"],
            decimal=5,
        )

    def test_quality_score_range(self):
        """Quality score should be between 0 and 1."""
        img_bytes = create_test_image_bytes(width=224, height=224)
        image = np.array(Image.open(io.BytesIO(img_bytes)))
        image = image[:, :, ::-1].copy()
        detector = FaceDetector()
        extractor = EmbeddingExtractor(detector)
        result = extractor.extract(image)
        assert 0.0 <= result["quality_score"] <= 1.0

    def test_model_version_set(self):
        """Should return model version and model_mode."""
        img_bytes = create_test_image_bytes(width=224, height=224)
        image = np.array(Image.open(io.BytesIO(img_bytes)))
        image = image[:, :, ::-1].copy()
        detector = FaceDetector()
        extractor = EmbeddingExtractor(detector)
        result = extractor.extract(image)
        assert "model_version" in result
        assert result["model_version"] == "insightface_buffalo_l"
        assert "model_mode" in result
        assert result["model_mode"] in ("production", "mock")

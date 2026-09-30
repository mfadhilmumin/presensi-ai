"""
Embedding extraction service using InsightFace ArcFace.
"""
import logging
from typing import List, Optional

import numpy as np

from app.core.config import settings
from app.services.model_registry import model_registry
from app.services.face_detector import FaceDetector

logger = logging.getLogger("app")


class EmbeddingExtractor:
    """Extracts 512-dimension face embeddings using InsightFace ArcFace."""

    def __init__(self, face_detector: FaceDetector):
        self._face_detector = face_detector

    def extract(self, image: np.ndarray) -> dict:
        """
        Extract embedding from a single face in the image.

        Returns: { embedding, dimension, quality_score, face_count, model_version, model_mode }
        Raises ValueError if detection fails.
        """
        faces = self._face_detector.detect(image)

        if len(faces) == 0:
            raise ValueError("NO_FACE_DETECTED")

        if len(faces) > 1:
            raise ValueError("MULTIPLE_FACES")

        face = faces[0]
        aligned = self._face_detector.align_face(image, face.bbox)
        quality_score = max(face.quality_score, self._calculate_embedding_quality(aligned))

        embedding = self._compute_embedding(aligned)
        dimension = len(embedding)
        model_mode = model_registry.model_mode

        return {
            "embedding": embedding,
            "dimension": dimension,
            "quality_score": quality_score,
            "face_count": len(faces),
            "model_version": settings.MODEL_VERSION,
            "model_mode": model_mode,
        }

    def _compute_embedding(self, aligned_face: np.ndarray) -> List[float]:
        """
        Compute embedding using the loaded InsightFace model.
        Falls back to deterministic mock embedding if model is unavailable.
        """
        model = model_registry.get_embedding_model()

        if model is not None:
            try:
                # InsightFace model inference
                embedding = model.get_feat(aligned_face)
                embedding = np.asarray(embedding, dtype=np.float32).flatten()
                return self._normalize(embedding)
            except Exception as e:
                logger.warning(f"InsightFace inference failed, using mock: {e}")

        # Mock embedding (deterministic for testing without models)
        return self._mock_embedding(aligned_face)

    def _normalize(self, embedding: np.ndarray) -> List[float]:
        """L2-normalize embedding vector."""
        norm = np.linalg.norm(embedding)
        if norm > 0:
            embedding = embedding / norm
        return [round(float(x), 6) for x in embedding]

    def _mock_embedding(self, aligned_face: np.ndarray) -> List[float]:
        """
        Generate a deterministic mock embedding when no model is loaded.
        Uses image statistics to produce a reproducible but varied vector.
        """
        # Use image hash-like features for reproducibility
        flat = aligned_face.flatten()
        if len(flat) < settings.EMBEDDING_DIMENSION:
            # Pad with zeros if image is smaller than embedding dimension
            padded = np.zeros(settings.EMBEDDING_DIMENSION, dtype=np.float32)
            padded[: len(flat)] = flat.astype(np.float32)
            flat = padded
        else:
            # Take first N elements
            flat = flat[: settings.EMBEDDING_DIMENSION].astype(np.float32)

        # Normalize
        norm = np.linalg.norm(flat)
        if norm > 0:
            flat = flat / norm

        return [round(float(x), 6) for x in flat]

    def _calculate_embedding_quality(self, aligned_face: np.ndarray) -> float:
        """Calculate quality based on face region properties."""
        if aligned_face.size == 0:
            return 0.0
        # Use standard deviation as a proxy for facial definition
        std = float(np.std(aligned_face))
        return round(min(std / 50.0, 1.0), 4)

    def get_dimension(self) -> int:
        """Return the embedding dimension."""
        return settings.EMBEDDING_DIMENSION

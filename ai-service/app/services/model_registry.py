"""
Model registry — lazy loads AI models as singletons from configured paths.
Models are NOT stored in the repository; they are loaded from MODEL_DIR.
"""
import os
import logging
from typing import Dict, Optional

import cv2
import numpy as np
from app.core.config import settings

logger = logging.getLogger("app")


class ModelRegistry:
    """Singleton registry for AI models — loads on demand, tracks readiness."""

    _instance: Optional["ModelRegistry"] = None

    def __new__(cls) -> "ModelRegistry":
        if cls._instance is None:
            cls._instance = super().__new__(cls)
            cls._instance._initialized = False
        return cls._instance

    def __init__(self):
        if getattr(self, "_initialized", False):
            return
        self._initialized = True

        self._face_cascade: Optional[cv2.CascadeClassifier] = None
        self._face_detector_ready: bool = False
        self._embedding_model = None
        self._embedding_model_loaded: bool = False
        self._embedding_dimension: int = settings.EMBEDDING_DIMENSION
        self._model_mode: str = "mock"

    def _load_face_cascade(self) -> Optional[cv2.CascadeClassifier]:
        """Load OpenCV Haar cascade for face detection."""
        if self._face_cascade is not None:
            return self._face_cascade

        cascade_path = settings.FACE_CASCADE_PATH

        # Try configured path first
        if os.path.exists(cascade_path):
            self._face_cascade = cv2.CascadeClassifier(cascade_path)
            self._face_detector_ready = True
            logger.info("Loaded face cascade from configured path")
            return self._face_cascade

        # Fallback: use OpenCV's bundled cascade
        fallback = os.path.join(cv2.data.haarcascades, "haarcascade_frontalface_default.xml")
        if os.path.exists(fallback):
            self._face_cascade = cv2.CascadeClassifier(fallback)
            self._face_detector_ready = True
            logger.info("Loaded face cascade from OpenCV data directory")
            return self._face_cascade

        logger.warning("No face cascade available — detection will fail")
        return None

    def _load_embedding_model(self):
        """
        Load InsightFace embedding model with explicit tiered loading.

        Tier 1: Load from configured EMBEDDING_MODEL_PATH via ONNX Runtime.
        Tier 2: Load InsightFace BuffaloL model via insightface API.
        Tier 3: Load ONNX Runtime session from model path.

        If all tiers fail, operates in mock mode.
        """
        if self._embedding_model is not None:
            return self._embedding_model

        model_path = settings.EMBEDDING_MODEL_PATH

        # ── Tier 1: ONNX Runtime from configured path ─────────────────
        if os.path.exists(model_path):
            try:
                import onnxruntime as ort
                logger.info(f"Tier 1: Loading ONNX model from {model_path}")
                session = ort.InferenceSession(model_path)
                self._embedding_model = session
                self._embedding_model_loaded = True
                self._model_mode = "production"
                logger.info("Loaded ONNX embedding model (Tier 1)")
                return self._embedding_model
            except Exception as e:
                logger.warning(
                    f"Tier 1 failed: ONNX Runtime could not load {model_path}: {e}"
                )

        # ── Tier 2: InsightFace BuffaloL via insightface API ──────────
        try:
            import insightface
            logger.info("Tier 2: Attempting InsightFace BuffaloL model load")
            if os.path.exists(model_path):
                self._embedding_model = insightface.model_zoo.get_model(model_path)
            else:
                self._embedding_model = insightface.model_zoo.get_model("buffalo_l")
            if hasattr(self._embedding_model, "prepare"):
                self._embedding_model.prepare(ctx_id=0)
            self._embedding_model_loaded = True
            self._model_mode = "production"
            logger.info("Loaded InsightFace embedding model (Tier 2)")
            return self._embedding_model
        except Exception as e:
            logger.warning(
                f"Tier 2 failed: InsightFace BuffaloL unavailable: {e}"
            )

        # ── Tier 3: Raw ONNX Runtime session ──────────────────────────
        try:
            import onnxruntime as ort
            if os.path.exists(model_path):
                logger.info(f"Tier 3: Loading ONNX session from {model_path}")
                self._embedding_model = ort.InferenceSession(model_path)
                self._embedding_model_loaded = True
                self._model_mode = "production"
                logger.info("Loaded ONNX embedding model (Tier 3)")
                return self._embedding_model
        except Exception as e:
            logger.warning(
                f"Tier 3 failed: ONNX Runtime session could not load {model_path}: {e}"
            )

        # All tiers failed — mock mode
        logger.warning(
            "All model loading tiers failed. Operating in MOCK mode. "
            "Set EMBEDDING_MODEL_PATH to a valid ONNX model file for production use."
        )
        self._model_mode = "mock"
        return None

    def get_face_cascade(self) -> Optional[cv2.CascadeClassifier]:
        """Get the face cascade, loading it if necessary."""
        return self._load_face_cascade()

    def get_embedding_model(self):
        """Get the embedding model, loading it if necessary."""
        if not self._embedding_model_loaded:
            self._load_embedding_model()
        return self._embedding_model

    @property
    def model_mode(self) -> str:
        """Return current model mode: 'production' or 'mock'."""
        if not self._embedding_model_loaded:
            self._load_embedding_model()
        return self._model_mode

    def get_status(self) -> Dict[str, object]:
        """Return current model loading status."""
        # Ensure face cascade is loaded
        self._load_face_cascade()
        return {
            "face_detector_ready": self._face_detector_ready,
            "embedding_model_loaded": self._embedding_model_loaded,
            "model_mode": self.model_mode,
            "onnxruntime_available": self._check_onnxruntime(),
        }

    def _check_onnxruntime(self) -> bool:
        try:
            import onnxruntime
            return True
        except ImportError:
            return False

    def is_ready(self) -> bool:
        """Check if at least the face detector is ready (minimum for endpoints to work)."""
        # Ensure face cascade is loaded
        self._load_face_cascade()
        return self._face_detector_ready


# Singleton instance — imported by services and routes
model_registry = ModelRegistry()

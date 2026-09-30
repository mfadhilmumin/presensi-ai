"""
Face detection service using OpenCV Haar cascade.
"""
import logging
from typing import List, Optional, Tuple

import numpy as np
import cv2

from app.services.model_registry import model_registry
from app.schemas.face import DetectedFace

logger = logging.getLogger("app")


class FaceDetector:
    """Detects faces in images using MediaPipe or OpenCV fallback."""

    def __init__(self):
        self._cascade = None
        self._mp_detector = None
        self._init_media_pipe()

    def _init_media_pipe(self):
        """Attempt to initialize MediaPipe for face detection."""
        try:
            import mediapipe as mp
            self._mp_detector = mp.tasks.vision.FaceDetector.create_from_options(
                mp.tasks.vision.FaceDetectorOptions(
                    base_options=mp.tasks.python.BaseOptions(
                        model_asset_path="" if not hasattr(mp, "solutions") else mp.solutions.face_detection
                    ),
                )
            ) if hasattr(mp, "tasks") else None
        except Exception:
            self._mp_detector = None

    def detect(self, image: np.ndarray) -> List[DetectedFace]:
        """
        Detect faces in a BGR image.

        Returns list of DetectedFace objects with bbox and quality score.
        """
        if image is None or image.size == 0:
            return []

        gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY) if len(image.shape) == 3 else image

        # Use OpenCV Haar cascade (reliable fallback)
        cascade = model_registry.get_face_cascade()
        if cascade is None:
            logger.error("No face detection model available")
            return []

        faces_raw = cascade.detectMultiScale(
            gray,
            scaleFactor=1.05,
            minNeighbors=3,
            minSize=(30, 30),
        )

        results: List[DetectedFace] = []
        for x, y, w, h in faces_raw:
            # Calculate quality score based on face region
            face_region = gray[y : y + h, x : x + w]
            quality = self._calculate_face_quality(face_region)

            results.append(
                DetectedFace(
                    bbox=[int(x), int(y), int(w), int(h)],
                    landmarks=[],
                    quality_score=quality,
                )
            )

        return results

    def detect_single(self, image: np.ndarray) -> Tuple[bool, int, List[DetectedFace]]:
        """
        Detect faces and return summary tuple.

        Returns: (face_detected, face_count, faces)
        """
        faces = self.detect(image)
        return (len(faces) > 0, len(faces), faces)

    def _calculate_face_quality(self, face_region: np.ndarray) -> float:
        """Calculate quality score for a face region based on blur and brightness."""
        if face_region.size == 0:
            return 0.0

        # Laplacian variance for sharpness
        laplacian_var = cv2.Laplacian(face_region, cv2.CV_64F).var()
        sharpness = min(laplacian_var / 200.0, 1.0)

        # Brightness (avoid too dark or too bright faces)
        mean_brightness = float(np.mean(face_region))
        brightness_score = 1.0 - abs(mean_brightness - 128) / 128.0

        quality = (sharpness * 0.7 + brightness_score * 0.3)
        return round(max(0.0, min(1.0, quality)), 4)

    def align_face(self, image: np.ndarray, bbox: List[int]) -> np.ndarray:
        """
        Extract and align a face from the image given a bounding box.
        Returns a 112x112 aligned face suitable for embedding extraction.
        """
        x, y, w, h = bbox
        face = image[y : y + h, x : x + w]

        if face.size == 0:
            return np.zeros((112, 112, 3), dtype=np.uint8)

        # Resize to model input size (112x112 for ArcFace)
        aligned = cv2.resize(face, (112, 112))

        # Normalize to [-1, 1] range (common for ArcFace models)
        aligned = (aligned.astype(np.float32) - 127.5) / 128.0

        return aligned

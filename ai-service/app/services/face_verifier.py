"""
Face verification service — combines detection, embedding, liveness, and similarity.
"""
import logging
import time
from typing import List, Dict, Any

import numpy as np

from app.core.config import settings
from app.services.image_processor import ImageProcessor
from app.services.face_detector import FaceDetector
from app.services.embedding_extractor import EmbeddingExtractor
from app.services.liveness_detector import LivenessDetector
from app.schemas.common import BaseErrorResponse

logger = logging.getLogger("app")


class FaceVerifier:
    """Orchestrates the full face verification pipeline."""

    def __init__(self):
        self._image_processor = ImageProcessor()
        self._face_detector = FaceDetector()
        self._embedding_extractor = EmbeddingExtractor(self._face_detector)
        self._liveness_detector = LivenessDetector()

    def verify(
        self,
        face_image_base64: str,
        reference_embedding: List[float],
        embedding_dimension: int,
    ) -> Dict[str, Any]:
        """
        Execute the full verification pipeline:

        1. Decode image
        2. Detect face
        3. Extract embedding
        4. Run liveness detection
        5. Compute cosine similarity with reference embedding
        6. Determine match/no-match
        """
        start_time = time.time()

        # Step 1: Decode image
        try:
            image = self._image_processor.decode_base64_image(face_image_base64)
        except ValueError as e:
            return {
                **BaseErrorResponse.invalid_image(str(e)),
                "processing_time_ms": int((time.time() - start_time) * 1000),
            }

        # Step 2: Face detection
        face_detected, face_count, _ = self._face_detector.detect_single(image)

        if not face_detected:
            return {
                **BaseErrorResponse.no_face_detected(),
                "processing_time_ms": int((time.time() - start_time) * 1000),
            }

        if face_count > 1:
            return {
                **BaseErrorResponse.multiple_faces(face_count),
                "processing_time_ms": int((time.time() - start_time) * 1000),
            }

        # Step 3: Validate reference embedding dimension
        if len(reference_embedding) != embedding_dimension:
            return {
                **BaseErrorResponse.dimension_mismatch(len(reference_embedding), embedding_dimension),
                "processing_time_ms": int((time.time() - start_time) * 1000),
            }

        # Step 4: Extract embedding from the face image
        try:
            embed_result = self._embedding_extractor.extract(image)
        except ValueError as e:
            error_msg = str(e)
            if "NO_FACE_DETECTED" in error_msg:
                return {
                    **BaseErrorResponse.no_face_detected(),
                    "processing_time_ms": int((time.time() - start_time) * 1000),
                }
            if "MULTIPLE_FACES" in error_msg:
                return {
                    **BaseErrorResponse.multiple_faces(face_count),
                    "processing_time_ms": int((time.time() - start_time) * 1000),
                }
            raise

        # Step 5: Liveness detection
        liveness_result = self._liveness_detector.detect(image)

        # Step 6: Cosine similarity
        similarity = self._compute_similarity(
            embed_result["embedding"],
            reference_embedding,
        )

        liveness_passed = (
            liveness_result["is_live"]
            and liveness_result["liveness_score"] >= settings.LIVENESS_THRESHOLD
        )
        matched = (
            similarity >= settings.SIMILARITY_THRESHOLD
            and liveness_passed
            and embed_result["dimension"] == embedding_dimension
        )

        processing_time_ms = int((time.time() - start_time) * 1000)

        logger.info(
            "Face verification completed: matched=%s similarity=%.4f liveness=%.4f",
            matched,
            similarity,
            liveness_result["liveness_score"],
        )

        return {
            "matched": matched,
            "similarity": round(similarity, 4),
            "liveness_score": liveness_result["liveness_score"],
            "liveness_passed": liveness_passed,
            "face_detected": face_detected,
            "face_count": face_count,
            "face_quality": float(embed_result["quality_score"]),
            "processing_time_ms": processing_time_ms,
            "model_version": settings.MODEL_VERSION,
            "model_mode": embed_result["model_mode"],
        }

    def _compute_similarity(self, embedding_a: List[float], embedding_b: List[float]) -> float:
        """Compute cosine similarity between two embeddings."""
        if len(embedding_a) != len(embedding_b) or len(embedding_a) == 0:
            return 0.0

        vec_a = np.array(embedding_a, dtype=np.float32)
        vec_b = np.array(embedding_b, dtype=np.float32)

        norm_a = np.linalg.norm(vec_a)
        norm_b = np.linalg.norm(vec_b)

        if norm_a == 0 or norm_b == 0:
            return 0.0

        cosine_sim = float(np.dot(vec_a, vec_b) / (norm_a * norm_b))
        return round(max(0.0, min(1.0, cosine_sim)), 4)

    def detect_face(self, face_image_base64: str) -> Dict:
        """Run face detection only."""
        image = self._image_processor.decode_base64_image(face_image_base64)
        face_detected, face_count, faces = self._face_detector.detect_single(image)

        if not face_detected:
            return {
                "face_detected": False,
                "face_count": 0,
                "faces": [],
            }

        return {
            "face_detected": face_detected,
            "face_count": face_count,
            "faces": [
                {
                    "bbox": face.bbox,
                    "landmarks": face.landmarks,
                    "quality_score": face.quality_score,
                }
                for face in faces
            ],
        }

    def extract_embedding(self, face_image_base64: str) -> Dict:
        """Run face detection + embedding extraction."""
        image = self._image_processor.decode_base64_image(face_image_base64)
        face_detected, face_count, _ = self._face_detector.detect_single(image)

        if not face_detected:
            return {
                **BaseErrorResponse.no_face_detected(),
                "face_count": 0,
            }

        if face_count > 1:
            return {
                **BaseErrorResponse.multiple_faces(face_count),
            }

        embed_result = self._embedding_extractor.extract(image)

        return {
            "embedding": embed_result["embedding"],
            "dimension": embed_result["dimension"],
            "quality_score": embed_result["quality_score"],
            "face_count": face_count,
            "model_version": settings.MODEL_VERSION,
            "model_mode": embed_result["model_mode"],
        }

    def detect_liveness(self, face_image_base64: str) -> Dict:
        """Run face detection + liveness detection."""
        image = self._image_processor.decode_base64_image(face_image_base64)
        face_detected, face_count, _ = self._face_detector.detect_single(image)

        if not face_detected:
            return {
                **BaseErrorResponse.no_face_detected(),
            }

        liveness_result = self._liveness_detector.detect(image)

        return {
            "is_live": liveness_result["is_live"],
            "liveness_score": liveness_result["liveness_score"],
            "details": liveness_result["details"],
        }

    def enroll(self, face_image_base64: str) -> Dict:
        """
        Enrollment flow: Camera → Detection → Embedding → Quality Check.

        Returns: { embedding, dimension, quality_score, success, model_mode }
        No database interaction — Laravel handles vector storage.
        """
        image = self._image_processor.decode_base64_image(face_image_base64)
        face_detected, face_count, _ = self._face_detector.detect_single(image)

        if not face_detected:
            return {
                **BaseErrorResponse.no_face_detected(),
                "success": False,
            }

        if face_count > 1:
            return {
                **BaseErrorResponse.multiple_faces(face_count),
                "success": False,
            }

        try:
            embed_result = self._embedding_extractor.extract(image)
        except ValueError as e:
            error_msg = str(e)
            if "NO_FACE_DETECTED" in error_msg:
                return {
                    **BaseErrorResponse.no_face_detected(),
                    "success": False,
                }
            if "MULTIPLE_FACES" in error_msg:
                return {
                    **BaseErrorResponse.multiple_faces(face_count),
                    "success": False,
                }
            raise

        quality = embed_result["quality_score"]
        passed_quality = quality >= settings.QUALITY_THRESHOLD

        logger.info(
            "Face enrollment completed: success=%s quality=%.4f model_mode=%s",
            passed_quality,
            quality,
            embed_result["model_mode"],
        )

        return {
            "embedding": embed_result["embedding"],
            "dimension": embed_result["dimension"],
            "quality_score": quality,
            "success": passed_quality,
            "model_mode": embed_result["model_mode"],
        }

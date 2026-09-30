"""
AI Service configuration loaded from environment variables.
"""
import os
from pathlib import Path


class Settings:
    # Service
    HOST: str = os.getenv("HOST", "0.0.0.0")
    PORT: int = int(os.getenv("PORT", "8000"))
    RELOAD: bool = os.getenv("RELOAD", "false").lower() == "true"

    # API Key authentication
    API_KEY: str = os.getenv("AI_SERVICE_API_KEY", "dev-secret-key-change-me")
    API_KEY_HEADER: str = "X-API-Key"

    # Model paths (loaded from mounted volume or configured path)
    MODEL_DIR: str = os.getenv("MODEL_DIR", str(Path(__file__).resolve().parent.parent.parent / "models"))
    EMBEDDING_MODEL_PATH: str = os.getenv("EMBEDDING_MODEL_PATH", os.path.join(os.getenv("MODEL_DIR", "/models"), "buffalo_l", "w600k_r100.onnx"))
    ARC_FACE_MODEL_PATH: str = os.getenv("ARC_FACE_MODEL_PATH", os.path.join(os.getenv("MODEL_DIR", "/models"), "buffalo_l", "w600k_r100.onnx"))

    # Face detection (OpenCV Haar cascade fallback)
    FACE_CASCADE_PATH: str = os.getenv(
        "FACE_CASCADE_PATH",
        str(Path(__file__).resolve().parent.parent.parent / "ai-service" / "models" / "haarcascade_frontalface_default.xml"),
    )

    # Thresholds
    SIMILARITY_THRESHOLD: float = float(os.getenv("AI_SIMILARITY_THRESHOLD", "0.75"))
    LIVENESS_THRESHOLD: float = float(os.getenv("AI_LIVENESS_THRESHOLD", "0.70"))
    SPOOF_THRESHOLD: float = float(os.getenv("AI_SPOOF_THRESHOLD", "0.50"))
    QUALITY_THRESHOLD: float = float(os.getenv("AI_QUALITY_THRESHOLD", "0.50"))

    # Image constraints
    MAX_IMAGE_SIZE_BYTES: int = int(os.getenv("AI_MAX_IMAGE_SIZE_BYTES", str(5 * 1024 * 1024)))  # 5 MB
    EMBEDDING_DIMENSION: int = int(os.getenv("AI_EMBEDDING_DIMENSION", "512"))

    # Model version
    MODEL_VERSION: str = os.getenv("MODEL_VERSION", "insightface_buffalo_l")


settings = Settings()

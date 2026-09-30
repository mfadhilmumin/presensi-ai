"""
Shared test fixtures for FastAPI AI service tests.
"""
import base64
import io
import os
import sys

# Set test API key BEFORE importing app
os.environ["AI_SERVICE_API_KEY"] = "test-api-key-12345"
os.environ["MODEL_DIR"] = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), "models")

# Add project root to path
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

import numpy as np
import pytest
from httpx import AsyncClient
from fastapi.testclient import TestClient
from PIL import Image
import cv2 as _cv2

# Re-import after env is set so settings pick up test values
from app.main import app as fastapi_app
from app.core.config import settings

# Update settings for test
settings.API_KEY = "test-api-key-12345"

API_KEY = "test-api-key-12345"


def create_test_image_bytes(
    width: int = 300,
    height: int = 300,
    with_face: bool = True,
    face_size: int = 113,
) -> bytes:
    """Generate a test JPEG image, optionally with a face-like region.

    Uses a detailed face pattern that OpenCV's Haar cascade can detect.
    """
    img = np.ones((height, width, 3), dtype=np.uint8) * 200  # Light background

    if with_face:
        cx, cy = width // 2, height // 2

        # Face oval (skin tone)
        _cv2.ellipse(img, (cx, cy), (face_size // 2, int(face_size * 0.6)), 0, 0, 360, (210, 180, 150), -1)

        # Eye sockets (darker regions)
        _cv2.ellipse(img, (cx - 25, cy - 10), (15, 8), 0, 0, 360, (30, 30, 30), -1)
        _cv2.ellipse(img, (cx + 25, cy - 10), (15, 8), 0, 0, 360, (30, 30, 30), -1)

        # Catchlights in eyes
        _cv2.circle(img, (cx - 22, cy - 12), 3, (200, 200, 200), -1)
        _cv2.circle(img, (cx + 28, cy - 12), 3, (200, 200, 200), -1)

        # Nose shadow
        _cv2.line(img, (cx, cy - 5), (cx, cy + 20), (100, 80, 60), 3)

        # Mouth
        _cv2.ellipse(img, (cx, cy + 30), (15, 8), 0, 0, 180, (50, 50, 50), -1)

    # Add subtle deterministic noise for realism
    np.random.seed(42)
    noise = np.random.randint(-3, 4, img.shape, dtype=np.int16)
    img = np.clip(img.astype(np.int16) + noise, 0, 255).astype(np.uint8)

    pil_img = Image.fromarray(img)
    buf = io.BytesIO()
    pil_img.save(buf, format="JPEG", quality=85)
    return buf.getvalue()


def create_face_image_base64(**kwargs) -> str:
    """Generate a base64-encoded face image string with data URL prefix."""
    img_bytes = create_test_image_bytes(**kwargs)
    b64 = base64.b64encode(img_bytes).decode("ascii")
    return f"data:image/jpeg;base64,{b64}"


def create_no_face_image_base64() -> str:
    """Generate a base64-encoded image without a face (solid color)."""
    img = np.ones((100, 100, 3), dtype=np.uint8) * 128  # Solid gray
    pil_img = Image.fromarray(img)
    buf = io.BytesIO()
    pil_img.save(buf, format="JPEG", quality=85)
    b64 = base64.b64encode(buf.getvalue()).decode("ascii")
    return f"data:image/jpeg;base64,{b64}"


def create_random_embedding(dim: int = 512) -> list:
    """Generate a random normalized embedding vector."""
    vec = np.random.randn(dim).astype(np.float32)
    norm = np.linalg.norm(vec)
    if norm > 0:
        vec = vec / norm
    return [float(x) for x in vec]


def create_matching_embedding(source_vec: list, noise_level: float = 0.02) -> list:
    """Create an embedding that is similar to the source (high similarity)."""
    vec = np.array(source_vec, dtype=np.float32)
    noise = np.random.randn(len(vec)).astype(np.float32) * noise_level
    vec = vec + noise
    norm = np.linalg.norm(vec)
    if norm > 0:
        vec = vec / norm
    return [float(x) for x in vec]


def create_mismatched_embedding(dim: int = 512) -> list:
    """Create an embedding that is very different from typical face embeddings."""
    vec = -np.random.randn(dim).astype(np.float32) * 2
    norm = np.linalg.norm(vec)
    if norm > 0:
        vec = vec / norm
    return [float(x) for x in vec]


@pytest.fixture
def client():
    """Sync test client for FastAPI."""
    return TestClient(fastapi_app)


@pytest.fixture
def async_client():
    """Async test client for FastAPI."""
    async def _get_client():
        async with AsyncClient(app=fastapi_app, base_url="http://test") as ac:
            return ac
    return _get_client


@pytest.fixture
def auth_headers():
    """Return headers with valid test API key."""
    return {"X-API-Key": API_KEY}


@pytest.fixture
def valid_face_image():
    """Return a base64 face image string."""
    return create_face_image_base64()


@pytest.fixture
def no_face_image():
    """Return a base64 image without a face."""
    return create_no_face_image_base64()


@pytest.fixture
def valid_embedding():
    """Return a 512-dim normalized embedding."""
    return create_random_embedding(512)


@pytest.fixture
def matching_embedding(valid_embedding):
    """Return an embedding similar to valid_embedding."""
    return create_matching_embedding(valid_embedding, 0.02)


@pytest.fixture
def mismatched_embedding():
    """Return an embedding very different from typical face embeddings."""
    return create_mismatched_embedding(512)


@pytest.fixture
def invalid_base64():
    """Return an invalid base64 string."""
    return "not-valid-base64!!!"


@pytest.fixture
def tiny_image():
    """Return a tiny image that may not detect a face."""
    return create_face_image_base64(width=50, height=50, face_size=10)

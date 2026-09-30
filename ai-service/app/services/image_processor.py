"""
Image processing utilities: decode base64, validate format and size.
"""
import base64
import io
import logging
from typing import Optional

import cv2
import numpy as np
from PIL import Image
from app.core.config import settings
from app.schemas.common import ErrorResponse

logger = logging.getLogger("app")


class ImageProcessor:
    """Handles base64 image decoding, format validation, and normalization."""

    MAX_SIZE_BYTES = settings.MAX_IMAGE_SIZE_BYTES
    ALLOWED_FORMATS = {"JPEG", "PNG", "JPG"}

    def decode_base64_image(self, image_b64: str) -> np.ndarray:
        """
        Decode a base64-encoded image string to a numpy array (BGR).

        Raises ValueError with human-readable message on any failure.
        """
        if not image_b64:
            raise ValueError("Image data is empty.")

        # Strip data URL prefix if present
        if image_b64.startswith("data:image/"):
            try:
                header, image_b64 = image_b64.split(",", 1)
            except ValueError:
                raise ValueError("Malformed data URL in image field.")

        try:
            image_bytes = base64.b64decode(image_b64, validate=True)
        except Exception:
            raise ValueError("Invalid base64 encoding in image data.")

        # Validate size
        if len(image_bytes) > self.MAX_SIZE_BYTES:
            max_mb = self.MAX_SIZE_BYTES / (1024 * 1024)
            raise ValueError(f"Image size exceeds maximum of {max_mb:.0f} MB.")

        # Decode image using PIL for format validation
        try:
            pil_image = Image.open(io.BytesIO(image_bytes))
        except Exception:
            raise ValueError("Unable to decode image. File may be corrupt.")

        # Validate format
        fmt = pil_image.format
        if fmt not in self.ALLOWED_FORMATS:
            raise ValueError(
                f"Unsupported image format: {fmt}. Allowed: {', '.join(self.ALLOWED_FORMATS)}."
            )

        # Convert to numpy array and then to BGR (OpenCV convention)
        pil_image = pil_image.convert("RGB")
        np_image = np.array(pil_image)
        bgr_image = np_image[:, :, ::-1].copy()  # RGB -> BGR

        return bgr_image

    def get_image_info(self, image_b64: str) -> dict:
        """Return metadata about the image without full processing."""
        try:
            bgr = self.decode_base64_image(image_b64)
            return {
                "width": bgr.shape[1],
                "height": bgr.shape[0],
                "channels": bgr.shape[2] if len(bgr.shape) > 2 else 1,
            }
        except ValueError:
            return {"width": 0, "height": 0, "channels": 0}

    def calculate_image_quality(self, image: np.ndarray) -> float:
        """
        Estimate image quality using Laplacian variance (sharpness measure).
        Returns a score between 0.0 and 1.0.
        """
        if image is None or image.size == 0:
            return 0.0

        gray = image
        if len(image.shape) == 3:
            gray = cv2.cvtColor(image, cv2.COLOR_BGR2GRAY)

        # Calculate Laplacian variance for sharpness
        laplacian_var = cv2.Laplacian(gray, cv2.CV_64F).var()

        # Normalize: 0-100 is typical range, cap at 100
        quality = min(laplacian_var / 100.0, 1.0)
        return round(quality, 4)

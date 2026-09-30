"""
Tests for image processing utilities.
"""
import base64
import pytest
from app.services.image_processor import ImageProcessor


class TestImageProcessor:

    def test_decode_valid_base64_image(self):
        """Should decode a valid base64 JPEG image to numpy array."""
        processor = ImageProcessor()
        b64 = self._create_valid_image()
        image = processor.decode_base64_image(b64)
        assert image is not None
        assert image.shape[0] > 0
        assert image.shape[1] > 0

    def test_decode_with_data_url_prefix(self):
        """Should handle data URL prefix in base64 string."""
        processor = ImageProcessor()
        b64 = self._create_valid_image()
        with_prefix = f"data:image/jpeg;base64,{b64.split(',')[-1] if ',' in b64 else b64}"
        image = processor.decode_base64_image(with_prefix)
        assert image is not None
        assert image.shape[0] > 0

    def test_decode_empty_string_raises(self):
        """Should raise ValueError on empty string."""
        processor = ImageProcessor()
        with pytest.raises(ValueError, match="empty"):
            processor.decode_base64_image("")

    def test_decode_invalid_base64_raises(self):
        """Should raise ValueError on invalid base64."""
        processor = ImageProcessor()
        with pytest.raises(ValueError, match="Invalid base64"):
            processor.decode_base64_image("!!!not-base64!!!")

    def test_decode_oversized_image_raises(self):
        """Should raise ValueError when image exceeds max size."""
        processor = ImageProcessor()
        # Generate a very large image
        import numpy as np
        from PIL import Image
        import io
        img = np.random.randint(0, 255, (3000, 3000, 3), dtype=np.uint8)
        pil_img = Image.fromarray(img)
        buf = io.BytesIO()
        pil_img.save(buf, format="JPEG")
        b64 = base64.b64encode(buf.getvalue()).decode("ascii")
        assert len(buf.getvalue()) > processor.MAX_SIZE_BYTES, "Test image must exceed max size"
        with pytest.raises(ValueError, match="exceeds maximum"):
            processor.decode_base64_image(b64)

    def test_image_quality_returns_float(self):
        """Should return a quality score between 0 and 1."""
        processor = ImageProcessor()
        import numpy as np
        image = np.random.randint(0, 255, (100, 100, 3), dtype=np.uint8)
        quality = processor.calculate_image_quality(image)
        assert isinstance(quality, float)
        assert 0.0 <= quality <= 1.0

    def test_image_quality_empty_image(self):
        """Should return 0.0 for empty image."""
        processor = ImageProcessor()
        import numpy as np
        quality = processor.calculate_image_quality(np.array([]))
        assert quality == 0.0

    def test_get_image_info(self):
        """Should return image dimensions."""
        processor = ImageProcessor()
        b64 = self._create_valid_image()
        info = processor.get_image_info(b64)
        assert "width" in info
        assert "height" in info
        assert info["width"] > 0
        assert info["height"] > 0

    def _create_valid_image(self) -> str:
        """Helper to create a valid base64 image."""
        import numpy as np
        from PIL import Image
        import io
        img = np.ones((100, 100, 3), dtype=np.uint8) * 128
        pil_img = Image.fromarray(img)
        buf = io.BytesIO()
        pil_img.save(buf, format="JPEG")
        return base64.b64encode(buf.getvalue()).decode("ascii")

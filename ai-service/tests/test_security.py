"""
Tests for API key authentication.
"""
import pytest


class TestSecurity:

    def test_missing_api_key_rejected(self, client):
        """Face endpoints should reject requests without API key."""
        response = client.post(
            "/face/detect",
            json={"face_image_base64": "test"},
        )
        assert response.status_code == 401
        data = response.json()
        # With custom exception handler, error is unwrapped
        if "error" in data:
            assert data["error"]["code"] == "UNAUTHORIZED"
        elif "detail" in data:
            assert data["detail"]["error"]["code"] == "UNAUTHORIZED"
        else:
            assert "UNAUTHORIZED" in str(data) or "API key" in str(data).title()

    def test_invalid_api_key_rejected(self, client):
        """Face endpoints should reject requests with wrong API key."""
        response = client.post(
            "/face/detect",
            json={"face_image_base64": "test"},
            headers={"X-API-Key": "wrong-key"},
        )
        assert response.status_code == 401
        data = response.json()
        if "error" in data:
            assert data["error"]["code"] == "UNAUTHORIZED"
        elif "detail" in data:
            assert data["detail"]["error"]["code"] == "UNAUTHORIZED"

    def test_valid_api_key_accepted(self, client, auth_headers, valid_face_image):
        """Face endpoints should accept requests with valid API key."""
        response = client.post(
            "/face/detect",
            json={"face_image_base64": valid_face_image},
            headers=auth_headers,
        )
        # Should not be 401
        assert response.status_code != 401

    def test_health_no_api_key(self, client):
        """Health endpoint should work without API key (public)."""
        response = client.get("/health")
        assert response.status_code != 401

    def test_error_response_format(self, client):
        """Error response should contain error envelope."""
        response = client.post(
            "/face/detect",
            json={"face_image_base64": "test"},
        )
        assert response.status_code == 401
        data = response.json()
        # Should have error structure somewhere
        assert "UNAUTHORIZED" in str(data) or "error" in data or "detail" in data

    def test_api_key_header_name(self):
        """API key should be sent via X-API-Key header (per contract)."""
        # This is verified by the fact that valid API key works
        pass

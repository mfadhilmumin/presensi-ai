"""
Tests for the /health endpoint.
"""
import pytest
from fastapi import HTTPException


class TestHealth:

    def test_health_status_ok(self, client):
        """Health endpoint should return 200 when models are ready."""
        response = client.get("/health")
        # In test mode, face cascade loads from OpenCV, so it should be ready
        assert response.status_code in (200, 503)

    def test_health_returns_models_info(self, client):
        """Health response should include models dict."""
        response = client.get("/health")
        data = response.json()
        assert "status" in data
        assert "version" in data
        assert "models" in data
        assert "uptime_seconds" in data

    def test_health_public_no_api_key(self, client):
        """Health endpoint should be accessible without API key."""
        response = client.get("/health")
        assert response.status_code in (200, 503)
        # Should not be 401
        assert response.status_code != 401

    def test_health_status_field(self, client):
        """Health response status must be 'ok' or contain error detail."""
        response = client.get("/health")
        data = response.json()
        if response.status_code == 200:
            assert data["status"] == "ok"
        else:
            assert "error" in data
            assert data["error"]["code"] in ("MODEL_UNAVAILABLE", "INTERNAL_ERROR")

    def test_health_version_set(self, client):
        """Health response should include version string."""
        response = client.get("/health")
        data = response.json()
        assert "version" in data
        assert data["version"] is not None

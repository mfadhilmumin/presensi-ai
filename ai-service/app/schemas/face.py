"""
Schemas for face processing endpoints.
"""
from pydantic import BaseModel, Field
from typing import Any, List, Optional, Dict


class FaceRequest(BaseModel):
    face_image_base64: str = Field(..., description="Base64-encoded face image (JPEG/PNG)")


class FaceMetadata(BaseModel):
    queue_id: Optional[int] = None
    record_id: Optional[int] = None
    session_id: Optional[int] = None
    attendance_date: Optional[str] = None
    captured_at: Optional[str] = None
    latitude: Optional[float] = None
    longitude: Optional[float] = None


class FaceVerifyRequest(BaseModel):
    student_id: int
    reference_embedding: List[float] = Field(..., min_length=1, max_length=2048)
    embedding_dimension: int = 512
    face_image_base64: str
    metadata: Optional[FaceMetadata] = None


class FaceBoundingBox(BaseModel):
    x: int
    y: int
    width: int
    height: int


class DetectedFace(BaseModel):
    bbox: List[int] = Field(..., min_length=4, max_length=4)
    landmarks: List[List[float]] = Field(default_factory=list)
    quality_score: float = Field(..., ge=0.0, le=1.0)


class FaceDetectResponse(BaseModel):
    face_detected: bool
    face_count: int
    faces: List[DetectedFace] = Field(default_factory=list)


class FaceEmbedResponse(BaseModel):
    embedding: List[float]
    dimension: int
    quality_score: float
    face_count: int
    model_version: str
    model_mode: str


class FaceEnrollResponse(BaseModel):
    embedding: List[float]
    dimension: int
    quality_score: float
    success: bool
    model_mode: str


class LivenessDetails(BaseModel):
    blink_detected: bool
    head_pose_passed: bool
    texture_score: float


class FaceLivenessResponse(BaseModel):
    is_live: bool
    liveness_score: float
    details: LivenessDetails


class FaceVerifyResponse(BaseModel):
    matched: bool
    similarity: float
    liveness_score: float
    liveness_passed: bool
    face_detected: bool
    face_count: int
    face_quality: float
    processing_time_ms: int
    model_version: str
    model_mode: str


class HealthResponse(BaseModel):
    status: str
    version: str
    models: Dict[str, str]
    uptime_seconds: float

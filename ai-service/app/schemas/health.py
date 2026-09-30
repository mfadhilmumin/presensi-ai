from pydantic import BaseModel
from typing import Dict, Any


class HealthResponse(BaseModel):
    status: str
    version: str
    models: Dict[str, Any]
    uptime_seconds: float

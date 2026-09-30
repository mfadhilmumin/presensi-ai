# syntax=docker/dockerfile:1

FROM python:3.11-slim

WORKDIR /app

# Install system dependencies for OpenCV
RUN apt-get update && apt-get install -y \
    libgl1-mesa-glx \
    libglib2.0-0 \
    libsm6 \
    libxext6 \
    libxrender1 \
    && rm -rf /var/lib/apt/lists/*

# Copy requirements first for layer caching
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# Install dev dependencies only for non-production
# (uncomment below if running tests inside container)
# COPY requirements-dev.txt .
# RUN pip install --no-cache-dir -r requirements-dev.txt

# Copy application code
COPY app/ ./app/
COPY pytest.ini ./
COPY models/ /models/

# Expose port
EXPOSE 8000

# Run as non-root user
RUN useradd -m appuser && chown -R appuser:appuser /app /models
USER appuser

# Health check
HEALTHCHECK --interval=30s --timeout=10s --start-period=30s --retries=3 \
    CMD python -c "import urllib.request; urllib.request.urlopen('http://localhost:8000/health').read()" || exit 1

# Start service
CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8000"]

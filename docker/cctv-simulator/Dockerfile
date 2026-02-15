# =============================================
# Builder stage: compile Pillow from source
# =============================================
FROM python:3.12-alpine AS builder

# Build dependencies for Pillow (JPEG, PNG, FreeType support)
RUN apk add --no-cache \
    build-base \
    jpeg-dev \
    zlib-dev \
    freetype-dev

# Install Python packages to a custom prefix (clean COPY to production)
COPY cctv-simulator/requirements.txt /tmp/requirements.txt
RUN pip install --no-cache-dir --prefix=/install -r /tmp/requirements.txt

# =============================================
# Production stage: minimal runtime image
# =============================================
FROM python:3.12-alpine

# Runtime libraries only (no compilers, no -dev headers)
RUN apk add --no-cache \
    jpeg \
    zlib \
    freetype \
    lcms2 \
    ttf-dejavu

# Copy pre-compiled Python packages from builder
COPY --from=builder /install /usr/local

WORKDIR /app

# Copy only runtime application files (no tests, no .venv, no K8s manifests)
COPY cctv-simulator/*.py ./
COPY cctv-simulator/backgrounds/ ./backgrounds/

# Create temp output directory
RUN mkdir -p /tmp/cctv-output

# Environment defaults
ENV CONFIG_PATH=/shared-data/managed_config.json
ENV OUTPUT_DIR=/tmp/cctv-output
ENV BACKGROUNDS_DIR=/app/backgrounds
ENV CONFIG_RELOAD_SECONDS=60
ENV TZ=Asia/Bangkok
ENV PYTHONUNBUFFERED=1

ENTRYPOINT ["python", "-u", "main.py"]

FROM python:3.12-slim

# System dependencies for Pillow + fonts
RUN apt-get update && apt-get install -y --no-install-recommends \
    fonts-dejavu-core \
    libjpeg62-turbo-dev \
    zlib1g-dev \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# Python dependencies (Pillow only)
COPY cctv-simulator/requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# Application code
COPY cctv-simulator/ .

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

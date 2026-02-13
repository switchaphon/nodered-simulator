"""CCTV Snapshot Simulator — Entry point."""

import logging
import os
import signal
import sys
import time

from camera import CameraManager
from config import ConfigError, load_config

logger = logging.getLogger("cctv-simulator")


def setup_logging():
    """Configure structured logging with timestamps."""
    logging.basicConfig(
        level=logging.INFO,
        format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
        datefmt="%Y-%m-%d %H:%M:%S",
        stream=sys.stdout,
    )


def cleanup_stale_files(output_dir: str, max_age_seconds: int = 3600):
    """Delete files in output_dir older than max_age_seconds (default 60 min)."""
    now = time.time()
    try:
        for filename in os.listdir(output_dir):
            filepath = os.path.join(output_dir, filename)
            if os.path.isfile(filepath):
                age = now - os.path.getmtime(filepath)
                if age > max_age_seconds:
                    os.remove(filepath)
                    logger.info("Cleaned up stale file: %s (age: %ds)", filename, int(age))
    except OSError as e:
        logger.warning("Stale file cleanup error: %s", e)


def wait_for_config(config_path: str, retry_interval: int = 10):
    """Block until config file exists, retrying every retry_interval seconds."""
    while not os.path.exists(config_path):
        logger.warning("Config file not found: %s — retrying in %ds", config_path, retry_interval)
        time.sleep(retry_interval)
    logger.info("Config file found: %s", config_path)


def main():
    setup_logging()

    # Environment variables
    config_path = os.environ.get("CONFIG_PATH", "/shared-data/managed_config.json")
    output_dir = os.environ.get("OUTPUT_DIR", "/tmp/cctv-output")
    backgrounds_dir = os.environ.get("BACKGROUNDS_DIR", "/app/backgrounds")
    reload_seconds = int(os.environ.get("CONFIG_RELOAD_SECONDS", "60"))

    logger.info("CCTV Simulator starting")
    logger.info("  CONFIG_PATH=%s", config_path)
    logger.info("  OUTPUT_DIR=%s", output_dir)
    logger.info("  BACKGROUNDS_DIR=%s", backgrounds_dir)
    logger.info("  CONFIG_RELOAD_SECONDS=%d", reload_seconds)

    # Create output directory
    os.makedirs(output_dir, exist_ok=True)

    # Graceful shutdown via signal
    shutdown = False

    def handle_signal(signum, frame):
        nonlocal shutdown
        logger.info("Received signal %d, shutting down...", signum)
        shutdown = True

    signal.signal(signal.SIGTERM, handle_signal)
    signal.signal(signal.SIGINT, handle_signal)

    # Wait for config file (handles race with web-ui deploy)
    wait_for_config(config_path)

    # Start camera manager
    manager = CameraManager(config_path, output_dir, backgrounds_dir)
    try:
        manager.start()
    except ConfigError as e:
        logger.error("Failed to start: %s", e)
        sys.exit(1)

    # Main loop: reload config + cleanup stale files
    logger.info("Entering main loop (reload every %ds)", reload_seconds)
    while not shutdown:
        time.sleep(reload_seconds)
        if shutdown:
            break

        try:
            manager.reload_config()
        except Exception as e:
            logger.error("Config reload error: %s", e)

        cleanup_stale_files(output_dir)

    # Graceful shutdown
    logger.info("Stopping all cameras...")
    manager.stop()
    logger.info("CCTV Simulator stopped")


if __name__ == "__main__":
    main()

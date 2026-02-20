"""CCTV Snapshot Simulator — Entry point."""

import logging
import os
import signal
import sys
import time

from camera import CameraManager
from config import ConfigError, load_config
from reload_server import ReloadServer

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
    trigger_check_interval = int(os.environ.get("TRIGGER_CHECK_INTERVAL", "5"))
    trigger_file = os.environ.get("TRIGGER_FILE", "/shared-data/.cctv-reload")
    reload_server_port = int(os.environ.get("RELOAD_SERVER_PORT", "8080"))

    logger.info("CCTV Simulator starting")
    logger.info("  CONFIG_PATH=%s", config_path)
    logger.info("  OUTPUT_DIR=%s", output_dir)
    logger.info("  BACKGROUNDS_DIR=%s", backgrounds_dir)
    logger.info("  TRIGGER_CHECK_INTERVAL=%d", trigger_check_interval)
    logger.info("  TRIGGER_FILE=%s", trigger_file)
    logger.info("  RELOAD_SERVER_PORT=%d", reload_server_port)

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

    reload_requested = False

    def handle_sighup(signum, frame):
        nonlocal reload_requested
        logger.info("Received SIGHUP, requesting config reload...")
        reload_requested = True

    signal.signal(signal.SIGHUP, handle_sighup)

    # Wait for config file (handles race with web-ui deploy)
    wait_for_config(config_path)

    # Start camera manager
    manager = CameraManager(config_path, output_dir, backgrounds_dir)
    try:
        manager.start()
    except ConfigError as e:
        logger.error("Failed to start: %s", e)
        sys.exit(1)

    # Start HTTP reload server (POST /reload for immediate config reload)
    reload_server = ReloadServer(manager, port=reload_server_port)
    reload_server.start()

    # Main loop: trigger-file check + SIGHUP flag + cleanup
    logger.info("Entering main loop (trigger check every %ds)", trigger_check_interval)
    cleanup_counter = 0
    cleanup_interval = 12  # Run cleanup every 60s (12 x 5s)

    while not shutdown:
        try:
            time.sleep(trigger_check_interval)
        except InterruptedError:
            pass  # SIGHUP interrupted sleep — not an error

        if shutdown:
            break

        # Check for trigger file OR SIGHUP flag
        should_reload = False
        if reload_requested:
            logger.info("SIGHUP reload requested, forcing config reload...")
            reload_requested = False
            should_reload = True
        elif os.path.exists(trigger_file):
            logger.info("Reload trigger detected, forcing config reload...")
            try:
                os.remove(trigger_file)
            except OSError as e:
                logger.warning("Failed to remove trigger file: %s", e)
            should_reload = True

        if should_reload:
            try:
                manager.force_reload()
            except Exception as e:
                logger.error("Config reload error: %s", e)

        # Periodic cleanup (throttled to every ~60s)
        cleanup_counter += 1
        if cleanup_counter >= cleanup_interval:
            cleanup_stale_files(output_dir)
            cleanup_counter = 0

    # Graceful shutdown
    logger.info("Stopping all cameras...")
    manager.stop()
    logger.info("CCTV Simulator stopped")


if __name__ == "__main__":
    main()

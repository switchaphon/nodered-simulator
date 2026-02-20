"""Camera thread and manager for CCTV snapshot generation."""

import logging
import os
import threading

from config import CameraConfig, extract_cctv_devices, get_config_mtime, load_config
from ftp_uploader import FtpUploadError, upload_to_ftp
from image_generator import create_image, generate_filename, resolve_background

logger = logging.getLogger(__name__)


class CameraThread(threading.Thread):
    """One daemon thread per camera — generates and uploads snapshots."""

    def __init__(self, config: CameraConfig, output_dir: str, backgrounds_dir: str):
        super().__init__(daemon=True)
        self.config = config
        self.output_dir = output_dir
        self.backgrounds_dir = backgrounds_dir
        self._stop_event = threading.Event()
        self.name = f"Camera-{config.commu_id}"

    def stop(self):
        self._stop_event.set()

    def run(self):
        logger.info("[%s] Started (interval=%ds, targets=%d)",
                     self.config.commu_id, self.config.interval_seconds, len(self.config.ftp_targets))

        while not self._stop_event.is_set():
            try:
                self._capture_and_upload()
            except Exception as e:
                logger.error("[%s] Unexpected error: %s", self.config.commu_id, e)

            self._stop_event.wait(timeout=self.config.interval_seconds)

        logger.info("[%s] Stopped", self.config.commu_id)

    def _capture_and_upload(self):
        bg_path = resolve_background(self.config.background_image, self.backgrounds_dir)
        filename = generate_filename(self.config.device_id)
        local_path = os.path.join(self.output_dir, filename)

        create_image(bg_path, local_path,
                     device_name=self.config.device_name,
                     device_id=self.config.device_id)
        logger.debug("[%s] Generated %s", self.config.commu_id, filename)

        all_success = True
        for target in self.config.ftp_targets:
            try:
                upload_to_ftp(local_path, filename, target)
            except FtpUploadError as e:
                logger.warning("[%s] Upload failed to %s: %s", self.config.commu_id, target.host, e)
                all_success = False

        if all_success:
            try:
                os.remove(local_path)
            except OSError:
                pass
        else:
            logger.warning("[%s] Keeping local file %s (partial upload failure)", self.config.commu_id, filename)


class CameraManager:
    """Manages camera thread lifecycle with config hot-reload."""

    def __init__(self, config_path: str, output_dir: str, backgrounds_dir: str):
        self.config_path = config_path
        self.output_dir = output_dir
        self.backgrounds_dir = backgrounds_dir
        self._lock = threading.Lock()
        self._cameras: dict[str, CameraThread] = {}
        self._last_mtime: float = 0

    def start(self):
        """Load config and start camera threads."""
        self._load_and_apply()

    def stop(self):
        """Stop all camera threads."""
        with self._lock:
            for device_id, thread in self._cameras.items():
                logger.info("Stopping camera %s", device_id)
                thread.stop()
            for thread in self._cameras.values():
                if thread.is_alive():
                    thread.join(timeout=10)
            self._cameras.clear()

    def reload_config(self):
        """Re-read config and apply changes if file modified."""
        try:
            mtime = get_config_mtime(self.config_path)
            if mtime == self._last_mtime:
                return
            logger.info("Config file changed, reloading...")
            self._load_and_apply()
        except Exception as e:
            logger.error("Config reload failed: %s", e)

    def force_reload(self):
        """Force config reload without mtime check."""
        logger.info("Forcing config reload (skip mtime check)")
        self._load_and_apply()

    def _load_and_apply(self):
        config = load_config(self.config_path)
        new_cameras = extract_cctv_devices(config)
        self._last_mtime = get_config_mtime(self.config_path)

        new_ids = {cam.device_id for cam in new_cameras}
        new_configs = {cam.device_id: cam for cam in new_cameras}

        with self._lock:
            # Stop removed/changed cameras
            to_remove = []
            for device_id, thread in self._cameras.items():
                if device_id not in new_ids or self._config_changed(thread.config, new_configs.get(device_id)):
                    thread.stop()
                    if thread.is_alive():
                        thread.join(timeout=10)
                    to_remove.append(device_id)

            for device_id in to_remove:
                del self._cameras[device_id]

            # Start new/changed cameras
            for cam_config in new_cameras:
                if cam_config.device_id not in self._cameras:
                    if not cam_config.ftp_targets:
                        logger.warning("Skipping camera %s: no ftp_targets", cam_config.device_id)
                        continue
                    thread = CameraThread(cam_config, self.output_dir, self.backgrounds_dir)
                    thread.start()
                    self._cameras[cam_config.device_id] = thread

        logger.info("Active cameras: %d", len(self._cameras))

    @staticmethod
    def _config_changed(old: CameraConfig, new: CameraConfig | None) -> bool:
        if new is None:
            return True
        if (old.interval_seconds != new.interval_seconds
                or old.background_image != new.background_image
                or old.device_name != new.device_name
                or len(old.ftp_targets) != len(new.ftp_targets)):
            return True
        for o, n in zip(old.ftp_targets, new.ftp_targets):
            if (o.host != n.host or o.port != n.port
                    or o.username != n.username or o.password != n.password
                    or o.remote_path != n.remote_path):
                return True
        return False

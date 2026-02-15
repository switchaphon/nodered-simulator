"""Configuration loading and CCTV device extraction."""

import json
import logging
import os
import re
from dataclasses import dataclass, field

logger = logging.getLogger(__name__)


class ConfigError(Exception):
    """Raised when configuration cannot be loaded or parsed."""


@dataclass
class FtpTarget:
    host: str
    port: int = 21
    username: str = ''
    password: str = ''
    remote_path: str = '/'
    passive_mode: bool = True


@dataclass
class CameraConfig:
    device_id: str
    station_id: str
    commu_id: str
    interval_seconds: float
    background_image: str
    ftp_targets: list = field(default_factory=list)
    is_offline: bool = False
    device_name: str = ''


def load_config(path: str) -> dict:
    """Parse managed_config.json, return raw dict."""
    if not os.path.exists(path):
        raise ConfigError(f"Config file not found: {path}")
    try:
        with open(path, 'r') as f:
            return json.load(f)
    except json.JSONDecodeError as e:
        raise ConfigError(f"Invalid JSON in {path}: {e}")


def get_config_mtime(path: str) -> int:
    """Return file modification time (nanoseconds) for change detection."""
    return os.stat(path).st_mtime_ns


def merge_template_with_device(template: dict, device: dict, station_id: str) -> CameraConfig:
    """Merge template defaults with device overrides. Device wins."""
    interval_min = template.get('snapshot_interval_minutes', 1)
    ftp_targets = template.get('ftp_targets', [])
    background = template.get('background_image', 'default')

    if 'snapshot_interval_minutes' in device:
        interval_min = device['snapshot_interval_minutes']
    if 'ftp_targets' in device:
        ftp_targets = device['ftp_targets']
    if 'background_image' in device:
        background = device['background_image']

    return CameraConfig(
        device_id=device['id'],
        station_id=station_id,
        commu_id=device.get('commu_id', ''),
        interval_seconds=interval_min * 60,
        background_image=background,
        ftp_targets=_parse_ftp_targets(ftp_targets, device['id']),
        is_offline=device.get('offline', False),
        device_name=device.get('device_name', device.get('commu_id', '')),
    )


def _resolve_env_vars(value: str) -> str:
    """Replace ${VAR_NAME} patterns with environment variable values."""
    if not isinstance(value, str):
        return value
    return re.sub(r'\$\{(\w+)\}', lambda m: os.environ.get(m.group(1), ''), value)


def _parse_ftp_targets(targets: list, device_id: str) -> list:
    """Parse FTP target dicts into FtpTarget objects with helpful errors."""
    result = []
    for i, t in enumerate(targets):
        try:
            resolved = {k: _resolve_env_vars(v) if isinstance(v, str) else v for k, v in t.items()}
            # Convert port to int after env var resolution (${FTP_PORT} resolves to string "21")
            if 'port' in resolved and isinstance(resolved['port'], str):
                resolved['port'] = int(resolved['port']) if resolved['port'] else 21
            result.append(FtpTarget(**resolved))
        except (TypeError, ValueError) as e:
            raise ConfigError(f"Invalid FTP target #{i} for device {device_id}: {e}")
    return result


def extract_cctv_devices(config: dict) -> list:
    """Filter CCTV_v1 devices from config. Skip offline and empty ftp_targets."""
    templates = config.get('device_templates', {})
    cctv_template = templates.get('CCTV_v1')
    if not cctv_template:
        return []

    cameras = []
    for station_id, station in config.get('stations', {}).items():
        if station.get('enabled') is False:
            logger.info("Skipping disabled station %s", station_id)
            continue
        for device in station.get('devices', []):
            if device.get('template') != 'CCTV_v1':
                continue
            if device.get('offline', False):
                logger.info("Skipping offline CCTV device %s", device.get('id', '?'))
                continue

            cam = merge_template_with_device(cctv_template, device, station_id)

            if not cam.ftp_targets:
                logger.warning("Skipping CCTV device %s: no ftp_targets configured", cam.device_id)
                continue

            cameras.append(cam)

    return cameras

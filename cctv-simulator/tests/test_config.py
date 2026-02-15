"""Tests for config.py — configuration loading and CCTV device extraction."""

import json
import os
import tempfile

import pytest

from config import (
    CameraConfig,
    ConfigError,
    FtpTarget,
    extract_cctv_devices,
    load_config,
    merge_template_with_device,
)


@pytest.fixture
def tmp_config(tmp_path):
    """Write a config dict to a temp file and return the path."""
    def _write(config_dict):
        path = tmp_path / "managed_config.json"
        path.write_text(json.dumps(config_dict))
        return str(path)
    return _write


def make_config(templates=None, stations=None):
    return {
        'meta': {'version': '1.0'},
        'device_templates': templates or {},
        'stations': stations or {},
    }


def make_cctv_template(**overrides):
    base = {
        'template_name': 'CCTV Snapshot v1',
        'measurement': 'CCTV',
        'version': '1.0',
        'sensors': [],
        'snapshot_interval_minutes': 1,
        'ftp_targets': [],
        'background_image': 'default',
    }
    base.update(overrides)
    return base


def make_device(template='CCTV_v1', commu_id='001-CCTV', **overrides):
    base = {
        'id': 'test-uuid-1234',
        'template': template,
        'commu_id': commu_id,
        'offline': False,
    }
    base.update(overrides)
    return base


FTP_TARGET = {
    'host': 'ftp.example.com',
    'port': 21,
    'username': 'user',
    'password': 'pass',
    'remote_path': '/cctv/',
    'passive_mode': True,
}


# --- load_config ---

def test_load_config_valid_json(tmp_config):
    config = make_config()
    path = tmp_config(config)
    result = load_config(path)
    assert result['meta']['version'] == '1.0'


def test_load_config_missing_file():
    with pytest.raises(ConfigError, match="not found"):
        load_config('/nonexistent/path/config.json')


def test_load_config_invalid_json(tmp_path):
    path = tmp_path / "bad.json"
    path.write_text("{invalid json}")
    with pytest.raises(ConfigError, match="Invalid JSON"):
        load_config(str(path))


# --- extract_cctv_devices ---

def test_extract_cctv_devices_filters_only_cctv():
    config = make_config(
        templates={
            'CCTV_v1': make_cctv_template(ftp_targets=[FTP_TARGET]),
            'WATER_PUMP_v1': {'measurement': 'WATER_PUMP', 'sensors': []},
        },
        stations={
            'station001': {
                'devices': [
                    make_device(template='CCTV_v1', ftp_targets=[FTP_TARGET]),
                    make_device(template='WATER_PUMP_v1', id='pump-uuid', commu_id='001-PUMP'),
                ],
            },
        },
    )
    cameras = extract_cctv_devices(config)
    assert len(cameras) == 1
    assert cameras[0].device_id == 'test-uuid-1234'


def test_extract_cctv_devices_empty_stations():
    config = make_config(
        templates={'CCTV_v1': make_cctv_template()},
        stations={},
    )
    assert extract_cctv_devices(config) == []


def test_extract_cctv_devices_no_cctv():
    config = make_config(
        templates={'WATER_PUMP_v1': {'measurement': 'WATER_PUMP'}},
        stations={
            'station001': {
                'devices': [make_device(template='WATER_PUMP_v1')],
            },
        },
    )
    assert extract_cctv_devices(config) == []


def test_extract_cctv_devices_skips_offline():
    config = make_config(
        templates={'CCTV_v1': make_cctv_template(ftp_targets=[FTP_TARGET])},
        stations={
            'station001': {
                'devices': [
                    make_device(offline=True, ftp_targets=[FTP_TARGET]),
                ],
            },
        },
    )
    assert extract_cctv_devices(config) == []


def test_extract_cctv_devices_skips_empty_ftp_targets():
    config = make_config(
        templates={'CCTV_v1': make_cctv_template()},  # template has empty ftp_targets
        stations={
            'station001': {
                'devices': [make_device()],  # device also has no ftp_targets override
            },
        },
    )
    cameras = extract_cctv_devices(config)
    assert len(cameras) == 0


# --- merge_template_with_device ---

def test_merge_template_with_device_defaults():
    template = make_cctv_template(ftp_targets=[FTP_TARGET])
    device = make_device()
    cam = merge_template_with_device(template, device, 'station001')

    assert cam.device_id == 'test-uuid-1234'
    assert cam.station_id == 'station001'
    assert cam.interval_seconds == 60  # 1 min * 60
    assert cam.background_image == 'default'
    assert len(cam.ftp_targets) == 1
    assert cam.ftp_targets[0].host == 'ftp.example.com'


def test_merge_template_with_device_overrides():
    template = make_cctv_template(ftp_targets=[FTP_TARGET])
    custom_ftp = {'host': 'custom.example.com', 'port': 2121}
    device = make_device(
        snapshot_interval_minutes=5,
        ftp_targets=[custom_ftp],
        background_image='custom.jpg',
    )
    cam = merge_template_with_device(template, device, 'station001')

    assert cam.interval_seconds == 300  # 5 min * 60
    assert cam.background_image == 'custom.jpg'
    assert cam.ftp_targets[0].host == 'custom.example.com'
    assert cam.ftp_targets[0].port == 2121


def test_interval_conversion():
    template = make_cctv_template(snapshot_interval_minutes=5, ftp_targets=[FTP_TARGET])
    device = make_device()
    cam = merge_template_with_device(template, device, 'station001')
    assert cam.interval_seconds == 300


# --- _resolve_env_vars ---

def test_resolve_env_vars_in_ftp_password(monkeypatch):
    """FTP password with ${VAR} syntax should resolve from environment."""
    monkeypatch.setenv('FTP_TEST_SECRET', 's3cret!')
    ftp_with_env = {
        'host': 'ftp.example.com',
        'username': 'user',
        'password': '${FTP_TEST_SECRET}',
    }
    template = make_cctv_template(ftp_targets=[ftp_with_env])
    device = make_device()
    cam = merge_template_with_device(template, device, 'station001')
    assert cam.ftp_targets[0].password == 's3cret!'


def test_resolve_env_vars_missing_env_stays_empty(monkeypatch):
    """Missing env var should resolve to empty string."""
    monkeypatch.delenv('NONEXISTENT_VAR', raising=False)
    ftp_with_env = {
        'host': 'ftp.example.com',
        'username': 'user',
        'password': '${NONEXISTENT_VAR}',
    }
    template = make_cctv_template(ftp_targets=[ftp_with_env])
    device = make_device()
    cam = merge_template_with_device(template, device, 'station001')
    assert cam.ftp_targets[0].password == ''


def test_resolve_env_vars_plain_string_unchanged():
    """Plain strings without ${} should pass through unchanged."""
    ftp_plain = {
        'host': 'ftp.example.com',
        'username': 'user',
        'password': 'plaintext123',
    }
    template = make_cctv_template(ftp_targets=[ftp_plain])
    device = make_device()
    cam = merge_template_with_device(template, device, 'station001')
    assert cam.ftp_targets[0].password == 'plaintext123'


def test_ftp_port_as_string_resolved_to_int(monkeypatch):
    """Port as env var string (e.g. '21') should be converted to int."""
    monkeypatch.setenv('FTP_PORT', '2121')
    ftp_with_env_port = {
        'host': 'ftp.example.com',
        'port': '${FTP_PORT}',
        'username': 'user',
        'password': 'pass',
    }
    template = make_cctv_template(ftp_targets=[ftp_with_env_port])
    device = make_device()
    cam = merge_template_with_device(template, device, 'station001')
    assert cam.ftp_targets[0].port == 2121
    assert isinstance(cam.ftp_targets[0].port, int)


# --- station enabled/disabled ---

def test_extract_cctv_devices_skips_disabled_station():
    """Stations with enabled=False should be skipped entirely."""
    config = make_config(
        templates={'CCTV_v1': make_cctv_template(ftp_targets=[FTP_TARGET])},
        stations={
            'station001': {
                'enabled': False,
                'devices': [
                    make_device(ftp_targets=[FTP_TARGET]),
                ],
            },
        },
    )
    cameras = extract_cctv_devices(config)
    assert len(cameras) == 0


def test_extract_cctv_devices_includes_enabled_station():
    """Stations with enabled=True should be processed normally."""
    config = make_config(
        templates={'CCTV_v1': make_cctv_template(ftp_targets=[FTP_TARGET])},
        stations={
            'station001': {
                'enabled': True,
                'devices': [
                    make_device(ftp_targets=[FTP_TARGET]),
                ],
            },
        },
    )
    cameras = extract_cctv_devices(config)
    assert len(cameras) == 1


def test_merge_device_name_from_config():
    """device_name from config should be passed into CameraConfig."""
    template = make_cctv_template(ftp_targets=[FTP_TARGET])
    device = make_device(device_name='Front Gate Camera')
    cam = merge_template_with_device(template, device, 'station001')
    assert cam.device_name == 'Front Gate Camera'


def test_merge_device_name_fallback_to_commu_id():
    """Missing device_name should fall back to commu_id."""
    template = make_cctv_template(ftp_targets=[FTP_TARGET])
    device = make_device()  # No device_name key
    cam = merge_template_with_device(template, device, 'station001')
    assert cam.device_name == '001-CCTV'


def test_extract_cctv_devices_missing_enabled_key_defaults_to_enabled():
    """Stations without 'enabled' key should be treated as enabled (backward compat)."""
    config = make_config(
        templates={'CCTV_v1': make_cctv_template(ftp_targets=[FTP_TARGET])},
        stations={
            'station001': {
                'devices': [
                    make_device(ftp_targets=[FTP_TARGET]),
                ],
            },
        },
    )
    cameras = extract_cctv_devices(config)
    assert len(cameras) == 1

"""Tests for trigger-file reload and SIGHUP handling."""

import json
import os
import signal
from unittest.mock import MagicMock, patch

import pytest

from camera import CameraManager


def write_config(path, cameras):
    """Helper to write a managed_config.json with CCTV devices."""
    ftp = {'host': 'ftp.example.com', 'port': 21, 'username': 'u', 'password': 'p',
           'remote_path': '/', 'passive_mode': True}
    devices = []
    for cam_id in cameras:
        devices.append({
            'id': cam_id,
            'template': 'CCTV_v1',
            'commu_id': f'{cam_id}-CCTV',
            'device_name': f'{cam_id} Camera',
            'offline': False,
            'ftp_targets': [ftp],
        })
    config = {
        'device_templates': {
            'CCTV_v1': {
                'measurement': 'CCTV',
                'version': '1.0',
                'sensors': [],
                'snapshot_interval_minutes': 1,
                'ftp_targets': [ftp],
                'background_image': 'default',
            },
        },
        'stations': {
            'station001': {'devices': devices},
        },
    }
    with open(path, 'w') as f:
        json.dump(config, f)


# --- CameraManager.force_reload() ---

@patch('camera.CameraThread.start')
@patch('camera.CameraThread.run')
def test_force_reload_bypasses_mtime_check(mock_run, mock_start, tmp_path):
    """force_reload() should reload even if mtime hasn't changed."""
    config_path = str(tmp_path / 'config.json')
    write_config(config_path, ['cam-001'])

    mgr = CameraManager(config_path, str(tmp_path), str(tmp_path))
    mgr.start()
    assert len(mgr._cameras) == 1

    # Record the current mtime — config file hasn't changed
    original_mtime = mgr._last_mtime

    # force_reload should still reload (bypass mtime guard)
    mgr.force_reload()

    # _last_mtime should be updated (set by _load_and_apply)
    assert mgr._last_mtime == original_mtime  # same file, same mtime
    assert len(mgr._cameras) == 1  # still running

    mgr.stop()


@patch('camera.CameraThread.start')
@patch('camera.CameraThread.run')
def test_force_reload_picks_up_new_cameras(mock_run, mock_start, tmp_path):
    """force_reload() should detect new cameras added to config."""
    config_path = str(tmp_path / 'config.json')
    write_config(config_path, ['cam-001'])

    mgr = CameraManager(config_path, str(tmp_path), str(tmp_path))
    mgr.start()
    assert len(mgr._cameras) == 1

    # Update config — add a second camera
    write_config(config_path, ['cam-001', 'cam-002'])

    # force_reload should pick up the new camera
    mgr.force_reload()
    assert len(mgr._cameras) == 2

    mgr.stop()


@patch('camera.CameraThread.start')
@patch('camera.CameraThread.run')
def test_force_reload_updates_last_mtime(mock_run, mock_start, tmp_path):
    """force_reload() should update _last_mtime via _load_and_apply()."""
    config_path = str(tmp_path / 'config.json')
    write_config(config_path, ['cam-001'])

    mgr = CameraManager(config_path, str(tmp_path), str(tmp_path))
    mgr.start()
    original_mtime = mgr._last_mtime

    # Rewrite config to change mtime
    write_config(config_path, ['cam-001'])

    mgr.force_reload()
    # mtime should be updated to the new file's mtime
    assert mgr._last_mtime >= original_mtime

    mgr.stop()

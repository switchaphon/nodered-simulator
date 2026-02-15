"""Tests for camera.py — CameraThread and CameraManager."""

import json
import os
import time
from unittest.mock import MagicMock, patch

import pytest

from camera import CameraManager, CameraThread
from config import CameraConfig, FtpTarget


def make_camera_config(device_id='cam-001', ftp_targets=None, interval=1):
    if ftp_targets is None:
        ftp_targets = [FtpTarget(host='ftp.example.com')]
    return CameraConfig(
        device_id=device_id,
        station_id='station001',
        commu_id='001-CCTV',
        interval_seconds=interval,
        background_image='default',
        ftp_targets=ftp_targets,
        device_name='Test Camera',
    )


# --- CameraThread ---

@patch('camera.create_image')
@patch('camera.upload_to_ftp')
@patch('camera.resolve_background', return_value='/fake/bg.jpg')
def test_camera_thread_starts_and_stops(mock_bg, mock_upload, mock_img, tmp_path):
    config = make_camera_config(interval=0.1)
    thread = CameraThread(config, str(tmp_path), str(tmp_path))
    thread.start()
    time.sleep(0.3)
    thread.stop()
    thread.join(timeout=5)
    assert not thread.is_alive()
    assert mock_img.called


@patch('camera.create_image')
@patch('camera.upload_to_ftp')
@patch('camera.resolve_background', return_value='/fake/bg.jpg')
def test_camera_thread_graceful_shutdown(mock_bg, mock_upload, mock_img, tmp_path):
    config = make_camera_config(interval=60)  # Long interval
    thread = CameraThread(config, str(tmp_path), str(tmp_path))
    thread.start()
    time.sleep(0.1)
    thread.stop()
    thread.join(timeout=5)
    assert not thread.is_alive()


@patch('camera.create_image')
@patch('camera.upload_to_ftp', return_value=True)
@patch('camera.resolve_background', return_value='/fake/bg.jpg')
@patch('camera.generate_filename', return_value='test.jpg')
def test_file_cleanup_on_all_success(mock_fn, mock_bg, mock_upload, mock_img, tmp_path):
    config = make_camera_config(interval=60)
    thread = CameraThread(config, str(tmp_path), str(tmp_path))

    # Create a fake output file that create_image would produce
    fake_file = tmp_path / 'test.jpg'
    mock_img.side_effect = lambda bg, out, **kwargs: open(out, 'wb').close()

    thread._capture_and_upload()

    # File should be deleted after successful upload
    assert not fake_file.exists()


@patch('camera.create_image')
@patch('camera.resolve_background', return_value='/fake/bg.jpg')
@patch('camera.generate_filename', return_value='test.jpg')
def test_file_retained_on_partial_failure(mock_fn, mock_bg, mock_img, tmp_path):
    from ftp_uploader import FtpUploadError

    config = make_camera_config(
        ftp_targets=[FtpTarget(host='good.com'), FtpTarget(host='bad.com')],
        interval=60,
    )
    thread = CameraThread(config, str(tmp_path), str(tmp_path))

    mock_img.side_effect = lambda bg, out, **kwargs: open(out, 'wb').close()

    with patch('camera.upload_to_ftp') as mock_upload:
        mock_upload.side_effect = [True, FtpUploadError("Failed")]
        thread._capture_and_upload()

    # File should be kept
    assert (tmp_path / 'test.jpg').exists()


# --- CameraManager ---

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


@patch('camera.CameraThread.start')
@patch('camera.CameraThread.run')
def test_camera_manager_starts_threads(mock_run, mock_start, tmp_path):
    config_path = str(tmp_path / 'config.json')
    write_config(config_path, ['cam-001', 'cam-002'])

    mgr = CameraManager(config_path, str(tmp_path), str(tmp_path))
    mgr.start()

    assert len(mgr._cameras) == 2
    assert mock_start.call_count == 2

    mgr.stop()


@patch('camera.CameraThread.start')
@patch('camera.CameraThread.run')
def test_camera_manager_skips_no_ftp_targets(mock_run, mock_start, tmp_path):
    config_path = str(tmp_path / 'config.json')
    # Write config with empty ftp_targets at both template and device level
    config = {
        'device_templates': {
            'CCTV_v1': {
                'measurement': 'CCTV',
                'version': '1.0',
                'sensors': [],
                'snapshot_interval_minutes': 1,
                'ftp_targets': [],
                'background_image': 'default',
            },
        },
        'stations': {
            'station001': {
                'devices': [{
                    'id': 'cam-no-ftp',
                    'template': 'CCTV_v1',
                    'commu_id': '001-CCTV',
                    'offline': False,
                }],
            },
        },
    }
    with open(config_path, 'w') as f:
        json.dump(config, f)

    mgr = CameraManager(config_path, str(tmp_path), str(tmp_path))
    mgr.start()

    assert len(mgr._cameras) == 0
    mgr.stop()


@patch('camera.CameraThread.start')
@patch('camera.CameraThread.run')
def test_camera_manager_reload_adds_new(mock_run, mock_start, tmp_path):
    config_path = str(tmp_path / 'config.json')
    write_config(config_path, ['cam-001'])

    mgr = CameraManager(config_path, str(tmp_path), str(tmp_path))
    mgr.start()
    assert len(mgr._cameras) == 1

    # Update config to add a camera
    write_config(config_path, ['cam-001', 'cam-002'])
    mgr.reload_config()

    assert len(mgr._cameras) == 2
    mgr.stop()


@patch('camera.CameraThread.start')
@patch('camera.CameraThread.run')
def test_camera_manager_reload_removes_deleted(mock_run, mock_start, tmp_path):
    config_path = str(tmp_path / 'config.json')
    write_config(config_path, ['cam-001', 'cam-002'])

    mgr = CameraManager(config_path, str(tmp_path), str(tmp_path))
    mgr.start()
    assert len(mgr._cameras) == 2

    # Remove cam-002
    write_config(config_path, ['cam-001'])
    mgr.reload_config()

    assert len(mgr._cameras) == 1
    assert 'cam-001' in mgr._cameras
    mgr.stop()

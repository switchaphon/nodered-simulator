"""Tests for ftp_uploader.py — FTP upload with retry."""

import ftplib
from unittest.mock import MagicMock, mock_open, patch, call

import pytest

from config import FtpTarget
from ftp_uploader import FtpUploadError, upload_to_ftp, _ensure_remote_dir


@pytest.fixture
def target():
    return FtpTarget(
        host='ftp.example.com',
        port=21,
        username='user',
        password='pass',
        remote_path='/cctv/test/',
        passive_mode=True,
    )


@pytest.fixture
def mock_ftp():
    with patch('ftp_uploader.ftplib.FTP') as MockFTP:
        ftp_instance = MagicMock()
        MockFTP.return_value = ftp_instance
        # Default: cwd succeeds (directory exists)
        ftp_instance.cwd.return_value = None
        yield ftp_instance


def test_upload_success(mock_ftp, target, tmp_path):
    test_file = tmp_path / "test.jpg"
    test_file.write_bytes(b'\xff\xd8fake')

    result = upload_to_ftp(str(test_file), 'test.jpg', target, retries=3)

    assert result is True
    mock_ftp.connect.assert_called_once_with('ftp.example.com', 21, timeout=30)
    mock_ftp.login.assert_called_once_with('user', 'pass')
    mock_ftp.storbinary.assert_called_once()
    mock_ftp.quit.assert_called_once()


def test_upload_retry_on_failure(mock_ftp, target, tmp_path):
    test_file = tmp_path / "test.jpg"
    test_file.write_bytes(b'\xff\xd8fake')

    # First 2 connects fail, 3rd succeeds
    mock_ftp.connect.side_effect = [
        ftplib.error_temp("Connection refused"),
        ftplib.error_temp("Connection refused"),
        None,
    ]

    with patch('ftp_uploader.time.sleep'):  # Don't actually sleep
        result = upload_to_ftp(str(test_file), 'test.jpg', target, retries=3)

    assert result is True
    assert mock_ftp.connect.call_count == 3


def test_upload_max_retries_exceeded(mock_ftp, target, tmp_path):
    test_file = tmp_path / "test.jpg"
    test_file.write_bytes(b'\xff\xd8fake')

    mock_ftp.connect.side_effect = ftplib.error_temp("Connection refused")

    with patch('ftp_uploader.time.sleep'):
        with pytest.raises(FtpUploadError, match="Failed to upload"):
            upload_to_ftp(str(test_file), 'test.jpg', target, retries=3)

    assert mock_ftp.connect.call_count == 3


def test_upload_passive_mode(mock_ftp, target, tmp_path):
    test_file = tmp_path / "test.jpg"
    test_file.write_bytes(b'\xff\xd8fake')

    upload_to_ftp(str(test_file), 'test.jpg', target, retries=1)
    mock_ftp.set_pasv.assert_called_once_with(True)


def test_ensure_remote_dir(mock_ftp):
    # First dir exists, second needs creation
    mock_ftp.cwd.side_effect = [None, ftplib.error_perm("No such dir"), None]
    mock_ftp.mkd.return_value = None

    _ensure_remote_dir(mock_ftp, '/cctv/test/')

    assert mock_ftp.mkd.call_count == 1
    mock_ftp.mkd.assert_called_with('test')


def test_upload_connection_timeout(mock_ftp, target, tmp_path):
    test_file = tmp_path / "test.jpg"
    test_file.write_bytes(b'\xff\xd8fake')

    mock_ftp.connect.side_effect = TimeoutError("Connection timed out")

    with patch('ftp_uploader.time.sleep'):
        with pytest.raises(FtpUploadError):
            upload_to_ftp(str(test_file), 'test.jpg', target, retries=2)

    assert mock_ftp.connect.call_count == 2

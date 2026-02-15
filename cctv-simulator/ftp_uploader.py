"""FTP upload with retry using Python stdlib ftplib."""

import ftplib
import logging
import os
import time

from config import FtpTarget

logger = logging.getLogger(__name__)


class FtpUploadError(Exception):
    """Raised when FTP upload fails after all retries."""


def _ensure_remote_dir(ftp: ftplib.FTP, path: str) -> None:
    """Navigate/create remote directory path recursively."""
    if not path or path == '/':
        return
    dirs = path.strip('/').split('/')
    for d in dirs:
        try:
            ftp.cwd(d)
        except ftplib.error_perm:
            ftp.mkd(d)
            ftp.cwd(d)


def upload_to_ftp(local_path: str, remote_filename: str, target: FtpTarget, retries: int = 3) -> bool:
    """Upload file to FTP target with retry. Returns True on success."""
    last_error = None

    for attempt in range(1, retries + 1):
        try:
            ftp = ftplib.FTP()
            ftp.connect(target.host, target.port, timeout=30)
            ftp.login(target.username, target.password)
            ftp.set_pasv(target.passive_mode)

            _ensure_remote_dir(ftp, target.remote_path)

            with open(local_path, 'rb') as f:
                ftp.storbinary(f'STOR {remote_filename}', f)

            ftp.quit()
            logger.info("Uploaded %s to %s@%s:%s%s", remote_filename, target.username, target.host, target.port, target.remote_path)
            return True

        except ftplib.all_errors as e:
            last_error = e
            logger.warning("FTP upload attempt %d/%d failed for %s@%s: %s", attempt, retries, target.username, target.host, e)
            if attempt < retries:
                time.sleep(5)

    raise FtpUploadError(f"Failed to upload to {target.username}@{target.host} after {retries} attempts: {last_error}")

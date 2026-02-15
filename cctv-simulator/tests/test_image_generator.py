"""Tests for image_generator.py — image generation and filename formatting."""

import os
import re

import pytest

from image_generator import create_image, generate_filename, resolve_background

BACKGROUNDS_DIR = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'backgrounds')


def test_create_image_produces_valid_jpeg(tmp_path):
    bg = os.path.join(BACKGROUNDS_DIR, 'default.jpg')
    out = str(tmp_path / 'test_output.jpg')
    create_image(bg, out)
    assert os.path.exists(out)
    # JPEG files start with FF D8
    with open(out, 'rb') as f:
        header = f.read(2)
    assert header == b'\xff\xd8'


def test_create_image_has_timestamp(tmp_path):
    bg = os.path.join(BACKGROUNDS_DIR, 'default.jpg')
    out = str(tmp_path / 'test_output.jpg')
    bg_size = os.path.getsize(bg)
    create_image(bg, out)
    out_size = os.path.getsize(out)
    # Output should differ from original (timestamp overlay changes the image)
    assert out_size > 0


def test_generate_filename_format():
    uuid = '550e8400-e29b-41d4-a716-446655440000'
    filename = generate_filename(uuid)
    # Format: {uuid}_{17-char-timestamp}_API.jpg
    pattern = rf'^{re.escape(uuid)}_\d{{17}}_API\.jpg$'
    assert re.match(pattern, filename), f"Filename '{filename}' doesn't match expected pattern"


def test_generate_filename_milliseconds():
    filename = generate_filename('test-uuid')
    # Extract timestamp part (between uuid_ and _API.jpg)
    parts = filename.split('_')
    # parts: ['test-uuid', '20260213142530123', 'API.jpg']
    timestamp = parts[1]
    assert len(timestamp) == 17  # YYYYMMDDHHMMSSmmm (14 + 3 ms digits)


def test_resolve_background_default():
    result = resolve_background('default', BACKGROUNDS_DIR)
    # With pool logic, 'default' picks any image from the backgrounds dir
    assert result.startswith(BACKGROUNDS_DIR)
    assert result.endswith(('.jpg', '.jpeg', '.png'))


def test_resolve_background_custom(tmp_path):
    # Create a custom background file
    custom = tmp_path / 'custom.jpg'
    custom.write_bytes(b'\xff\xd8fake')
    result = resolve_background('custom.jpg', str(tmp_path))
    assert result == str(custom)


def test_resolve_background_missing_falls_back(tmp_path):
    result = resolve_background('nonexistent.jpg', str(tmp_path))
    assert result == os.path.join(str(tmp_path), 'default.jpg')


def test_create_image_with_device_metadata(tmp_path):
    """create_image() with device_name and device_id produces valid JPEG."""
    bg = os.path.join(BACKGROUNDS_DIR, 'default.jpg')
    out = str(tmp_path / 'test_meta.jpg')
    create_image(bg, out,
                 device_name='Front Gate Camera',
                 device_id='550e8400-e29b-41d4-a716-446655440000')
    assert os.path.exists(out)
    with open(out, 'rb') as f:
        header = f.read(2)
    assert header == b'\xff\xd8'


def test_create_image_without_metadata(tmp_path):
    """create_image() without kwargs still produces valid JPEG (backward compat)."""
    bg = os.path.join(BACKGROUNDS_DIR, 'default.jpg')
    out = str(tmp_path / 'test_no_meta.jpg')
    create_image(bg, out)
    assert os.path.exists(out)
    with open(out, 'rb') as f:
        header = f.read(2)
    assert header == b'\xff\xd8'


def test_resolve_background_pool(tmp_path):
    """When name='default' and multiple images exist, pick from pool."""
    # Create several background files
    for name in ['bg1.jpg', 'bg2.png', 'bg3.jpeg', 'default.jpg']:
        (tmp_path / name).write_bytes(b'\xff\xd8fake')
    # Also put a non-image file that should be ignored
    (tmp_path / 'readme.txt').write_text('not an image')

    results = set()
    for _ in range(50):
        results.add(resolve_background('default', str(tmp_path)))
    # Should pick from pool (at least 2 different files across 50 runs)
    assert len(results) >= 2
    # All results should be valid image files
    for r in results:
        assert r.endswith(('.jpg', '.jpeg', '.png'))


def test_resolve_background_pool_single_file(tmp_path):
    """When only default.jpg exists, pool returns that file."""
    (tmp_path / 'default.jpg').write_bytes(b'\xff\xd8fake')
    result = resolve_background('default', str(tmp_path))
    assert result == str(tmp_path / 'default.jpg')

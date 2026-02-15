"""Image generation — background + timestamp overlay."""

import datetime
import logging
import os
import random

from PIL import Image, ImageDraw, ImageFont

logger = logging.getLogger(__name__)

_IMAGE_EXTENSIONS = ('.jpg', '.jpeg', '.png')


def get_font(font_size: int = 40, bold: bool = False):
    """Try DejaVuSans TrueType paths, fall back to default."""
    filename = 'DejaVuSans-Bold.ttf' if bold else 'DejaVuSans.ttf'
    font_paths = [
        f'/usr/share/fonts/truetype/dejavu/{filename}',   # Debian
        f'/usr/share/fonts/dejavu/{filename}',            # Alpine
        f'/usr/share/fonts/TTF/{filename}',               # Arch/generic
    ]
    for path in font_paths:
        try:
            return ImageFont.truetype(path, font_size)
        except (IOError, OSError):
            continue
    return ImageFont.load_default()


def create_image(background_path: str, output_path: str, *,
                 device_name: str = '', device_id: str = '') -> None:
    """Open background, overlay CCTV-style black bar at top, save as JPEG."""
    img = Image.open(background_path).convert('RGB')
    width, height = img.size

    # Proportional font sizing based on image width
    font_size = max(12, width // 40)
    font_small = get_font(font_size)
    font_bold = get_font(font_size, bold=True)

    now = datetime.datetime.now()
    datetime_str = now.strftime('%Y-%m-%d  %H:%M:%S')

    # Line 1: device_name (left) + date/time (right)
    line1_left = device_name or ''
    line1_right = datetime_str
    # Line 2: device_id (UUID)
    line2 = device_id or ''

    # Measure text for bar sizing
    dummy = ImageDraw.Draw(img)
    padding_x = font_size
    padding_y = font_size // 3

    line1_left_bbox = dummy.textbbox((0, 0), line1_left, font=font_bold) if line1_left else (0, 0, 0, 0)
    line1_right_bbox = dummy.textbbox((0, 0), line1_right, font=font_bold)
    line2_bbox = dummy.textbbox((0, 0), line2, font=font_small) if line2 else (0, 0, 0, 0)

    line1_h = max(line1_left_bbox[3] - line1_left_bbox[1] if line1_left else 0,
                  line1_right_bbox[3] - line1_right_bbox[1])
    line2_h = line2_bbox[3] - line2_bbox[1] if line2 else 0
    line_gap = padding_y if line2 else 0

    bar_height = padding_y + line1_h + line_gap + line2_h + padding_y

    # Position bar at 6% from top (sits on background's black stripe)
    bar_y = int(height * 0.06)

    # Create RGBA overlay for the black bar
    overlay = Image.new('RGBA', (width, height), (0, 0, 0, 0))
    overlay_draw = ImageDraw.Draw(overlay)
    overlay_draw.rectangle([0, bar_y, width, bar_y + bar_height], fill=(0, 0, 0, 160))

    # Line 1: device name left, date/time right
    text_y = bar_y + padding_y
    if line1_left:
        overlay_draw.text((padding_x, text_y), line1_left, fill='white', font=font_bold)
    right_w = line1_right_bbox[2] - line1_right_bbox[0]
    overlay_draw.text((width - padding_x - right_w, text_y), line1_right, fill='white', font=font_bold)

    # Line 2: device_id
    if line2:
        text_y += line1_h + line_gap
        overlay_draw.text((padding_x, text_y), line2, fill='white', font=font_small)

    # Composite overlay onto image
    img_rgba = img.convert('RGBA')
    composited = Image.alpha_composite(img_rgba, overlay)
    composited.convert('RGB').save(output_path, 'JPEG')


def generate_filename(device_id: str) -> str:
    """Return {uuid}_{YYYYMMDDHHMMSSmmm}_API.jpg."""
    now = datetime.datetime.now()
    ms = now.strftime("%f")[:3]
    timestamp = now.strftime("%Y%m%d%H%M%S") + ms
    return f"{device_id}_{timestamp}_API.jpg"


def resolve_background(name: str, backgrounds_dir: str) -> str:
    """Map 'default' to a random image from pool. Fall back to default if custom not found."""
    if name == 'default':
        pool = [
            os.path.join(backgrounds_dir, f)
            for f in os.listdir(backgrounds_dir)
            if f.lower().endswith(_IMAGE_EXTENSIONS)
        ]
        if pool:
            return random.choice(pool)
        return os.path.join(backgrounds_dir, 'default.jpg')
    custom_path = os.path.join(backgrounds_dir, name)
    if os.path.exists(custom_path):
        return custom_path
    logger.warning("Custom background '%s' not found, using default", name)
    return os.path.join(backgrounds_dir, 'default.jpg')

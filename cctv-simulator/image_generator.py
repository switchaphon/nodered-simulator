"""Image generation — background + timestamp overlay."""

import datetime
import logging
import os

from PIL import Image, ImageDraw, ImageFont

logger = logging.getLogger(__name__)


def get_font(font_size: int = 40):
    """Try DejaVuSans TrueType paths, fall back to default."""
    font_paths = [
        '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        '/usr/share/fonts/TTF/DejaVuSans.ttf',
    ]
    for path in font_paths:
        try:
            return ImageFont.truetype(path, font_size)
        except (IOError, OSError):
            continue
    return ImageFont.load_default()


def create_image(background_path: str, output_path: str) -> None:
    """Open background, overlay timestamp, save as JPEG."""
    img = Image.open(background_path)
    draw = ImageDraw.Draw(img)

    text = datetime.datetime.now().strftime('%Y-%m-%d %H:%M:%S')
    font_size = 40
    font = get_font(font_size)

    bbox = draw.textbbox((0, 0), text, font=font)
    text_width = bbox[2] - bbox[0]
    text_height = bbox[3] - bbox[1]

    padding = 10
    box_x1, box_y1 = padding, padding
    box_x2 = box_x1 + text_width + (padding * 2)
    box_y2 = box_y1 + text_height + (padding * 2)

    draw.rectangle([box_x1, box_y1, box_x2, box_y2], fill='white', outline='red')
    draw.text((box_x1 + padding, box_y1 + padding), text, fill='red', font=font)

    img.save(output_path, 'JPEG')


def generate_filename(device_id: str) -> str:
    """Return {uuid}_{YYYYMMDDHHMMSSmmm}_API.jpg."""
    now = datetime.datetime.now()
    ms = now.strftime("%f")[:3]
    timestamp = now.strftime("%Y%m%d%H%M%S") + ms
    return f"{device_id}_{timestamp}_API.jpg"


def resolve_background(name: str, backgrounds_dir: str) -> str:
    """Map 'default' to default.jpg. Fall back to default if custom not found."""
    if name == 'default':
        return os.path.join(backgrounds_dir, 'default.jpg')
    custom_path = os.path.join(backgrounds_dir, name)
    if os.path.exists(custom_path):
        return custom_path
    logger.warning("Custom background '%s' not found, using default", name)
    return os.path.join(backgrounds_dir, 'default.jpg')

"""Shared fixtures for CCTV simulator tests."""

import os
import sys

# Add parent directory to path so tests can import modules
sys.path.insert(0, os.path.dirname(os.path.dirname(os.path.abspath(__file__))))

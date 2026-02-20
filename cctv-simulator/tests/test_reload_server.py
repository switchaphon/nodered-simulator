"""Tests for reload_server.py — HTTP reload endpoint."""

import json
import threading
import time
from http.client import HTTPConnection
from unittest.mock import MagicMock

import pytest

from reload_server import ReloadServer


@pytest.fixture
def mock_manager():
    mgr = MagicMock()
    mgr.force_reload.return_value = None
    return mgr


@pytest.fixture
def server(mock_manager):
    srv = ReloadServer(mock_manager, port=0)  # port=0 = OS picks free port
    srv.start()
    time.sleep(0.1)  # Let server bind
    yield srv
    srv.stop()


def _request(server, method, path):
    """Helper to make HTTP request to the test server."""
    port = server.port
    conn = HTTPConnection("127.0.0.1", port, timeout=5)
    conn.request(method, path)
    resp = conn.getresponse()
    body = resp.read().decode()
    conn.close()
    return resp.status, json.loads(body) if body else {}


def test_post_reload_calls_force_reload(server, mock_manager):
    status, body = _request(server, "POST", "/reload")

    assert status == 200
    assert body["success"] is True
    mock_manager.force_reload.assert_called_once()


def test_post_reload_returns_error_on_exception(server, mock_manager):
    mock_manager.force_reload.side_effect = RuntimeError("config broken")

    status, body = _request(server, "POST", "/reload")

    assert status == 500
    assert body["success"] is False
    assert "config broken" in body["error"]


def test_get_health_returns_ok(server):
    status, body = _request(server, "GET", "/health")

    assert status == 200
    assert body["status"] == "ok"


def test_unknown_path_returns_404(server):
    status, body = _request(server, "GET", "/unknown")

    assert status == 404


def test_server_starts_and_stops(mock_manager):
    srv = ReloadServer(mock_manager, port=0)
    srv.start()
    time.sleep(0.1)
    assert srv.is_alive()

    srv.stop()
    time.sleep(0.2)
    assert not srv.is_alive()

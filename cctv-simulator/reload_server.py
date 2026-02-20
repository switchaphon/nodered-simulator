"""HTTP reload server — exposes POST /reload for immediate config reload."""

import json
import logging
import threading
from http.server import HTTPServer, BaseHTTPRequestHandler

logger = logging.getLogger(__name__)


class _ReloadHandler(BaseHTTPRequestHandler):
    """Handles POST /reload and GET /health."""

    def do_POST(self):
        if self.path == "/reload":
            try:
                self.server.manager.force_reload()
                self._json_response(200, {"success": True, "message": "Config reloaded"})
            except Exception as e:
                logger.error("Reload via HTTP failed: %s", e)
                self._json_response(500, {"success": False, "error": str(e)})
        else:
            self._json_response(404, {"error": "Not found"})

    def do_GET(self):
        if self.path == "/health":
            self._json_response(200, {"status": "ok"})
        else:
            self._json_response(404, {"error": "Not found"})

    def _json_response(self, status, body):
        self.send_response(status)
        self.send_header("Content-Type", "application/json")
        self.end_headers()
        self.wfile.write(json.dumps(body).encode())

    def log_message(self, format, *args):
        # Route HTTP access logs through our logger instead of stderr
        logger.debug("HTTP %s", format % args)


class ReloadServer(threading.Thread):
    """Daemon thread running a tiny HTTP server for config reload."""

    def __init__(self, manager, port=8080):
        super().__init__(daemon=True)
        self._server = HTTPServer(("0.0.0.0", port), _ReloadHandler)
        self._server.manager = manager
        self.name = "ReloadServer"

    @property
    def port(self):
        return self._server.server_address[1]

    def run(self):
        logger.info("Reload server listening on port %d", self.port)
        self._server.serve_forever()

    def stop(self):
        self._server.shutdown()
        self.join(timeout=5)

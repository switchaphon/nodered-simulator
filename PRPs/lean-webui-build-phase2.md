# PRP: Lean Web-UI Docker Image — Phase 2

## Overview

Phase 1 reduced the web-ui Docker image from 431MB to 201MB by removing dead npm dependencies and excluding node_modules/nodejs/npm from production. This Phase 2 targets the remaining bloat:

1. **Replace `supervisor` with a shell-based process manager** — eliminates Python 3.12 (~49MB) pulled in solely as a supervisor dependency
2. **Exclude `tests/` directory from production image** — test files don't belong in production
3. **Consolidate the `chown -R` layer** — Docker stores file metadata changes as full file copies, creating a duplicate ~25MB layer

**Target: 201MB → ~150MB** (additional ~50MB savings)

## Tech Context

- **Affected layers:** Docker image only (no application code changes)
- **Stack:** php:8.2-fpm-alpine, nginx, supervisor (to be removed)
- **Deployment:** Kubernetes single-pod (php-fpm + nginx coexist in one container)
- **Health checks:** K8s liveness/readiness probes hit `GET /health` on port 443 (HTTPS)
- **Process model:** Two long-running processes — `php-fpm -F` and `nginx -g 'daemon off;'`
- **Signal handling:** PHP-FPM uses SIGQUIT for graceful shutdown (default in official image), nginx also prefers SIGQUIT

## Requirements

### Functional Requirements

- [ ] FR-1: Replace `supervisor` package with a shell-based process manager script that starts php-fpm and nginx
- [ ] FR-2: Shell process manager must handle SIGTERM/SIGINT gracefully — forward signals to both child processes and wait for clean exit
- [ ] FR-3: Both php-fpm and nginx logs must continue writing to stdout/stderr (required for `kubectl logs`)
- [ ] FR-4: If either process dies, the container must exit (so K8s restarts it)
- [ ] FR-5: Exclude `tests/` directory from the production image
- [ ] FR-6: Eliminate the duplicate `chown -R` layer by consolidating COPY and permission operations
- [ ] FR-7: Remove `supervisord.conf` from Dockerfile COPY steps (no longer needed)

### Non-Functional Requirements

- [ ] NFR-1: Docker image size reduced from 201MB to ~150MB
- [ ] NFR-2: Container starts and responds to `/health` within the K8s readiness probe window (15s initialDelay + 5 retries)
- [ ] NFR-3: Container stops cleanly within Docker's 10-second SIGTERM grace period
- [ ] NFR-4: All 166 PHPUnit tests still pass (unchanged — no app code modified)
- [ ] NFR-5: All 12 Playwright browser tests still pass (unchanged — no app code modified)

## Research Findings

### Why Supervisor Costs 49MB

`supervisor` is a Python application. On Alpine, it pulls in:
- `python3` (~49MB) — the Python 3.12 interpreter
- `py3-setuptools`, `py3-parsing` — Python dependencies

All of this exists solely to run two commands: `php-fpm -F` and `nginx -g 'daemon off;'`. A shell script does the same job at zero additional cost.

### Current Supervisor Configuration

File: `docker/web-ui/supervisord.conf`

```ini
[supervisord]
nodaemon=true
logfile=/dev/null
pidfile=/run/supervisord.pid

[program:php-fpm]
command=php-fpm -F
stdout_logfile=/dev/stdout
stdout_logfile_maxbytes=0
stderr_logfile=/dev/stderr
stderr_logfile_maxbytes=0
autorestart=true
startretries=3

[program:nginx]
command=nginx -g 'daemon off;'
stdout_logfile=/dev/stdout
stdout_logfile_maxbytes=0
stderr_logfile=/dev/stderr
stderr_logfile_maxbytes=0
autorestart=true
startretries=3
```

Key behaviors to replicate:
- Both processes run in foreground
- Logs go to stdout/stderr
- `autorestart=true` → if a process dies, restart it (but in K8s, it's better to exit and let K8s restart the pod)
- `startretries=3` → retry on initial failure

### Signal Handling Research

**Critical: SIGQUIT vs SIGTERM**
- `php-fpm`: The official PHP Docker image sets `STOPSIGNAL SIGQUIT`. SIGQUIT = graceful shutdown (finish current requests). SIGTERM = immediate termination.
- `nginx`: SIGQUIT = graceful shutdown (finish current connections). SIGTERM = fast shutdown (drops connections, causes 502s).
- **Decision:** Forward SIGQUIT to both processes for graceful shutdown.

**Docker stop behavior:**
1. Docker sends SIGTERM to PID 1
2. PID 1 (our shell script) traps SIGTERM
3. Shell script forwards SIGQUIT to php-fpm and nginx
4. Waits for both to exit
5. If not exited in 10 seconds, Docker sends SIGKILL

**Shell trap gotcha:** `trap` + `wait` is the correct pattern. Using `sleep infinity` blocks signal handling. The script must `wait` on background PIDs for trap to fire.

References:
- [Docker graceful shutdown signals](https://oneuptime.com/blog/post/2026-01-16-docker-graceful-shutdown-signals/view)
- [NGINX/PHP-FPM graceful shutdown in K8s](https://rtfm.co.ua/en/kubernetes-nginx-php-fpm-graceful-shutdown-and-502-errors/)
- [PID 1 signal handling in Docker](https://petermalmgren.com/signal-handling-docker/)

### The chown Layer Duplication Problem

Current Dockerfile (lines 98-127):
```dockerfile
# Copy application from build stage (node_modules already removed)
COPY --from=build /var/www/html /var/www/html   # ← 25MB layer (app files)

# ... other COPY steps ...

RUN mkdir -p ... \
    && chown -R www-data:www-data /var/www/html \  # ← 25MB DUPLICATE layer
    && chmod -R 775 ...
```

Docker layers are copy-on-write. `chown -R` changes metadata on every file, creating a NEW layer that stores every file again. Fix: use `COPY --chown=www-data:www-data` to set ownership at copy time (zero extra layer).

### Codebase Patterns to Follow

- `docker/web-ui/Dockerfile` — current multi-stage build (to be modified)
- `docker/web-ui/entrypoint.sh` — current entrypoint (the `exec "$@"` at the end launches whatever CMD is)
- `docker/web-ui/supervisord.conf` — current process config (to be deleted after replacement)
- `docker/web-ui/nginx.conf` — nginx config (unchanged)
- `web-ui/web-ui-0-app.yml` — K8s manifest (confirms liveness/readiness probes, single container)

### Gotchas & Known Issues

- **`exec "$@"` in entrypoint.sh:** The current entrypoint ends with `exec "$@"` which replaces the shell with whatever CMD provides. Currently CMD is `supervisord ...`. After this change, CMD will be the new process manager script. The `exec` ensures PID 1 is the process manager, not the shell.
- **`wait` and multiple PIDs:** In shell, `wait` with no arguments waits for ALL background children. `wait -n` (bash) waits for the NEXT child to exit — but Alpine uses `ash`/`busybox sh`, which does NOT support `wait -n`. Use a loop with `kill -0` checks instead.
- **Alpine shell is `ash` not `bash`:** The script MUST use `#!/bin/sh` (POSIX-compatible). No bashisms (no `wait -n`, no arrays, no `[[ ]]`).
- **PHP-FPM already logs to stderr by default** when run in foreground (`-F`). No extra config needed.
- **nginx logs:** `nginx -g 'daemon off;'` with the current `nginx.conf` already sends access/error logs to stdout/stderr via default Alpine nginx config.
- **Tests/ in Docker context:** The `.dockerignore` has `*.test.js` but NOT `web-ui/tests/`. The `COPY web-ui/ .` step copies everything including `tests/`. Fix: add `rm -rf tests/` after the app COPY in the build stage (simpler than modifying .dockerignore which would affect other Docker builds).

## Implementation Blueprint

### Phase 1: Create the Process Manager Script

**New file:** `docker/web-ui/start-services.sh`

```sh
#!/bin/sh
# Process manager: starts php-fpm and nginx, handles signals
# Replaces supervisord to eliminate Python 3.12 (~49MB) dependency

set -e

# Start php-fpm in background
php-fpm -F &
PHP_FPM_PID=$!

# Start nginx in background (foreground mode, but backgrounded for signal handling)
nginx -g 'daemon off;' &
NGINX_PID=$!

echo "[process-manager] Started php-fpm (PID $PHP_FPM_PID) and nginx (PID $NGINX_PID)"

# Graceful shutdown handler
shutdown() {
    echo "[process-manager] Received shutdown signal, stopping services..."
    # SIGQUIT = graceful shutdown for both php-fpm and nginx
    kill -QUIT "$NGINX_PID" 2>/dev/null
    kill -QUIT "$PHP_FPM_PID" 2>/dev/null
    # Wait for both to exit
    wait "$NGINX_PID" 2>/dev/null
    wait "$PHP_FPM_PID" 2>/dev/null
    echo "[process-manager] All services stopped"
    exit 0
}

# Trap SIGTERM (from Docker stop / K8s pod termination) and SIGINT (Ctrl+C)
trap shutdown TERM INT

# Monitor child processes — exit if either dies
# (K8s will restart the pod via livenessProbe failure or container exit)
while true; do
    # Check if php-fpm is still running
    if ! kill -0 "$PHP_FPM_PID" 2>/dev/null; then
        echo "[process-manager] php-fpm (PID $PHP_FPM_PID) exited unexpectedly"
        kill -QUIT "$NGINX_PID" 2>/dev/null
        exit 1
    fi
    # Check if nginx is still running
    if ! kill -0 "$NGINX_PID" 2>/dev/null; then
        echo "[process-manager] nginx (PID $NGINX_PID) exited unexpectedly"
        kill -QUIT "$PHP_FPM_PID" 2>/dev/null
        exit 1
    fi
    # Sleep briefly, then re-check
    # Using 'wait -n' would be ideal but busybox ash doesn't support it
    sleep 2 &
    wait $!
done
```

**Why `sleep 2 & wait $!` instead of just `sleep 2`:**
A plain `sleep 2` blocks the shell and prevents `trap` from firing until the sleep completes. By backgrounding the sleep and `wait`-ing on it, the trap fires immediately when a signal arrives.

### Phase 2: Modify the Dockerfile

**File:** `docker/web-ui/Dockerfile`

Changes to the production stage:

1. **Remove `supervisor` from `apk add`** — saves ~49MB (Python 3.12 + deps)
2. **Use `COPY --chown=www-data:www-data`** for the app code — eliminates the duplicate chown layer
3. **Remove `tests/` after COPY** — strip test files from production
4. **COPY the new `start-services.sh`** instead of `supervisord.conf`
5. **Update CMD** to use the new process manager

**New production stage:**

```dockerfile
# =============================================
# Production stage: Minimal runtime image
# =============================================
FROM php:8.2-fpm-alpine AS production

# Install ONLY runtime dependencies (no supervisor = no Python!)
RUN apk add --no-cache \
    curl \
    libpng \
    libzip \
    zip \
    unzip \
    sqlite-libs \
    nginx \
    icu-libs \
    openssl

# Copy pre-compiled PHP extensions from build stage (same base image)
COPY --from=build /usr/local/lib/php/extensions/ /usr/local/lib/php/extensions/
COPY --from=build /usr/local/etc/php/conf.d/ /usr/local/etc/php/conf.d/

# Install Composer (kept for potential future entrypoint needs)
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Copy application from build stage with correct ownership (eliminates chown layer)
COPY --from=build --chown=www-data:www-data /var/www/html /var/www/html

# Copy default configuration from source
WORKDIR /tmp/nodered
COPY config/managed_config.default.json ./config/managed_config.json
RUN cp config/managed_config.json /var/www/managed_config.json

# Return to application directory
WORKDIR /var/www/html

# Remove test files from production image
RUN rm -rf tests/

# Copy nginx configuration
COPY docker/web-ui/nginx.conf /etc/nginx/http.d/default.conf

# Copy process manager script (replaces supervisord)
COPY docker/web-ui/start-services.sh /start-services.sh
RUN chmod +x /start-services.sh

# Copy entrypoint script
COPY docker/web-ui/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh

# Create necessary directories and set permissions
# Note: app files already owned by www-data via COPY --chown above
RUN mkdir -p /var/www/html/storage/logs \
    && mkdir -p /var/www/html/storage/framework/cache \
    && mkdir -p /var/www/html/storage/framework/sessions \
    && mkdir -p /var/www/html/storage/framework/views \
    && mkdir -p /var/www/html/bootstrap/cache \
    && mkdir -p /etc/nginx/ssl \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

# Expose HTTPS port
EXPOSE 443

# Start with entrypoint (runs migrations, seeding) then process manager
ENTRYPOINT ["/entrypoint.sh"]
CMD ["/start-services.sh"]
```

**Key differences from current Dockerfile:**
- Line 84: `supervisor` removed from `apk add` list
- Line 98: `COPY --chown=www-data:www-data` replaces plain COPY + separate `chown -R`
- New: `RUN rm -rf tests/` strips test files
- Line 112: `start-services.sh` copied instead of `supervisord.conf`
- Line 134: CMD uses `/start-services.sh` instead of `supervisord -c ...`
- Line 125: `chown -R www-data:www-data /var/www/html` REMOVED from the mkdir/chmod RUN step (already handled by `COPY --chown`)

### Phase 3: Clean Up Obsolete File

**Delete:** `docker/web-ui/supervisord.conf` — no longer referenced by Dockerfile or entrypoint.

**Note:** Do NOT delete it from git history — just remove the file. The Dockerfile no longer COPYs it.

## Error Handling Strategy

- **php-fpm fails to start:** The process manager detects `kill -0` failure on the PID within 2 seconds, logs the error, and exits with code 1. K8s restarts the pod.
- **nginx fails to start:** Same detection and exit behavior.
- **One process crashes during runtime:** Same — the monitoring loop detects it, kills the other process gracefully (SIGQUIT), and exits.
- **SIGTERM during request processing:** The trap sends SIGQUIT (not SIGTERM) to both processes. php-fpm finishes in-flight requests before exiting. nginx completes in-flight connections.
- **Docker's 10-second kill timeout:** Both php-fpm and nginx handle SIGQUIT quickly (sub-second for typical workloads). The 10-second timeout is more than sufficient.
- **`exec "$@"` in entrypoint.sh:** The `exec` replaces the entrypoint shell with the CMD process. This means PID 1 becomes `/start-services.sh`, which correctly receives Docker's SIGTERM.

## Validation Gates

### Gate 1: PHPUnit Tests (no app changes, should still pass)

```bash
cd web-ui && php artisan test
```

Expected: 166 tests, 433 assertions — all GREEN.

### Gate 2: Playwright Browser Tests

```bash
cd web-ui && npx playwright test
```

Expected: 12 tests — all pass.

### Gate 3: Docker Build

```bash
# From project root
docker build --build-arg APP_VERSION=test -t webui-lean-phase2 -f docker/web-ui/Dockerfile .
```

Expected: Build succeeds. No errors about missing supervisor.

### Gate 4: Image Size Comparison

```bash
docker images --format "table {{.Repository}}\t{{.Tag}}\t{{.Size}}" | grep webui
```

Expected: `webui-lean-phase2` is ~150MB (down from 201MB).

### Gate 5: Health Check

```bash
docker run --rm -d -p 8443:443 --name webui-phase2-test webui-lean-phase2
sleep 10
curl -k https://localhost:8443/health
```

Expected: Returns `healthy`.

### Gate 6: No Python/Supervisor in Production

```bash
docker run --rm --entrypoint sh webui-lean-phase2 -c "which python3 || echo 'no python'"
docker run --rm --entrypoint sh webui-lean-phase2 -c "which supervisord || echo 'no supervisord'"
docker run --rm --entrypoint sh webui-lean-phase2 -c "ls /var/www/html/tests/ 2>/dev/null || echo 'no tests dir'"
```

Expected: All three return "no python", "no supervisord", "no tests dir".

### Gate 7: Graceful Shutdown

```bash
# Start container
docker run --rm -d -p 8443:443 --name webui-phase2-test webui-lean-phase2
sleep 10

# Verify it's running
curl -k https://localhost:8443/health

# Send SIGTERM (simulates docker stop / K8s pod termination)
time docker stop webui-phase2-test
```

Expected: Container stops in < 5 seconds (not the 10-second timeout, which would indicate signals aren't being forwarded).

### Gate 8: Process Crash Recovery (Container Exit)

```bash
# Start container
docker run --rm -d -p 8443:443 --name webui-phase2-test webui-lean-phase2
sleep 10

# Kill nginx inside the container
docker exec webui-phase2-test sh -c "kill \$(cat /run/nginx.pid)"

# Wait a moment, then check if container exited
sleep 5
docker ps | grep webui-phase2-test || echo "Container exited as expected"
```

Expected: Container exits within a few seconds after nginx is killed. The process manager detects the death and exits.

## Task Breakdown

Ordered list of implementation tasks:

1. [ ] **Create `start-services.sh`** — Write the shell process manager script at `docker/web-ui/start-services.sh` with php-fpm, nginx startup, signal trapping (SIGQUIT), and process monitoring loop
2. [ ] **Modify Dockerfile production stage** — Remove `supervisor` from apk, use `COPY --chown`, add `rm -rf tests/`, replace supervisord.conf COPY with start-services.sh, update CMD
3. [ ] **Delete `supervisord.conf`** — Remove `docker/web-ui/supervisord.conf` (no longer needed)
4. [ ] **Run PHPUnit tests** — `cd web-ui && php artisan test` — 166 tests pass
5. [ ] **Run Playwright tests** — `cd web-ui && npx playwright test` — 12 tests pass
6. [ ] **Build Docker image** — Verify build succeeds, image is ~150MB
7. [ ] **Run health check** — Container starts, `/health` returns healthy
8. [ ] **Verify no Python/supervisor/tests** — Confirm all three are absent
9. [ ] **Test graceful shutdown** — `docker stop` completes in < 5 seconds
10. [ ] **Test process crash detection** — Kill nginx inside container, verify container exits

## Quality Checklist

- [x] All necessary context included for single-pass implementation
- [x] Validation gates are copy-paste executable
- [x] References existing codebase patterns with file paths
- [x] Clear implementation path with correct dependency order
- [x] Error handling documented (signal forwarding, process crash)
- [x] Shell script is POSIX-compatible (ash/busybox, no bashisms)
- [x] K8s deployment manifest unchanged (same ports, same probes)
- [x] Entrypoint.sh unchanged (still does migrations, seeding, then `exec "$@"`)
- [x] Backward compatible — same external behavior

## Confidence Score: 9/10

**High confidence because:**
- The shell process manager pattern is well-established for Docker multi-process containers
- Signal handling approach is verified against Docker and K8s documentation
- `COPY --chown` is a standard Docker feature
- No application code changes — purely Docker infrastructure
- All validation gates are automated

**What would raise it to 10/10:**
- Testing the `COPY --chown` with the build stage on the exact `php:8.2-fpm-alpine` image version (should work but untested in this specific combo)
- Verifying that `sleep 2 & wait $!` pattern works correctly on busybox `ash` (documented pattern but not tested on this Alpine version)

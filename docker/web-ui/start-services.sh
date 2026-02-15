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
    # Backgrounding sleep + wait allows trap to fire immediately on signal
    sleep 2 &
    wait $!
done

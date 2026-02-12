#!/bin/sh
set -e

echo "=== Web UI Entrypoint ==="
echo "Timestamp: $(date -Iseconds)"

SHARED_DATA="/shared-data"
DB_PATH="/var/www/html/database/database.sqlite"
SSL_DIR="/etc/nginx/ssl"
SSL_CERT="$SSL_DIR/server.crt"
SSL_KEY="$SSL_DIR/server.key"

# Generate self-signed SSL certificate if not exists
if [ ! -f "$SSL_CERT" ] || [ ! -f "$SSL_KEY" ]; then
    echo "[INFO] Generating self-signed SSL certificate..."
    mkdir -p "$SSL_DIR"
    openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
        -keyout "$SSL_KEY" \
        -out "$SSL_CERT" \
        -subj "/C=TH/ST=Bangkok/L=Bangkok/O=Simulator/OU=WebUI/CN=localhost"
    chmod 644 "$SSL_CERT"
    chmod 600 "$SSL_KEY"
    echo "[INFO] SSL certificate generated successfully"
else
    echo "[INFO] SSL certificate already exists"
fi

# Create shared data directory if needed and set permissions
mkdir -p "$SHARED_DATA"
# Make shared-data writable by all containers (www-data, node-red, etc.)
chmod 777 "$SHARED_DATA" 2>/dev/null || true
chown www-data:www-data "$SHARED_DATA" 2>/dev/null || true
# Also fix permissions on any existing files in shared-data
find "$SHARED_DATA" -type f -name '*.json' -exec chmod 666 {} \; 2>/dev/null || true

# Handle database location — persist on shared volume via symlink
DB_PERSISTENT="$SHARED_DATA/database.sqlite"

if [ -d "$SHARED_DATA" ]; then
    echo "[INFO] Shared data volume detected"

    # Create persistent database if it doesn't exist yet (first-run)
    if [ ! -f "$DB_PERSISTENT" ]; then
        echo "[INFO] First run — creating database on shared volume"
        touch "$DB_PERSISTENT"
    else
        echo "[INFO] Using existing database from shared volume"
    fi

    # Ensure shared DB is writable by www-data
    chmod 664 "$DB_PERSISTENT" 2>/dev/null || true
    chown www-data:www-data "$DB_PERSISTENT" 2>/dev/null || true

    # Remove any stale file/symlink at the app path, then symlink to shared volume
    rm -f "$DB_PATH" 2>/dev/null || true
    ln -sf "$DB_PERSISTENT" "$DB_PATH"
    echo "[INFO] Database symlinked: $DB_PATH -> $DB_PERSISTENT"

    # Create config directory in shared volume
    mkdir -p "$SHARED_DATA/config"
else
    echo "[INFO] No shared volume — using local ephemeral database"
    if [ ! -f "$DB_PATH" ]; then
        touch "$DB_PATH"
    fi
fi

# Ensure proper ownership of database directory
chown -R www-data:www-data /var/www/html/database
chmod 775 /var/www/html/database
export DB_CONNECTION="${DB_CONNECTION:-sqlite}"

# Check if APP_KEY exists in .env file, if not generate one
if ! grep -q "APP_KEY=base64:" /var/www/html/.env 2>/dev/null; then
    echo "[INFO] Generating application key..."
    php artisan key:generate --force
fi

# Run migrations
echo "[INFO] Running database migrations..."
php artisan migrate --force

# Auto-seed database if stations table is empty
# This imports configuration from managed_config.json on first run
# Priority: shared volume config (user data) > bundled default config
echo "[INFO] Checking if database needs seeding..."
STATION_COUNT=$(php artisan tinker --execute="echo App\Models\Station::count();" 2>/dev/null | tr -d '\n' || echo "0")
if [ "$STATION_COUNT" = "0" ] || [ -z "$STATION_COUNT" ]; then
    # Use shared volume config if available (preserves user-created stations across redeploys)
    SEED_CONFIG="/var/www/managed_config.json"
    if [ -f "$SHARED_DATA/managed_config.json" ]; then
        echo "[INFO] Found config in shared volume, using it for seeding..."
        cp "$SHARED_DATA/managed_config.json" "$SEED_CONFIG"
    else
        echo "[INFO] No shared volume config, using bundled default..."
    fi
    echo "[INFO] Database is empty, running initial seed from managed_config.json..."
    php artisan seed:from-files --no-extract --force
    echo "[INFO] Database seeding completed."
else
    echo "[INFO] Database already has $STATION_COUNT stations, skipping seed."
fi

# Cache configuration for production
if [ "$APP_ENV" = "production" ]; then
    echo "[INFO] Caching configuration for production..."
    php artisan config:cache
    php artisan route:cache
    php artisan view:cache
fi

# Fix permissions
chown -R www-data:www-data /var/www/html/storage
chown -R www-data:www-data /var/www/html/bootstrap/cache

echo "[INFO] Starting application..."
echo "======================================="

exec "$@"

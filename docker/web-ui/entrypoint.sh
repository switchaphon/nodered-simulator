#!/bin/sh
set -e

echo "=== Web UI Entrypoint ==="
echo "Timestamp: $(date -Iseconds)"

SHARED_DATA="/shared-data"
DB_PATH="/var/www/html/database/database.sqlite"

# Create shared data directory if needed and set permissions
mkdir -p "$SHARED_DATA"
# Make shared-data writable by all containers (www-data, node-red, etc.)
chmod 777 "$SHARED_DATA" 2>/dev/null || true

# Handle database location
if [ -d "$SHARED_DATA" ]; then
    echo "[INFO] Shared data volume detected"
    
    # Remove any existing symlinks
    rm -f "$DB_PATH" 2>/dev/null || true
    
    # Database persistence - copy from shared if exists, otherwise create new
    if [ -f "$SHARED_DATA/database.sqlite" ]; then
        echo "[INFO] Using existing database from shared volume"
        cp "$SHARED_DATA/database.sqlite" "$DB_PATH"
    else
        echo "[INFO] Creating new SQLite database"
        touch "$DB_PATH"
    fi
    
    # Create config directory in shared volume
    mkdir -p "$SHARED_DATA/config"
fi

# Ensure proper ownership of database directory and file
chown -R www-data:www-data /var/www/html/database
chmod 775 /var/www/html/database
chmod 664 "$DB_PATH" 2>/dev/null || true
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

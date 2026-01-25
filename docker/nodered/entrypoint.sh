#!/bin/sh
set -e

echo "=== Node-RED Simulator Entrypoint ==="
echo "Version: 2.0"
echo "Timestamp: $(date -Iseconds)"

# Define paths
FLOWS_BASE="/data/flows-base.json"
FLOWS_RUNTIME="/data/flows.json"
SHARED_DATA="/shared-data"
DEFAULT_CONFIG="/data/config/managed_config.default.json"
SHARED_CONFIG="$SHARED_DATA/managed_config.json"

# Check if we're using shared volume (in K8s/Docker Compose)
if [ -d "$SHARED_DATA" ]; then
    echo "[INFO] Shared data volume detected at $SHARED_DATA"
    
    # First-run config initialization
    if [ ! -f "$SHARED_CONFIG" ]; then
        echo "[INFO] First run detected. No managed_config.json found."
        if [ -f "$DEFAULT_CONFIG" ]; then
            echo "[INFO] Copying default config to shared volume..."
            # Try to copy, if permission denied, continue without it
            # (Web UI will create it when deploying)
            cp "$DEFAULT_CONFIG" "$SHARED_CONFIG" 2>/dev/null || {
                echo "[WARN] Could not copy to shared volume (permission denied). Config will be created on first deploy."
            }
            [ -f "$SHARED_CONFIG" ] && echo "[INFO] Default config copied successfully."
        else
            echo "[WARN] No default config found at $DEFAULT_CONFIG"
        fi
    else
        echo "[INFO] Using existing managed_config.json from shared volume"
    fi
    
    # Check for existing flows in shared volume
    if [ -f "$SHARED_DATA/flows.json" ]; then
        echo "[INFO] Using existing flows.json from shared volume"
        cp "$SHARED_DATA/flows.json" "$FLOWS_RUNTIME"
    else
        echo "[INFO] No existing flows found, using base flows"
        cp "$FLOWS_BASE" "$FLOWS_RUNTIME"
    fi
    
    # Symlink config for local access (so Node-RED can read it)
    mkdir -p /data/config
    if [ -f "$SHARED_CONFIG" ]; then
        ln -sf "$SHARED_CONFIG" /data/config/managed_config.json 2>/dev/null || \
        cp "$SHARED_CONFIG" /data/config/managed_config.json
        echo "[INFO] Config linked to /data/config/managed_config.json"
    fi
else
    echo "[INFO] No shared volume, using local flows"
    if [ ! -f "$FLOWS_RUNTIME" ]; then
        cp "$FLOWS_BASE" "$FLOWS_RUNTIME"
    fi
fi

# Sync functions to flows.json
echo "[INFO] Running function sync..."
cd /data && npm run sync || echo "[WARN] Sync failed or not configured"

# If shared volume exists, copy the updated flows back
if [ -d "$SHARED_DATA" ]; then
    echo "[INFO] Copying updated flows to shared volume"
    cp "$FLOWS_RUNTIME" "$SHARED_DATA/flows.json" 2>/dev/null || true
fi

echo "[INFO] Starting Node-RED..."
echo "======================================="

# Start Node-RED with appropriate settings
exec node-red --userDir /data "$@"

# Node-RED Simulator Docker Image
# Based on the official Node-RED image (Alpine)

FROM nodered/node-red:4.0

# Switch to root to set up permissions
USER root

# Set working directory
WORKDIR /data

# Copy package.json first for better caching
COPY --chown=node-red:node-red package.json ./

# Install any npm dependencies if present
RUN npm install --omit=dev 2>/dev/null || true

# Copy the application files
COPY --chown=node-red:node-red functions/ ./functions/
COPY --chown=node-red:node-red scripts/ ./scripts/
COPY --chown=node-red:node-red flows/flows.json ./flows-base.json
COPY --chown=node-red:node-red settings.js ./settings.js
COPY --chown=node-red:node-red config/ ./config/
COPY --chown=node-red:node-red config/managed_config.default.json ./config/managed_config.default.json

# Copy the entrypoint script and set permissions
COPY docker/nodered/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh && chown node-red:node-red /entrypoint.sh

# Switch back to node-red user
USER node-red

# Expose Node-RED port
EXPOSE 1880

# Use custom entrypoint
ENTRYPOINT ["/entrypoint.sh"]

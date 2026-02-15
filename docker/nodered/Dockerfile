# Node-RED Simulator Docker Image
# Based on the official Node-RED minimal image (Alpine, no build tools)

FROM nodered/node-red:4.0.9-minimal

# Switch to root to set up permissions and strip dead weight
USER root

# Remove unused tools from base image (~12MB savings)
# - yarn: alternative package manager (we use npm)
# - corepack: Node.js package manager manager (unused)
# - node headers: C headers for native addon compilation (no native deps)
RUN rm -rf /opt/yarn* \
    && rm -rf /usr/local/include/node \
    && rm -f /usr/local/bin/yarn /usr/local/bin/yarnpkg /usr/local/bin/corepack

# Set working directory
WORKDIR /data

# Copy the application files
COPY --chown=node-red:node-red functions/ ./functions/
COPY --chown=node-red:node-red scripts/ ./scripts/
COPY --chown=node-red:node-red flows/flows.json ./flows-base.json
COPY --chown=node-red:node-red settings.js ./settings.js
COPY --chown=node-red:node-red config/ ./config/
COPY --chown=node-red:node-red config/managed_config.default.json ./config/managed_config.default.json
COPY --chown=node-red:node-red package.json ./

# Copy the entrypoint script and set permissions
COPY docker/nodered/entrypoint.sh /entrypoint.sh
RUN chmod +x /entrypoint.sh && chown node-red:node-red /entrypoint.sh

# Switch back to node-red user
USER node-red

# Expose Node-RED port
EXPOSE 1880

# Use custom entrypoint
ENTRYPOINT ["/entrypoint.sh"]

#!/bin/bash
set -a
source "$(dirname "$0")/../../.env"
set +a

export WP_API_URL="$MCP_WP_API_URL"
export WP_API_USERNAME="$MCP_WP_USERNAME"
export WP_API_PASSWORD="$MCP_WP_PASSWORD"
export LOG_FILE="$MCP_LOG_FILE"
export NODE_TLS_REJECT_UNAUTHORIZED=0
export OAUTH_ENABLED=false

exec npx -y @automattic/mcp-wordpress-remote

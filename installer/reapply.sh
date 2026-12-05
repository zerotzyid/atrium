#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/common.sh"

require_cmd php
check_panel_version
log "Reapplying theme..."
exec "$(dirname "$0")/install.sh"
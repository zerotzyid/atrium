#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/common.sh"

require_cmd php
echo "Panel dir: $PANEL_DIR"
echo "Panel version: $(panel_version)"
echo "Supported: ${PANEL_VERSION_SUPPORTED[*]}"
echo "Backups: $(ls -1d "$BACKUP_DIR"/backup-* 2>/dev/null | wc -l)"
echo "Manifest files:"
if [ -f "$MANIFEST" ]; then cat "$MANIFEST"; else echo "(no manifest)"; fi
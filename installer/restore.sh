#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/common.sh"

require_cmd php
ensure_backup_dir

LATEST="$(ls -1d "$BACKUP_DIR"/backup-* 2>/dev/null | sort | tail -1 || true)"
[ -n "$LATEST" ] || fail "No backup found in $BACKUP_DIR"

maintenance_on
trap 'maintenance_off' EXIT

log "Restoring from $LATEST ..."
(cd "$LATEST" && find . -type f -print0) | while IFS= read -r -d '' f; do
  rel="${f#./}"
  mkdir -p "$PANEL_DIR/$(dirname "$rel")"
  cp -a "$LATEST/$rel" "$PANEL_DIR/$rel"
done

log "Clearing caches..."
(cd "$PANEL_DIR" && php artisan view:clear && php artisan config:clear && php artisan route:clear)

maintenance_off
trap - EXIT
log "Restore complete."
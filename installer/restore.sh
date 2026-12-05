#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/common.sh"

require_cmd php
ensure_backup_dir

LATEST="$(ls -1d "$BACKUP_DIR"/backup-* 2>/dev/null | sort | tail -1 || true)"
[ -n "$LATEST" ] || fail "No backup found in $BACKUP_DIR"

maintenance_on
trap 'maintenance_off' EXIT

log "Restoring files from $LATEST ..."
(cd "$LATEST" && find . -type f -print0) | while IFS= read -r -d '' f; do
  rel="${f#./}"
  [ "$rel" = "db.sql" ] && continue
  mkdir -p "$PANEL_DIR/$(dirname "$rel")"
  cp -a "$LATEST/$rel" "$PANEL_DIR/$rel"
done

if [ -f "$LATEST/db.sql" ]; then
  log "Restoring database from $LATEST/db.sql ..."
  if command -v mysql >/dev/null 2>&1 && [ -f "$PANEL_DIR/.env" ]; then
    set -a
    # shellcheck disable=SC1091
    . "$PANEL_DIR/.env"
    set +a
    if [ -n "${DB_DATABASE:-}" ]; then
      MYSQL_PWD="${DB_PASSWORD:-}" mysql \
        -h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" \
        -u "${DB_USERNAME:-root}" "${DB_DATABASE}" \
        < "$LATEST/db.sql" || warn "DB restore failed."
    else
      warn "DB_* not set; skipping DB restore."
    fi
  else
    warn "mysql/.env not available; skipping DB restore."
  fi
else
  warn "No db.sql in backup; only files restored."
fi

log "Clearing caches..."
(cd "$PANEL_DIR" && php artisan view:clear && php artisan config:clear && php artisan route:clear && php artisan optimize:clear)

maintenance_off
trap - EXIT
log "Restore complete."
#!/usr/bin/env bash
set -euo pipefail

PANEL_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BACKUP_DIR="$PANEL_DIR/storage/backups/theme-installer"
MANIFEST="$PANEL_DIR/installer/overlay-manifest.txt"
PANEL_VERSION_SUPPORTED=("1.15.3" "12.64.0")

log() { echo "[theme-installer] $*"; }
warn() { echo "[theme-installer][WARN] $*" >&2; }
fail() { echo "[theme-installer][ERROR] $*" >&2; exit 1; }

require_cmd() {
  command -v "$1" >/dev/null 2>&1 || fail "Required command not found: $1"
}

panel_version() {
  php -r "require '$PANEL_DIR/vendor/autoload.php'; \$app=require '$PANEL_DIR/bootstrap/app.php'; echo \$app->version();" 2>/dev/null || true
}

check_panel_version() {
  local v ok
  v="$(panel_version)"
  [ -n "$v" ] || fail "Could not detect panel version."
  for ok in "${PANEL_VERSION_SUPPORTED[@]}"; do
    if [ "$v" = "$ok" ]; then
      log "Panel version $v OK."
      return 0
    fi
  done
  fail "Panel version $v is not supported. Supported: ${PANEL_VERSION_SUPPORTED[*]}. Use reapply after supported update."
}

ensure_backup_dir() {
  mkdir -p "$BACKUP_DIR"
}

timestamp() { date +%Y%m%d-%H%M%S; }

maintenance_on() {
  (cd "$PANEL_DIR" && php artisan down --render="errors::503" >/dev/null 2>&1 || true)
}

maintenance_off() {
  (cd "$PANEL_DIR" && php artisan up >/dev/null 2>&1 || true)
}
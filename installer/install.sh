#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/common.sh"

NO_BACKUP=0
SKIP_BUILD=0
for arg in "$@"; do
  case "$arg" in
    --no-backup) NO_BACKUP=1 ;;
    --skip-build) SKIP_BUILD=1 ;;
    -h|--help)
      echo "Usage: ./install.sh [--no-backup] [--skip-build]"
      exit 0 ;;
    *) fail "Unknown option: $arg" ;;
  esac
done

require_cmd php
require_cmd tar

check_panel_version

HAVE_YARN=0
if command -v yarn >/dev/null 2>&1; then HAVE_YARN=1; else
  warn "yarn not found; frontend build skipped. Install Node.js + yarn for full UI."
fi

ensure_backup_dir
TS="$(timestamp)"
BACKUP="$BACKUP_DIR/backup-$TS"

maintenance_on
trap 'maintenance_off' EXIT

if [ "$NO_BACKUP" = "0" ]; then
  mkdir -p "$BACKUP"

  log "Backing up database..."
  if command -v mysqldump >/dev/null 2>&1 && [ -f "$PANEL_DIR/.env" ]; then
    set -a
    # shellcheck disable=SC1091
    . "$PANEL_DIR/.env"
    set +a
    if [ -n "${DB_CONNECTION:-}" ] && [ -n "${DB_DATABASE:-}" ]; then
      MYSQL_PWD="${DB_PASSWORD:-}" mysqldump \
        --single-transaction --quick --routines --triggers \
        -h "${DB_HOST:-127.0.0.1}" -P "${DB_PORT:-3306}" \
        -u "${DB_USERNAME:-root}" "${DB_DATABASE}" \
        > "$BACKUP/db.sql" 2>/dev/null || warn "DB dump failed (continuing)."
    else
      warn "DB_* not set in .env; skipping DB dump."
    fi
  else
    warn "mysqldump/.env not available; skipping DB dump."
  fi

  log "Backing up theme files (manifest)..."
  if [ -f "$MANIFEST" ]; then
    while IFS= read -r f; do
      [ -z "$f" ] && continue
      case "$f" in \#*) continue;; esac
      if [ -e "$PANEL_DIR/$f" ]; then
        mkdir -p "$BACKUP/$(dirname "$f")"
        cp -a "$PANEL_DIR/$f" "$BACKUP/$f"
      fi
    done < "$MANIFEST"
  fi
else
  warn "Backup skipped (--no-backup)."
fi

log "Copying overlay files..."
if [ -d "$PANEL_DIR/installer/overlay" ]; then
  for m in \
    2026_12_04_091225_create_billing_packages_table.php \
    2026_12_04_091229_create_billing_invoices_table.php \
    2026_12_04_091230_create_billing_subscriptions_table.php; do
    [ -f "$PANEL_DIR/installer/overlay/database/migrations/$m" ] \
      || warn "overlay missing $m — re-download the installer (old bundle)."
  done
  (cd "$PANEL_DIR/installer/overlay" && find . -type f -print0) | while IFS= read -r -d '' f; do
    rel="${f#./}"
    mkdir -p "$PANEL_DIR/$(dirname "$rel")"
    cp -a "$PANEL_DIR/installer/overlay/$rel" "$PANEL_DIR/$rel"
  done
else
  warn "No overlay/ directory found; nothing to copy."
fi

log "Running migrations..."
if ! (cd "$PANEL_DIR" && php artisan migrate --force); then
  warn "Migration failed. Checking for stale theme migration records..."
  (cd "$PANEL_DIR" && php artisan tinker --execute="
    Illuminate\Support\Facades\DB::table('migrations')->whereIn('migration', [
      '2026_12_04_091225_create_billing_packages_table',
      '2026_12_04_091226_create_billing_promo_codes_table',
      '2026_12_04_091229_create_billing_invoices_table',
      '2026_12_04_091230_create_billing_subscriptions_table',
      '2026_12_04_091230_create_billing_transactions_table',
    ])->delete();
  " >/dev/null 2>&1 || true)
  log "Re-running migrations after cleanup..."
  (cd "$PANEL_DIR" && php artisan migrate --force)
fi

if [ "$SKIP_BUILD" = "0" ] && [ "$HAVE_YARN" = "1" ]; then
  log "Installing frontend deps..."
  (cd "$PANEL_DIR" && yarn install --frozen-lockfile || yarn install)
  log "Building frontend (production)..."
  (cd "$PANEL_DIR" && yarn build:production)
elif [ "$SKIP_BUILD" = "0" ]; then
  warn "Skipping frontend build (yarn missing)."
fi

log "Clearing caches..."
(cd "$PANEL_DIR" && php artisan view:clear && php artisan config:clear && php artisan route:clear && php artisan optimize:clear)

log "Install complete. Backup: ${BACKUP:-none}"
maintenance_off
trap - EXIT
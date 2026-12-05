#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/common.sh"

DROP_DATA="${1:-}"
log "Uninstalling theme (restore last backup)..."
"$(dirname "$0")/restore.sh"

if [ "$DROP_DATA" = "--drop-data" ]; then
  warn "Dropping module data is irreversible. This removes billing/tickets/affiliate/license/theme tables."
  (cd "$PANEL_DIR" && php artisan migrate:rollback --force --path=database/migrations/2026_12_04_091226_create_billing_promo_codes_table.php || true)
  # In practice, manual review recommended; we do not auto-drop in default mode.
  warn "Automatic drop-data is conservative; review migrations before dropping in production."
fi

log "Uninstall complete."
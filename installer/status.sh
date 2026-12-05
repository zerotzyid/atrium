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

echo
echo "License status:"
if [ -f "$PANEL_DIR/.env" ]; then
  (cd "$PANEL_DIR" && php artisan tinker --execute="
    \$s = app(\Pterodactyl\Services\License\LicenseService::class)->status();
    echo 'valid=' . (\$s['valid'] ? 1 : 0) . ' reason=' . \$s['reason'] . ' mode=' . strtoupper(\$s['mode']) . PHP_EOL;
    echo 'domain=' . \$s['domain'] . ' expires=' . (\$s['expires_at_human'] ?? 'none') . ' days_left=' . (\$s['days_left'] ?? '-') . PHP_EOL;
    echo 'server=' . (\$s['server'] ?: '-') . ' last_check=' . (\$s['last_check'] ? date('Y-m-d H:i', \$s['last_check']) : '-') . ' grace=' . \$s['grace_days'] . 'd' . PHP_EOL;
  " 2>/dev/null) || echo "(unable to read license status)"
else
  echo "(no .env; cannot read license status)"
fi
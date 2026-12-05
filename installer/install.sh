#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/common.sh"

MODE=""
NO_BACKUP=0
SKIP_BUILD=0

for arg in "$@"; do
  case "$arg" in
    --install) MODE="install" ;;
    --reinstall) MODE="reinstall" ;;
    --uninstall) MODE="uninstall" ;;
    --purge|--hapus-semua) MODE="purge" ;;
    --no-backup) NO_BACKUP=1 ;;
    --skip-build) SKIP_BUILD=1 ;;
    -h|--help)
      echo "Usage: ./install.sh [--install|--reinstall|--uninstall] [--no-backup] [--skip-build]"
      echo "  (tanpa argumen -> menu interaktif)"
      exit 0 ;;
    *) fail "Unknown option: $arg" ;;
  esac
done

write_robots_txt() {
  local ROBOTS="$PANEL_DIR/public/robots.txt"
  local APP_URL
  APP_URL="$(cd "$PANEL_DIR" && php artisan tinker --execute="echo rtrim((string) config('app.url'), '/');" 2>/dev/null | tail -1)"
  [ -n "$APP_URL" ] || APP_URL="http://localhost"
  cat > "$ROBOTS" <<EOF
User-agent: *
Allow: /
Disallow: /admin
Disallow: /server
Disallow: /account
Disallow: /auth
Disallow: /api
Disallow: /daemon
Disallow: /lisensi

Sitemap: ${APP_URL}/sitemap.xml
EOF
  log "Wrote robots.txt (sitemap: ${APP_URL}/sitemap.xml)"
}

do_install() {
  require_cmd php
  require_cmd tar

  check_panel_version

  local HAVE_YARN=0
  if command -v yarn >/dev/null 2>&1; then HAVE_YARN=1; else
    warn "yarn not found; frontend build skipped. Install Node.js + yarn for full UI."
  fi

  ensure_backup_dir
  local TS BACKUP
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

  log "Checking theme migration state..."
  (cd "$PANEL_DIR" && php artisan tinker --execute="
    \$map = [
      '2026_12_04_000001_create_licenses_table' => 'licenses',
      '2026_12_04_000002_create_license_checks_table' => 'license_checks',
      '2026_12_04_000003_create_theme_settings_table' => 'theme_settings',
      '2026_12_04_091225_create_user_balances_table' => 'user_balances',
      '2026_12_04_091225_create_billing_packages_table' => 'billing_packages',
      '2026_12_04_091226_create_billing_promo_codes_table' => 'billing_promo_codes',
      '2026_12_04_091229_create_billing_invoices_table' => 'billing_invoices',
      '2026_12_04_091230_create_billing_subscriptions_table' => 'billing_subscriptions',
      '2026_12_04_091230_create_billing_transactions_table' => 'billing_transactions',
      '2026_12_04_110000_create_tickets_table' => 'tickets',
      '2026_12_04_110100_create_affiliate_tables' => 'affiliate_referrals',
      '2026_12_05_160000_create_billing_balance_adjustments_table' => 'billing_balance_adjustments',
      '2026_12_05_161000_create_plugins_table' => 'plugins',
      '2026_12_05_162000_create_telegram_subscriptions_table' => 'telegram_subscriptions',
      '2026_12_05_163000_create_resellers_table' => 'resellers',
      '2026_12_05_170000_create_billing_tiers_table' => 'billing_tiers',
      '2026_12_05_170100_create_billing_plans_table' => 'billing_plans',
      '2026_12_05_170400_create_billing_tier_audits_table' => 'billing_tier_audits',
    ];
    foreach (\$map as \$m => \$t) {
      if (!Illuminate\Support\Facades\Schema::hasTable(\$t)) {
        Illuminate\Support\Facades\DB::table('migrations')->where('migration', \$m)->delete();
      }
    }
  " >/dev/null 2>&1 || true)

  log "Running migrations..."
  (cd "$PANEL_DIR" && php artisan migrate --force)

  if [ "$SKIP_BUILD" = "0" ] && [ "$HAVE_YARN" = "1" ]; then
    log "Installing frontend deps..."
    (cd "$PANEL_DIR" && yarn install --frozen-lockfile || yarn install) || warn "yarn install failed."
    log "Building frontend (production)..."
    (cd "$PANEL_DIR" && yarn build:production) || warn "Frontend build failed; using prebuilt assets from bundle."
  elif [ "$SKIP_BUILD" = "0" ]; then
    warn "Skipping frontend build (yarn missing); using prebuilt assets from bundle."
  fi

  log "Clearing caches..."
  (cd "$PANEL_DIR" && php artisan view:clear && php artisan config:clear && php artisan route:clear && php artisan optimize:clear)

  write_robots_txt

  log "Install complete. Backup: ${BACKUP:-none}"
  maintenance_off
  trap - EXIT
}

do_uninstall() {
  log "Uninstall: mengembalikan panel ke kondisi original (restore backup terakhir)."
  exec "$(dirname "$0")/uninstall.sh"
}

do_purge_all() {
  log "Hapus semua: kembalikan file original + hapus seluruh data tema + bersihkan setting lisensi."
  "$(dirname "$0")/restore.sh" || warn "Restore file gagal (lanjut)."
  "$(dirname "$0")/uninstall.sh" --drop-data --yes || warn "Drop data gagal (lanjut)."
  (cd "$PANEL_DIR" && php artisan tinker --execute="
    Illuminate\Support\Facades\DB::table('settings')->where('key', 'settings::license:key')->delete();
  " >/dev/null 2>&1 || true)
  (cd "$PANEL_DIR" && php artisan optimize:clear) || true
  log "Hapus semua selesai. Panel kembali original. Jalankan menu [1] Install untuk memasang lagi."
}

if [ -z "$MODE" ]; then
  echo
  echo "==== Atrium Theme Installer ===="
  echo "  [1] Install  - pasang tema (backup + copy + migrate + build)"
  echo "  [2] Reinstall - pasang ulang tema"
  echo "  [3] Uninstall - kembalikan panel ke original (restore backup)"
  echo "  [4] Hapus semua - original + hapus data tema + reset lisensi"
  echo "  [0] Keluar"
  read -r -p "Pilih [1/2/3/4/0]: " choice
  case "$choice" in
    1) MODE="install" ;;
    2) MODE="reinstall" ;;
    3) MODE="uninstall" ;;
    4) MODE="purge" ;;
    *) log "Dibatalkan."; exit 0 ;;
  esac
fi

case "$MODE" in
  install|reinstall) do_install ;;
  uninstall) do_uninstall ;;
  purge) do_purge_all ;;
esac
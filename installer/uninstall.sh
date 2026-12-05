#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/common.sh"

MODE="${1:-}"

drop_theme_data() {
  local skip="${1:-}"
  warn "Drop theme data: menghapus tabel milik tema (billing/tickets/affiliate/license/theme/plugin/telegram/reseller)."
  if [ "$skip" != "--yes" ]; then
    warn "Tindakan ini tidak dapat dibatalkan. Lanjut? (ketik YA)"
    read -r -p "> " confirm
    [ "$confirm" = "YA" ] || { log "Dibatalkan."; exit 0; }
  fi

  (cd "$PANEL_DIR" && php artisan tinker --execute="
    Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=0');
    \$tables = [
      'billing_tier_audits','billing_promo_redemptions','billing_plans','billing_tiers',
      'billing_balance_adjustments','billing_transactions','billing_subscriptions',
      'billing_invoices','billing_promo_codes','billing_packages',
      'ticket_replies','tickets','affiliate_commissions','affiliate_referrals',
      'telegram_subscriptions','resellers','plugins','license_checks','licenses','theme_settings',
    ];
    foreach (\$tables as \$t) { Illuminate\Support\Facades\Schema::dropIfExists(\$t); }
    Illuminate\Support\Facades\DB::statement('SET FOREIGN_KEY_CHECKS=1');
    Illuminate\Support\Facades\DB::table('migrations')->where('migration', 'like', '2026_%')->delete();
  ")

  log "Theme data dropped. Jalankan install untuk memasang kembali."
}

restore_original() {
  log "Uninstall: restore backup terakhir (file + DB bila ada)..."
  "$(dirname "$0")/restore.sh"
}

if [ -z "$MODE" ]; then
  echo
  echo "==== Atrium Uninstaller ===="
  echo "  [1] Restore  - kembalikan panel ke original (file + DB dari backup)"
  echo "  [2] Drop data - hapus seluruh tabel/data tema (panel tetap, tema hilang)"
  echo "  [0] Keluar"
  read -r -p "Pilih [1/2/0]: " choice
  case "$choice" in
    1) MODE="restore" ;;
    2) MODE="drop" ;;
    *) log "Dibatalkan."; exit 0 ;;
  esac
fi

case "$MODE" in
  restore|--restore) restore_original ;;
  drop|--drop-data) drop_theme_data "${2:-}" ;;
  *) fail "Pilihan tidak valid: $MODE" ;;
esac

log "Uninstall selesai."
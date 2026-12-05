#!/usr/bin/env bash
set -euo pipefail

# Atrium Theme bootstrap installer.
# Usage:
#   bash <(curl -s https://raw.githubusercontent.com/zerotzyid/atrium/main/install.sh)
#
# Env overrides:
#   ATRIUM_REPO    (default: zerotzyid/atrium)
#   ATRIUM_BRANCH  (default: main)
#   PANEL_DIR      (default: /var/www/pterodactyl)

REPO="${ATRIUM_REPO:-zerotzyid/atrium}"
BRANCH="${ATRIUM_BRANCH:-main}"
PANEL_DIR="${PANEL_DIR:-/var/www/pterodactyl}"
RAW="https://raw.githubusercontent.com/${REPO}/${BRANCH}"
ZIP_URL="${RAW}/installer/pterodactyl-atrium-theme.zip?v=$(date +%s)"

command -v curl >/dev/null 2>&1 || { echo "[atrium][ERROR] curl required" >&2; exit 1; }
command -v unzip >/dev/null 2>&1 || { echo "[atrium][ERROR] unzip required" >&2; exit 1; }
[ -d "$PANEL_DIR" ] || { echo "[atrium][ERROR] panel dir not found: $PANEL_DIR" >&2; exit 1; }

TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

echo "[atrium] downloading ${ZIP_URL}"
curl -fsSL "$ZIP_URL" -o "$TMP/atrium.zip"

echo "[atrium] extracting to ${PANEL_DIR}/installer"
mkdir -p "$PANEL_DIR/installer"
unzip -o "$TMP/atrium.zip" -d "$PANEL_DIR/installer"

chmod +x "$PANEL_DIR/installer/"*.sh 2>/dev/null || true

echo "[atrium] running installer"
"$PANEL_DIR/installer/install.sh" "$@"
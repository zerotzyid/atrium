#!/usr/bin/env bash
set -euo pipefail

# Build a self-contained installer bundle:
#   installer/overlay/  -> theme files (from overlay-manifest.txt)
#   installer/pterodactyl-atrium-theme.zip -> ready to copy to another VPS
#
# Usage: ./installer/build-zip.sh

INSTALLER_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PANEL_DIR="$(cd "$INSTALLER_DIR/.." && pwd)"
MANIFEST="$INSTALLER_DIR/overlay-manifest.txt"
OVERLAY="$INSTALLER_DIR/overlay"
ZIP="$INSTALLER_DIR/pterodactyl-atrium-theme.zip"

log() { echo "[build] $*"; }
warn() { echo "[build][WARN] $*" >&2; }

log "Rebuilding overlay from manifest..."
rm -rf "$OVERLAY"
mkdir -p "$OVERLAY"

missing=0
count=0
while IFS= read -r f; do
  [ -z "$f" ] && continue
  case "$f" in \#*) continue;; esac
  if [ -e "$PANEL_DIR/$f" ]; then
    mkdir -p "$OVERLAY/$(dirname "$f")"
    cp -a "$PANEL_DIR/$f" "$OVERLAY/$f"
    count=$((count + 1))
  else
    warn "missing (skipped): $f"
    missing=$((missing + 1))
  fi
done < "$MANIFEST"

log "Overlay files: $count (missing: $missing)"

log "Creating zip: $ZIP"
rm -f "$ZIP"
( cd "$INSTALLER_DIR" && zip -qr "pterodactyl-atrium-theme.zip" \
    common.sh install.sh reapply.sh restore.sh status.sh uninstall.sh \
    overlay-manifest.txt overlay README.md build-zip.sh 2>/dev/null ) || {
  warn "zip command not available; trying tar.gz"
  rm -f "$ZIP"
  ( cd "$INSTALLER_DIR" && tar -czf "pterodactyl-atrium-theme.tar.gz" \
      common.sh install.sh reapply.sh restore.sh status.sh uninstall.sh \
      overlay-manifest.txt overlay README.md build-zip.sh )
  log "Created tar.gz instead (install: tar -xzf pterodactyl-atrium-theme.tar.gz)"
}

log "Done. Bundle: $ZIP"
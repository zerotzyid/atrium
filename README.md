# Atrium Theme — Pterodactyl 1.15.3 / 12.64.0

Tema komersial Atrium untuk Pterodactyl: billing IDR (Pixpayz/QRIS), tier & plan,
tiket, affiliate/reseller, lisensi, auto-order, plugin `.zx`, contoh plugin OAuth
(Google/GitHub/Discord), dan halaman Credits.

## Instalasi cepat (VPS)

```bash
bash <(curl -s https://raw.githubusercontent.com/zerotzyid/atrium/main/install.sh)
```

Installer akan menampilkan menu:
- `[1] Install` — pasang tema.
- `[2] Reinstall` — pasang ulang.
- `[3] Uninstall` — kembalikan panel ke original (restore backup).

Non-interaktif:
```bash
bash <(curl -s https://raw.githubusercontent.com/zerotzyid/atrium/main/install.sh) --install
bash <(curl -s https://raw.githubusercontent.com/zerotzyid/atrium/main/install.sh) --reinstall
bash <(curl -s https://raw.githubusercontent.com/zerotzyid/atrium/main/install.sh) --uninstall
```

Opsi environment:

```bash
PANEL_DIR=/var/www/pterodactyl \
ATRIUM_REPO=zerotzyid/atrium \
ATRIUM_BRANCH=main \
bash <(curl -s https://raw.githubusercontent.com/zerotzyid/atrium/main/install.sh)
```

## Instalasi manual

```bash
cd /var/www/pterodactyl
unzip -o pterodactyl-atrium-theme.zip -d installer/
cd installer && chmod +x *.sh && ./install.sh
```

## Perintah lain

```bash
./installer/status.sh      # info versi & backup
./installer/reapply.sh     # pasang ulang (setelah update panel)
./installer/restore.sh     # pulihkan backup terakhir
./installer/uninstall.sh   # uninstall
```

## Prasyarat
- Pterodactyl 1.15.3 atau 12.64.0, PHP 8.2/8.3, MySQL/MariaDB, Nginx/Apache + Wings.
- Node.js >= 22 + `yarn` (opsional untuk build UI).

## Setelah instalasi
- Admin > Plugin: aktifkan plugin OAuth bila dipakai.
- Set env OAuth: `OAUTH_GOOGLE_CLIENT_ID/SECRET`, `OAUTH_GITHUB_CLIENT_ID/SECRET`,
  `OAUTH_DISCORD_CLIENT_ID/SECRET`.
- Admin > Billing > Tier: kelola tier/plan (seed Basic/Pro/Business otomatis).
- Admin > Theme & License: atur lisensi bila dipakai.

## Uninstall
```bash
bash <(curl -s https://raw.githubusercontent.com/zerotzyid/atrium/main/install.sh) --uninstall
```
Menu uninstall:
- `[1] Restore` — panel kembali original (file + DB dari backup).
- `[2] Drop data` — hapus tabel/data tema.

## Lisensi
© 2015-2026 Pterodactyl® · © 2026 Atrium · Zerotzy
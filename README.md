# Atrium Theme — Pterodactyl 1.15.3 / 12.64.0

Tema komersial Atrium untuk Pterodactyl: billing IDR (Pixpayz/QRIS), tier & plan,
tiket, affiliate/reseller, lisensi, auto-order, plugin `.zx`, contoh plugin OAuth
(Google/GitHub/Discord), dan halaman Credits.

## Instalasi cepat (VPS)

```bash
bash <(curl -s https://raw.githubusercontent.com/zerotzyid/atrium/main/install.sh)
```

Installer akan:
1. Mengunduh `installer/pterodactyl-atrium-theme.zip`.
2. Mengekstrak ke `/var/www/pterodactyl/installer/`.
3. Backup file tema + database.
4. Menyalin overlay, `php artisan migrate --force`, build frontend, clear cache.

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

## Lisensi
© 2015-2026 Pterodactyl® · © 2026 Atrium · Zerotzy
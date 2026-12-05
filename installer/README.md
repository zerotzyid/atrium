# Atrium Theme Installer

Paket tema Atrium untuk Pterodactyl 1.15.3 (billing IDR/Pixpayz, tiket, affiliate,
lisensi, auto-order, tier/plan, plugin `.zx`, OAuth contoh, halaman Credits).

## Isi paket
- `install.sh`      : pasang tema (backup -> copy overlay -> migrate -> build -> clear cache)
- `reapply.sh`      : pasang ulang setelah update panel
- `restore.sh`      : pulihkan dari backup terakhir
- `uninstall.sh`    : uninstall (restore backup / drop data tema)
- `status.sh`       : info versi panel & jumlah backup
- `overlay/`        : seluruh file tema yang menimpa panel
- `overlay-manifest.txt` : daftar file overlay

## Prasyarat (VPS baru)
- Pterodactyl 1.15.3 atau 12.64.0 sudah terpasang dan berjalan (`php artisan` OK).
- PHP 8.2/8.3, MySQL/MariaDB, web server (Nginx/Apache) + Wings.
- Node.js >= 22 dan `yarn` (opsional; tanpa yarn UI tidak di-build).
- `zip`/`tar` (hanya untuk build ulang paket).

## Pasang
```bash
# 1. Salin & ekstrak paket ke panel
cd /var/www/pterodactyl
cp /path/ke/pterodactyl-atrium-theme.zip ./installer/
unzip -o installer/pterodactyl-atrium-theme.zip -d installer/

# 2. Jalankan installer (menu interaktif)
cd installer
chmod +x *.sh
./install.sh
```

`install.sh` menampilkan menu:
- `[1] Install` — pasang tema (backup + copy + migrate + build).
- `[2] Reinstall` — pasang ulang tema.
- `[3] Uninstall` — kembalikan panel ke original (restore backup terakhir).
- `[4] Hapus semua` — original + hapus seluruh data tema + reset lisensi (untuk install bersih).
- `[0] Keluar`.

Non-interaktif:
```bash
./install.sh --install      # atau --reinstall / --uninstall / --purge
./install.sh --install --no-backup --skip-build
```

Installer akan:
1. Backup file tema yang akan ditimpa ke `storage/backups/theme-installer/backup-<ts>/`.
2. Menyalin `overlay/` ke panel.
3. `php artisan migrate --force` (migrasi billing/tier/plugin/telegram/reseller).
4. `yarn install` + `yarn build:production` (bila yarn tersedia).
5. `php artisan view:clear && config:clear && route:clear`.

## Setelah pasang
- Admin > Plugin: aktifkan plugin OAuth (Google/GitHub/Discord) bila dipakai.
- Set env OAuth bila perlu: `OAUTH_GOOGLE_CLIENT_ID/SECRET`, dst.
- Admin > Billing > Tier: kelola tier & plan (seed awal Basic/Pro/Business otomatis).
- Admin > Theme & License: atur lisensi bila dipakai.

## Catatan
- Installer menimpa file panel; backup otomatis dibuat.
- `uninstall.sh` menampilkan pilihan:
  - `[1] Restore` — kembalikan panel ke original (file + DB dari backup).
  - `[2] Drop data` — hapus seluruh tabel/data tema (panel tetap berjalan, tema hilang).
  - Non-interaktif: `./uninstall.sh --restore` atau `./uninstall.sh --drop-data`.
- Bila panel di-update, jalankan `reapply.sh` (versi didukung: 1.15.3).
## Lisensi
Zero-config: pembeli **tidak perlu** mengatur env apa pun. Cukup pasang tema, lalu buka `/lisensi`
dan tempel token lisensi dari penjual. Panel otomatis:
- memakai license server bawaan `https://lisensi-server.vercel.app` (bisa dioverride via `LICENSE_SERVER_URL`),
- memverifikasi tanda tangan offline memakai secret yang tertanam di `config/theme.php`,
- mengikat token ke domain panel saat ini,
- menegakkan tanggal kedaluwarsa (`exp`) dan menampilkan sisa hari,
- memberi grace offline 7 hari bila server tidak terjangkau (aktivasi tetap diizinkan bila tanda tangan valid).

Nonaktifkan seluruh gerbang lisensi dengan `config/license.php` (`enabled=false`).

### License server (penjual)
Server lisensi adalah proyek terpisah (`lisensi-server/`). Set env di host server:
`LICENSE_SECRET` (sama dengan secret panel), `ADMIN_TOKEN`, `REQUIRE_DOMAIN=true`, lalu deploy.
Buat token lewat UI `/admin` (domain + tanggal kedaluwarsa) atau `POST /api/license/create`.
Token tanpa kedaluwarsa (`exp=0`) diperbolehkan.

Cek status lisensi panel: `./status.sh`.

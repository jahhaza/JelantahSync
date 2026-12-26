# Deploy demo publik — Debian 13 + Cloudflare Tunnel

Runbook ini men-deploy aplikasi apa adanya (tanpa perubahan kode) ke VM Debian 13 milik sendiri, lalu membukanya ke publik lewat Cloudflare Tunnel. Database PostgreSQL + PostGIS, data simulasi 48 mesin, state tersimpan di server.

- **Situs:** `https://demo-jelantahsync.dhiarharianto.work`
- **VM:** Debian 13 trixie, 1 vCPU, RAM 2 GB (naik dari 1 GB), disk 9,6 GB. Partisi kecil: `/` 4,7 GB, `/var` 1,9 GB, `/srv` 2,7 GB. **Jangan menaruh swap di `/`** — root akan penuh. Swap tidak wajib di RAM 2 GB.
- **Bukan untuk data nyata.** Semua data simulasi dan dapat diubah pengunjung. Reset otomatis tiap hari pukul 03.30 WIB.
- Tanpa certbot dan tanpa membuka port 80/443. TLS diterminasi Cloudflare; `cloudflared` menghubungi nginx lewat localhost.

Kalau server sudah terpasang dan hanya perlu diperbarui, pakai [deploy-update-demo.md](deploy-update-demo.md). Untuk web simulasi 3D, pakai [deploy-simulasi-3d.md](deploy-simulasi-3d.md).

Kerjakan berurutan. Setiap langkah punya **Hasil** yang harus cocok sebelum lanjut.

---

## 0. Yang disiapkan

- [ ] VM Debian 13 sudah bisa di-SSH, punya akses internet keluar.
- [ ] Domain `dhiarharianto.work` aktif di akun Cloudflare yang sama.
- [ ] Branch `demo` sudah ada di GitHub (`origin/demo`).
- [ ] Kata sandi demo publik yang akan dibagikan: `DemoJelantah2026` (ganti di `tools/demo/reset_publik.sh` bila perlu).

Seluruh langkah dijalankan sebagai pengguna biasa yang punya `sudo`, kecuali ditulis **[root]**.

---

## 1. Swap (opsional; jangan di `/`)

Dengan RAM 2 GB, lewati langkah ini. Swap hanya cadangan saat build; kalau dibutuhkan, taruh **sementara** di `/srv` (atau `/var`), bukan di partisi root yang hanya 4,7 GB.

Kalau swap 2 GB sudah terlanjur dibuat di `/` dan root penuh, hapus dulu:

```bash
free -h                 # cek USED swap; sebaiknya 0
sudo swapoff /swapfile
sudo sed -i '/^\/swapfile[[:space:]]/d' /etc/fstab
sudo rm -f /swapfile
df -h /
free -h
```

**Hasil:** `Swap: 0B`, dan `Avail` di `/` bertambah sekitar 2 GB.

Kalau build nanti kehabisan memori (proses `npm`/`pip` mati `Killed`), buat swap sementara 1 GB di `/srv`, lalu hapus setelah build selesai:

```bash
sudo fallocate -l 1G /srv/swapfile
sudo chmod 600 /srv/swapfile
sudo mkswap /srv/swapfile
sudo swapon /srv/swapfile
free -h
# setelah build: sudo swapoff /srv/swapfile && sudo rm /srv/swapfile
```

---

## 2. Pasang paket

```bash
sudo apt update
sudo apt install -y nginx git unzip curl nano composer \
  php8.4-fpm php8.4-cli php8.4-pgsql php8.4-mbstring php8.4-xml php8.4-curl \
  php8.4-zip php8.4-bcmath php8.4-intl php8.4-gd php8.4-opcache \
  postgresql postgresql-17-postgis-3 python3-venv nodejs npm
php -v | head -1
node -v
psql --version
```

**Hasil:** PHP 8.4, Node ≥ 20.19 (Debian 13 membawa 20.19.x), PostgreSQL 17.

---

## 3. Pengguna aplikasi dan database

```bash
sudo adduser --disabled-password --gecos "" jelantah
```

Buat database. Ganti kata sandi contoh di bawah:

```bash
sudo -u postgres createuser --pwprompt jelantahsync
sudo -u postgres createdb -O jelantahsync jelantahsync
sudo -u postgres psql -d jelantahsync -c 'CREATE EXTENSION IF NOT EXISTS postgis;'
```

Simpan kata sandi database di pengelola kata sandi.

**Hasil:** `CREATE EXTENSION`, lalu cek:

```bash
sudo -u postgres psql -d jelantahsync -c 'SELECT postgis_version();'
```

---

## 4. Ambil kode dan build

```bash
sudo mkdir -p /srv/jelantahsync
sudo chown jelantah:jelantah /srv/jelantahsync
sudo -iu jelantah
```

Di dalam sesi `jelantah`:

```bash
cd /srv
git clone -b demo https://github.com/jahhaza/JelantahSync.git jelantahsync
cd /srv/jelantahsync/web
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

**Hasil:** Composer selesai `Generating optimized autoload files`; Vite selesai `✓ built in ...`.

Kalau `npm` atau `composer` mati karena RAM, ulangi (swap sudah aktif) atau naikkan RAM VM.

---

## 5. `.env` produksi

Masih sebagai `jelantah`:

```bash
cd /srv/jelantahsync/web
cp .env.example .env
chmod 600 .env
nano .env
```

Ubah/tambahkan baris berikut (sisanya biarkan):

```ini
APP_NAME=JelantahSync
APP_ENV=production
APP_DEBUG=false
APP_URL=https://demo-jelantahsync.dhiarharianto.work

LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=jelantahsync
DB_USERNAME=jelantahsync
DB_PASSWORD=KATA-SANDI-DB-DARI-LANGKAH-3

SESSION_SECURE_COOKIE=true
ANALYTICS_URL=http://127.0.0.1:8100
```

Lalu:

```bash
php artisan key:generate --force
php artisan migrate --seed --force
php artisan optimize
```

**Hasil:** `Application key set successfully`, semua migrasi `DONE`, lalu `Seed awal: 48 SWK, 48 device, ...` dan `config/events/routes/views ... DONE`.

Salin isi `.env` (terutama `APP_KEY`) ke pengelola kata sandi sekarang. Tanpa `APP_KEY`, kunci mesin di database tidak bisa dibuka.

---

## 6. Layanan analitik dan antrean

Sebagai `jelantah`:

```bash
cd /srv/jelantahsync
python3 -m venv analytics/.venv
analytics/.venv/bin/pip install -r analytics/requirements.txt
python3 -m venv simulator/.venv
simulator/.venv/bin/pip install -r simulator/requirements.txt
```

**Hasil:** dua kali `Successfully installed ...`.

Buat dua systemd unit. **[root]**

```bash
cat > /etc/systemd/system/jelantah-analitik.service <<'UNIT'
[Unit]
Description=JelantahSync analytics (FastAPI)
After=network.target

[Service]
User=jelantah
WorkingDirectory=/srv/jelantahsync/analytics
ExecStart=/srv/jelantahsync/analytics/.venv/bin/uvicorn app.main:app --host 127.0.0.1 --port 8100
Restart=always
RestartSec=3

[Install]
WantedBy=multi-user.target
UNIT

cat > /etc/systemd/system/jelantah-antrean.service <<'UNIT'
[Unit]
Description=JelantahSync queue worker
After=network.target postgresql.service

[Service]
User=jelantah
WorkingDirectory=/srv/jelantahsync/web
ExecStart=/usr/bin/php /srv/jelantahsync/web/artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=3

[Install]
WantedBy=multi-user.target
UNIT

systemctl daemon-reload
systemctl enable --now jelantah-analitik jelantah-antrean
systemctl is-active jelantah-analitik jelantah-antrean
curl -s http://127.0.0.1:8100/health
```

**Hasil:** dua `active`, dan `{"status":"ok"}`.

---

## 7. Web server

PHP-FPM memakai pool kecil; dengan RAM 2 GB angka ini longgar untuk demo. **[root]**

```bash
cat > /etc/php/8.4/fpm/pool.d/jelantahsync.conf <<'POOL'
[jelantahsync]
user = jelantah
group = jelantah
listen = /run/php/jelantahsync.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660
pm = ondemand
pm.max_children = 3
pm.process_idle_timeout = 10s
pm.max_requests = 300
php_admin_value[memory_limit] = 256M
POOL

php-fpm8.4 -t && systemctl restart php8.4-fpm
```

Nginx hanya mendengarkan localhost; tidak ada port publik yang dibuka.

```bash
cat > /etc/nginx/sites-available/jelantahsync <<'SITUS'
server {
    listen 127.0.0.1:80;
    server_name demo-jelantahsync.dhiarharianto.work;

    root /srv/jelantahsync/web/public;
    index index.php;
    charset utf-8;
    client_max_body_size 2m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param HTTPS on;
        fastcgi_param HTTP_X_FORWARDED_PROTO https;
        fastcgi_pass unix:/run/php/jelantahsync.sock;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ \.php$ { return 404; }
    location ~ /\.(?!well-known) { deny all; }
}
SITUS

ln -sf /etc/nginx/sites-available/jelantahsync /etc/nginx/sites-enabled/jelantahsync
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
```

Uji lokal:

```bash
curl -s -o /dev/null -w '%{http_code}\n' -H 'Host: demo-jelantahsync.dhiarharianto.work' http://127.0.0.1/up
```

**Hasil:** `200`.

> `fastcgi_param HTTPS on` membuat Laravel menganggap permintaan selalu HTTPS, sesuai kenyataan di sisi pengunjung (Cloudflare). Ini menggantikan `trustProxies` dan certbot. Jangan hapus baris itu; tanpa itu login bisa 419.

---

## 8. Cloudflare Tunnel

Pasang `cloudflared` dari repo Cloudflare. **[root]**

```bash
sudo install -d -m 0755 /usr/share/keyrings
curl -fsSL https://pkg.cloudflare.com/cloudflare-main.gpg | sudo tee /usr/share/keyrings/cloudflare-main.gpg >/dev/null
echo "deb [signed-by=/usr/share/keyrings/cloudflare-main.gpg] https://pkg.cloudflare.com/cloudflared any main" | sudo tee /etc/apt/sources.list.d/cloudflared.list
sudo apt update && sudo apt install -y cloudflared
cloudflared --version
```

Buat tunnel di dashboard (jangan pakai `cloudflared tunnel login` di server headless):

1. Buka **one.dash.cloudflare.com → Networks → Tunnels → Create a tunnel**.
2. Pilih **Cloudflared**, nama `jelantahsync-demo`, simpan.
3. Di halaman instalasi pilih **Debian**, salin perintah token:
   `sudo cloudflared service install <TOKEN>`
4. Jalankan perintah itu di VM.
5. Tab **Public Hostname → Add a public hostname**:
   - Subdomain: `demo-jelantahsync`
   - Domain: `dhiarharianto.work`
   - Service type: `HTTP`
   - URL: `127.0.0.1:80`
6. Simpan. DNS CNAME dibuat otomatis.

Uji dari luar:

```bash
curl -sI https://demo-jelantahsync.dhiarharianto.work/up | head -3
```

**Hasil:** `HTTP/2 200`.

Tidak perlu membuka port 80/443 di firewall. Kalau memakai UFW, cukup `sudo ufw allow OpenSSH`.

---

## 9. Isi data simulasi dan sandi demo

Script reset disiapkan di repo: `tools/demo/reset_publik.sh`. Jalankan sekali sekarang (sekitar 5–15 menit di VM ini):

```bash
sudo -iu jelantah
cd /srv/jelantahsync
chmod +x tools/demo/reset_publik.sh
tools/demo/reset_publik.sh
```

**Hasil:** diakhiri `Selesai. Mesin mulai terbaca offline sekitar pukul ...`, lalu `Kata sandi demo diset.`

Akun demo (sandi sama untuk ketiganya):

| Peran | Email | Sandi |
|---|---|---|
| admin | `admin@jelantahsync.test` | `DemoJelantah2026` |
| operator | `operator@jelantahsync.test` | `DemoJelantah2026` |
| collector | `collector@jelantahsync.test` | `DemoJelantah2026` |

Sandi ini publik. Siapa pun yang masuk sebagai admin dapat mengubah data; itu diterima untuk demo, dan data dikembalikan tiap malam.

---

## 10. Cron: jadwal, jaga online, reset, backup

Sebagai `jelantah`:

```bash
( crontab -l 2>/dev/null; cat <<'CRON'
* * * * * cd /srv/jelantahsync/web && php artisan schedule:run >> /dev/null 2>&1
12 * * * * cd /srv/jelantahsync && flock -n /tmp/jaga_online.lock simulator/.venv/bin/python tools/demo/jaga_online.py --base-url http://127.0.0.1 >> /home/jelantah/jaga_online.log 2>&1
30 3 * * * cd /srv/jelantahsync && flock -n /tmp/reset_publik.lock tools/demo/reset_publik.sh >> /home/jelantah/reset.log 2>&1
CRON
) | crontab -
crontab -l
```

Uji pengirim simulasi sekali:

```bash
cd /srv/jelantahsync
simulator/.venv/bin/python tools/demo/jaga_online.py --base-url http://127.0.0.1
```

**Hasil:** `Selesai ...` atau `Belum ada yang perlu dikirim.`

Backup harian sebelum reset. **[root]**

```bash
cat > /usr/local/bin/backup-jelantahsync <<'SKRIP'
#!/bin/bash
set -euo pipefail
umask 077
FOLDER=/var/backups/jelantahsync
mkdir -p "$FOLDER"
BERKAS="$FOLDER/jelantahsync-$(date +%Y%m%d-%H%M%S).dump"
runuser -u postgres -- pg_dump -Fc jelantahsync > "$BERKAS"
find "$FOLDER" -name '*.dump' -mtime +14 -delete
echo "Tersimpan: $BERKAS"
SKRIP
chmod 700 /usr/local/bin/backup-jelantahsync
echo '30 2 * * * root /usr/local/bin/backup-jelantahsync > /dev/null' > /etc/cron.d/backup-jelantahsync
/usr/local/bin/backup-jelantahsync
ls -lh /var/backups/jelantahsync
```

**Hasil:** satu berkas `.dump` berukuran > 0.

Catatan reset: `isi_ulang.py` mengosongkan database demo, mengisi 7 hari simulasi, lalu membuat 2 rencana angkut. Selama proses, situs bisa menampilkan error sesaat dan semua sesi login terhapus. Jadwalkan 03.30 WIB.

---

## 11. Verifikasi

1. `https://demo-jelantahsync.dhiarharianto.work/up` → 200.
2. Login admin → dashboard menampilkan **48 marker**.
3. Buka detail mesin → grafik 7 hari, tab Kalibrasi/Perintah nonaktif.
4. Ubah status satu anomali di `/anomalies` (bukti Livewire menulis).
5. Login collector di viewport 360×740 → dashboard dan `/routes` tampil.
6. `curl -s http://127.0.0.1:8100/health` → `{"status":"ok"}`.
7. Setelah lewat satu jam, `tail -20 /home/jelantah/jaga_online.log` dan cek `crontab -l`.
8. Keesokan hari cek `tail -30 /home/jelantah/reset.log` → `selesai`, dan `ls -lh /var/backups/jelantahsync`.
9. Pastikan hanya port lokal yang terbuka: `ss -ltn | grep -E ':(80|5432|8100)'` menampilkan `127.0.0.1`, bukan `0.0.0.0`.

---

## 12. Reset manual & ganti sandi demo

Reset sekarang (menghapus semua perubahan pengunjung):

```bash
sudo -iu jelantah
cd /srv/jelantahsync
tools/demo/reset_publik.sh
```

Ganti sandi demo: ubah `DEMO_PASS` di `tools/demo/reset_publik.sh`, commit di branch `demo`, lalu jalankan reset. Untuk sementara tanpa reset:

```bash
cd /srv/jelantahsync/web
DEMO_PASS='SandiBaruDemo2026' php artisan tinker --execute='
$p = getenv("DEMO_PASS");
foreach (["admin", "operator", "collector"] as $r) {
    App\Models\User::where("email", $r."@jelantahsync.test")->firstOrFail()->update(["password" => $p]);
}
echo "Sandi demo diganti.\n";'
```

---

## 13. Update dari `main`

`main` tetap kanonik. `demo` hanya menerima perubahan yang sudah lolos verifikasi.

```bash
sudo -iu jelantah
cd /srv/jelantahsync
git fetch origin
git checkout demo
git merge --ff-only origin/main
cd web
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
```

Tidak perlu me-restart layanan setelah update kode; PHP-FPM membaca kode baru pada permintaan berikutnya. Setelah update besar, jalankan reset data demo pada jam sepi.

---

## 14. Troubleshooting

| Gejala | Penyebab | Solusi |
|---|---|---|
| 502 | PHP-FPM mati / socket salah | `php-fpm8.4 -t`, `systemctl restart php8.4-fpm` |
| 419 saat login | `APP_URL` tidak cocok atau `fastcgi_param HTTPS on` hilang | Perbaiki, `php artisan optimize`, reload nginx |
| Redirect ke `http://` | `HTTPS on` hilang | Tambahkan di blok `index.php`, reload nginx |
| Halaman tanpa gaya | build belum jalan | `npm ci && npm run build` |
| Semua mesin offline | cron `jaga_online` mati | jalankan manual, cek `jaga_online.log` |
| 500 | `.env`/log | `tail -50 /srv/jelantahsync/web/storage/logs/laravel.log` |
| Tunnel error 1033 | `cloudflared` mati | `systemctl status cloudflared`, restart |
| Tunnel 502 | nginx mati | `systemctl status nginx` |
| `Killed` saat npm/pip | RAM habis | buat swap sementara 1 GB di `/srv` (§1), ulangi |
| Reset gagal: analitik mati | `jelantah-analitik` tidak jalan | `systemctl restart jelantah-analitik`, ulangi reset |
| Reset gagal: port 8013 terpakai | sisa proses | `ss -ltnp \| grep 8013`, hentikan prosesnya |
| `dubious ownership` | git dijalankan sebagai root | jalankan sebagai `jelantah` |

---

## 15. Batasan

- Semua data **SIMULASI**, kecuali nama dan titik 48 SWK (dari peta). Mesin belum terpasang di SWK mana pun.
- Reset harian menghapus semua perubahan pengunjung dan semua sesi login.
- Sandi demo publik; siapa pun bisa menjadi admin demo. Jangan pakai data nyata.
- VM 2 GB: cukup untuk demo; build awal dan reset tetap lambat di 1 vCPU. Kalau trafik ramai atau analytics ikut berat, naikkan ke 4 GB.
- Analitik memakai OSRM publik; bila tidak terjangkau, rute memakai garis lurus.
- Backup disimpan di server yang sama; unduh sesekali.

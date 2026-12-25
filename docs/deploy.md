# Panduan deploy JelantahSync ke VPS Ubuntu

Panduan ini untuk orang yang belum pernah deploy. Kerjakan berurutan dari atas, dan jangan lanjut ke langkah berikutnya sebelum hasilnya sesuai dengan bagian **Hasil**.

> **Yang sudah dan belum diuji.** Langkah aplikasinya (memasang paket, build, migrasi, isi data, ganti kata sandi, antrean, menjaga mesin online) sudah dicoba dalam mode production di laptop Windows, dengan database terpisah. Bagian khusus Ubuntu (Nginx, PHP-FPM, systemd, cron, HTTPS, backup) **belum dicoba di server sungguhan**. Nama paketnya sudah dicocokkan dengan Ubuntu 24.04.

## Yang disiapkan dulu
- [ ] VPS dengan **Ubuntu 24.04 LTS**. Jangan versi lain: panduan ini memakai PHP 8.3, PostgreSQL 16, dan Python 3.12 bawaannya.
- [ ] Spesifikasi minimal: **2 vCPU, 2 GB RAM, 25 GB disk**. Lebih nyaman dengan 4 GB RAM.
- [ ] Domain atau subdomain, misalnya `jelantah.contoh.id`. HTTPS gratis membutuhkannya.
- [ ] Akses ke pengaturan DNS domain itu.
- [ ] Alamat email untuk pemberitahuan sertifikat HTTPS.
- [ ] Tiga kata sandi baru, minimal 12 karakter, untuk akun admin, operator, dan collector.
- [ ] Pengelola kata sandi untuk menyimpan isi `.env`.

**Di seluruh panduan ini, ganti `jelantah.contoh.id` dengan domain Anda.**

Tiap blok perintah diberi tanda:
- **[root]** dijalankan sebagai root, yaitu langsung setelah masuk ke server.
- **[jelantah]** dijalankan sebagai pengguna aplikasi. Masuk dengan `sudo -iu jelantah`, dan kembali ke root dengan `exit`.

---

## 1. Arahkan domain ke server
Di pengaturan DNS, buat catatan **A** dari `jelantah.contoh.id` ke alamat IP server. Lalu di laptop:

```bash
nslookup jelantah.contoh.id
```

**Hasil:** muncul alamat IP server Anda. Kadang perlu menunggu beberapa menit sampai beberapa jam.

## 2. Masuk dan perbarui server
Di laptop:

```bash
ssh root@ALAMAT_IP_SERVER
```

Kalau penyedia VPS memberi pengguna lain (misalnya `ubuntu`), masuk dengan nama itu, lalu ketik `sudo -i`.

**[root]**

```bash
apt update && apt upgrade -y
```

**Hasil:** selesai tanpa tulisan `E:`. Kalau diminta restart, ketik `reboot`, tunggu satu menit, lalu masuk lagi.

## 3. Firewall
**[root]** Urutannya penting: izinkan SSH dulu supaya Anda tidak terkunci dari server.

```bash
ufw allow OpenSSH
ufw allow 80/tcp
ufw allow 443/tcp
ufw --force enable
ufw status
```

**Hasil:** `Status: active`, dan yang diizinkan hanya OpenSSH, 80, dan 443. Kalau penyedia VPS punya firewall sendiri di panelnya, buka port 22, 80, dan 443 di sana juga.

## 4. Memori cadangan (swap)
Mencegah pemasangan berhenti karena RAM habis. **[root]**

```bash
fallocate -l 2G /swapfile
chmod 600 /swapfile
mkswap /swapfile
swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab
free -h
```

**Hasil:** baris `Swap` menunjukkan sekitar `2.0Gi`.

## 5. Pasang program yang dibutuhkan
**[root]**

```bash
apt install -y nginx git unzip curl composer \
  php8.3-fpm php8.3-cli php8.3-pgsql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl \
  postgresql postgresql-16-postgis-3 \
  python3-venv certbot python3-certbot-nginx

curl -fsSL https://deb.nodesource.com/setup_24.x | bash -
apt install -y nodejs
```

Periksa:

```bash
php -v | head -1; composer --version; node -v; python3 --version; psql --version; nginx -v
```

**Hasil:** PHP 8.3, Composer 2, Node v24, Python 3.12, PostgreSQL 16, dan nginx. Angka di belakangnya boleh berbeda. Composer mungkin memperingatkan soal root; abaikan.

## 6. Buat pengguna aplikasi
Aplikasi tidak dijalankan sebagai root. **[root]**

```bash
adduser --disabled-password --gecos "" jelantah
mkdir -p /srv/jelantahsync
chown jelantah:jelantah /srv/jelantahsync
```

**Hasil:** `id jelantah` menampilkan pengguna itu.

## 7. Database PostgreSQL + PostGIS
**[root]** Buat dulu kata sandi database, lalu simpan:

```bash
openssl rand -hex 24
```

Buat pengguna dan databasenya. Saat diminta, tempel kata sandi tadi dua kali (tidak terlihat saat ditempel, itu normal):

```bash
sudo -u postgres createuser --pwprompt jelantahsync
sudo -u postgres createdb -O jelantahsync jelantahsync
sudo -u postgres psql -d jelantahsync -c "CREATE EXTENSION postgis;"
```

Periksa:

```bash
psql -h 127.0.0.1 -U jelantahsync -d jelantahsync -c "SELECT postgis_version();"
```

**Hasil:** setelah mengetik kata sandi, muncul versi PostGIS, misalnya `3.4 USE_GEOS=1 ...`.

Pesan `could not change directory to "/root"` boleh diabaikan.

PostgreSQL bawaan Ubuntu hanya mendengarkan dari server itu sendiri. Jangan membuka port 5432.

## 8. Ambil kode
**[jelantah]** (masuk dengan `sudo -iu jelantah`)

```bash
git clone https://github.com/jahhaza/JelantahSync.git /srv/jelantahsync
cd /srv/jelantahsync/web
composer install --no-dev --optimize-autoloader
npm ci
npm run build
```

**Hasil:** Composer berakhir dengan `Generating optimized autoload files` dan daftar `DONE`. Perintah build berakhir dengan `✓ built in ...`.

## 9. Berkas `.env`
**[jelantah]**

```bash
cd /srv/jelantahsync/web
cp .env.example .env
chmod 600 .env
nano .env
```

Ubah baris berikut. Kalau barisnya belum ada, tambahkan. Baris lain biarkan seperti contohnya.

```ini
APP_NAME=JelantahSync
APP_ENV=production
APP_DEBUG=false
APP_URL=https://jelantah.contoh.id

LOG_LEVEL=warning

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=jelantahsync
DB_USERNAME=jelantahsync
DB_PASSWORD=kata-sandi-database-dari-langkah-7

SESSION_SECURE_COOKIE=true

ANALYTICS_URL=http://127.0.0.1:8100
```

Simpan di nano dengan `Ctrl+O`, Enter, lalu `Ctrl+X`.

| Variabel | Arti |
|---|---|
| `APP_ENV=production` | Mode server. **Harus diisi sebelum langkah 10**, karena di mode lain satu mesin memakai kunci uji yang tertulis di repo publik |
| `APP_DEBUG=false` | Error tidak menampilkan isi kode ke pengunjung. Jangan pernah `true` di server |
| `APP_KEY` | Kunci enkripsi, dibuat oleh perintah di bawah |
| `APP_URL` | Alamat situs, dengan `https://` dan tanpa garis miring di akhir |
| `DB_*` | Database dari langkah 7 |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | Biarkan `database` |
| `SESSION_SECURE_COOKIE=true` | Cookie login hanya dikirim lewat HTTPS |
| `ANALYTICS_URL` | Layanan analitik di server yang sama |
| `MAIL_MAILER=log` | Email tidak dikirim, jadi "Lupa kata sandi" tidak berfungsi. Ganti kata sandi dengan langkah 12 |
| `JS_POINTS_PER_KG`, `JS_HW_*` | Biarkan |

Buat `APP_KEY` satu kali saja:

```bash
php artisan key:generate --force
```

**Hasil:** `Application key set successfully.`

**Simpan salinan `.env` di pengelola kata sandi sekarang.** Kunci mesin di database dienkripsi dengan `APP_KEY`. Kalau `APP_KEY` hilang atau diganti, semua mesin gagal terhubung, dan backup database tidak menolong.

## 10. Isi database
**[jelantah]**

```bash
cd /srv/jelantahsync/web
php artisan migrate --seed --force
php artisan optimize
```

**Hasil:** semua migrasi `DONE`, lalu `Seed awal: 48 SWK, 48 device, ...`. Perintah kedua menampilkan `config`, `events`, `routes`, dan `views` dengan `DONE`.

Setiap kali `.env` diubah, jalankan lagi `php artisan optimize`. Tanpa itu, perubahannya tidak terbaca.

**Izin folder:** aplikasi web, antrean, dan jadwal semuanya berjalan sebagai pengguna `jelantah`, pemilik foldernya. Jadi tidak perlu `chmod 777`.

## 11. Layanan analitik dan antrean
### Pasang paket Python
**[jelantah]**

```bash
cd /srv/jelantahsync
python3 -m venv analytics/.venv
analytics/.venv/bin/pip install -r analytics/requirements.txt
python3 -m venv simulator/.venv
simulator/.venv/bin/pip install -r simulator/requirements.txt
```

**Hasil:** masing-masing berakhir dengan `Successfully installed ...`.

### Buat dua layanan yang hidup sendiri
**[root]** Alamat `127.0.0.1` membuat analitik hanya bisa diakses dari dalam server. Jangan diganti `0.0.0.0`, karena layanan ini tidak punya login.

```bash
cat > /etc/systemd/system/jelantah-analitik.service <<'UNIT'
[Unit]
Description=JelantahSync analitik
After=network-online.target
Wants=network-online.target

[Service]
User=jelantah
WorkingDirectory=/srv/jelantahsync/analytics
ExecStart=/srv/jelantahsync/analytics/.venv/bin/python -m uvicorn app.main:app --host 127.0.0.1 --port 8100
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
UNIT

cat > /etc/systemd/system/jelantah-antrean.service <<'UNIT'
[Unit]
Description=JelantahSync antrean
After=postgresql.service

[Service]
User=jelantah
WorkingDirectory=/srv/jelantahsync/web
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
UNIT

systemctl daemon-reload
systemctl enable --now jelantah-analitik jelantah-antrean
sleep 5
systemctl is-active jelantah-analitik jelantah-antrean
curl -s http://127.0.0.1:8100/health
```

**Hasil:** dua kali `active`, lalu `{"status":"ok"}`.

Buktikan bahwa analitik tidak terbuka ke publik. Jalankan **di laptop**:

```bash
curl -m 5 http://ALAMAT_IP_SERVER:8100/health
```

**Hasil:** gagal atau `timed out`. Itu yang benar.

## 12. Data simulasi dan kata sandi
Urutannya penting: **isi data dulu, baru ganti kata sandi.** Perintah isi data mengosongkan database dan mengembalikan kata sandi bawaan.

### Isi 7 hari data simulasi
**[jelantah]**

```bash
cd /srv/jelantahsync
simulator/.venv/bin/python tools/demo/isi_ulang.py --hapus-isi jelantahsync
```

**Hasil:** setelah sekitar 4-10 menit, muncul `48 mesin online, 2 rencana angkut.`

### Ganti kata sandi akun demo
Kata sandi bawaannya `password` dan tertulis di repo publik, jadi **wajib diganti sebelum situs dibuka** di langkah 13. **[jelantah]**

```bash
cd /srv/jelantahsync/web
for AKUN in admin operator collector; do
  read -rsp "Kata sandi baru untuk $AKUN (minimal 12 karakter): " SANDI; echo
  AKUN="$AKUN" SANDI="$SANDI" php artisan tinker --execute='
    if (strlen(getenv("SANDI")) < 12) { echo "DITOLAK: terlalu pendek"; return; }
    App\Models\User::where("email", getenv("AKUN")."@jelantahsync.test")->firstOrFail()->update(["password" => getenv("SANDI")]);
    echo "Kata sandi ".getenv("AKUN")." diganti";'
  echo
done
unset SANDI
```

**Hasil:** tiga kali `Kata sandi ... diganti`. Kalau ada yang `DITOLAK`, ulangi perintahnya.

Email untuk masuk tetap `admin@jelantahsync.test`, `operator@jelantahsync.test`, dan `collector@jelantahsync.test`.

## 13. Web server
**[root]** Pertama, PHP-FPM khusus aplikasi ini:

```bash
cat > /etc/php/8.3/fpm/pool.d/jelantahsync.conf <<'POOL'
[jelantahsync]
user = jelantah
group = jelantah
listen = /run/php/jelantahsync.sock
listen.owner = www-data
listen.group = www-data
pm = dynamic
pm.max_children = 10
pm.start_servers = 2
pm.min_spare_servers = 1
pm.max_spare_servers = 3
POOL
php-fpm8.3 -t && systemctl restart php8.3-fpm
```

**Hasil:** `configuration file ... test is successful`.

Lalu Nginx. **Ganti domain di baris `server_name`:**

```bash
cat > /etc/nginx/sites-available/jelantahsync <<'SITUS'
server {
    listen 80;
    listen [::]:80;
    server_name jelantah.contoh.id;
    root /srv/jelantahsync/web/public;
    index index.php;
    charset utf-8;
    client_max_body_size 2m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/jelantahsync.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ \.php$ { return 404; }
    location ~ /\.(?!well-known) { deny all; }
}
SITUS
ln -s /etc/nginx/sites-available/jelantahsync /etc/nginx/sites-enabled/
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
```

**Hasil:** `syntax is ok` dan `test is successful`.

## 14. HTTPS
**[root]** Ganti domain dan emailnya:

```bash
certbot --nginx -d jelantah.contoh.id -m email@anda.id --agree-tos --no-eff-email --redirect
certbot renew --dry-run
```

**Hasil:** `Successfully deployed certificate`, lalu `all simulated renewals succeeded`. Sertifikat diperpanjang otomatis.

Buka `https://jelantah.contoh.id` di browser dan masuk sebagai admin. Dashboard harus menampilkan 48 titik di peta dan penanda **SIMULASI**.

## 15. Jadwal otomatis
Ada dua tugas: jadwal aplikasi (deteksi mesin offline dan prediksi tiap jam), dan pengirim data simulasi supaya mesin tetap online. **[jelantah]**

```bash
( crontab -l 2>/dev/null; cat <<'CRON'
* * * * * cd /srv/jelantahsync/web && php artisan schedule:run >> /dev/null 2>&1
12 * * * * cd /srv/jelantahsync && flock -n /tmp/jaga_online.lock simulator/.venv/bin/python tools/demo/jaga_online.py >> /home/jelantah/jaga_online.log 2>&1
CRON
) | crontab -
crontab -l
```

Coba pengirimnya sekali sekarang:

```bash
cd /srv/jelantahsync && simulator/.venv/bin/python tools/demo/jaga_online.py
```

**Hasil:** `Selesai ...: N event, N event terkirim, N ack, 0 duplikat, 0 ditolak`, atau `Belum ada yang perlu dikirim.` kalau data terakhir baru saja masuk.

Yang perlu diketahui tentang `jaga_online.py`:
- **Tidak menghapus apa pun.** Rencana, tinjauan, dan kata sandi tetap.
- **Meneruskan dari data terakhir.** Kalau server mati, data yang hilang disusul paling banyak 7 hari.
- **Label SIMULASI tetap ada,** karena datanya masuk lewat mesin bersumber `simulator`. Jangan mengubah sumber mesin itu.
- **Mesin sungguhan tidak tersentuh.** Skrip hanya mengirim untuk mesin aktif bersumber `simulator`.
- **Untuk berhenti,** hapus baris itu lewat `crontab -e`. Enam jam kemudian mesin terbaca offline.

Kalau suatu saat ingin mulai dari data bersih, buat backup dulu (langkah 16), jalankan lagi `isi_ulang.py`, lalu **ganti lagi kata sandinya** (langkah 12).

## 16. Backup
**[root]** Backup tiap hari pukul 02.30 waktu server, disimpan 14 hari:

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
backup-jelantahsync
ls -lh /var/backups/jelantahsync
```

**Hasil:** satu berkas `.dump` dengan ukuran lebih dari 0.

Backup di server yang sama ikut hilang kalau servernya rusak. Unduh sesekali ke laptop:

```bash
scp "root@ALAMAT_IP_SERVER:/var/backups/jelantahsync/*.dump" .
```

### Uji backup tanpa menyentuh data asli
**[root]**

```bash
BERKAS=$(ls -t /var/backups/jelantahsync/*.dump | head -1)
sudo -u postgres createdb uji_backup
runuser -u postgres -- pg_restore -d uji_backup < "$BERKAS"
sudo -u postgres psql -d uji_backup -c "SELECT count(*) FROM devices;"
sudo -u postgres dropdb uji_backup
```

**Hasil:** angka 48.

### Memulihkan backup
**Menghapus isi database sekarang.** Buat backup baru dulu, lalu ganti `NAMA_BERKAS`. **[root]**

```bash
cd /srv/jelantahsync/web && sudo -u jelantah php artisan down
systemctl stop jelantah-antrean php8.3-fpm
sudo -u postgres dropdb --force jelantahsync
sudo -u postgres createdb -O jelantahsync jelantahsync
runuser -u postgres -- pg_restore -d jelantahsync < /var/backups/jelantahsync/NAMA_BERKAS.dump
systemctl start php8.3-fpm jelantah-antrean
sudo -u jelantah php artisan up
```

**Hasil:** situs terbuka dengan data lama. `APP_KEY` harus sama dengan saat backup dibuat.

## 17. Cara update
**[root]** Catat versi sekarang dan buat backup:

```bash
backup-jelantahsync
sudo -u jelantah git -C /srv/jelantahsync rev-parse --short HEAD
```

Simpan kode versi yang muncul. Lalu **[jelantah]**:

```bash
cd /srv/jelantahsync/web
php artisan down
git pull --ff-only
composer install --no-dev --optimize-autoloader
npm ci && npm run build
../analytics/.venv/bin/pip install -r ../analytics/requirements.txt
php artisan migrate --force
php artisan optimize
php artisan up
```

Dan **[root]**:

```bash
systemctl restart php8.3-fpm jelantah-antrean jelantah-analitik
```

**Hasil:** situs terbuka lagi. Selama proses, pengunjung melihat halaman pemeliharaan.

## 18. Cara rollback
Kembali ke versi yang Anda catat di langkah 17. **[jelantah]**

```bash
cd /srv/jelantahsync/web
php artisan down
git checkout KODE_VERSI_LAMA
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan optimize
php artisan up
```

Lalu **[root]** `systemctl restart php8.3-fpm jelantah-antrean jelantah-analitik`.

Kalau update tadi menjalankan migrasi baru, pulihkan juga backup sebelum update (langkah 16). Data yang masuk setelah backup itu hilang.

Untuk kembali ke versi terbaru: `git switch main`, lalu ulangi langkah 17.

---

## Pemeriksaan akhir
- [ ] `https://jelantah.contoh.id` terbuka dengan gembok, dan alamat `http://` pindah ke `https://`.
- [ ] Kata sandi `password` **ditolak** untuk ketiga akun, dan kata sandi baru diterima.
- [ ] Dashboard menampilkan 48 titik, 0 mesin offline, dan penanda SIMULASI.
- [ ] Tombol **Buat Rencana** menghasilkan rencana tanpa peringatan urutan cadangan.
- [ ] `https://jelantah.contoh.id/.env` menjawab 403 atau 404.
- [ ] Port 8100 dan 5432 tidak bisa dibuka dari laptop.
- [ ] Setelah `reboot`, situs hidup lagi sendiri dalam beberapa menit.
- [ ] Besoknya mesin masih online, dan ada backup baru.

## Kalau ada error
Tempat pertama untuk mencari penyebabnya:

```bash
tail -50 /srv/jelantahsync/web/storage/logs/laravel.log
tail -50 /var/log/nginx/error.log
journalctl -u jelantah-analitik -n 50 --no-pager
journalctl -u jelantah-antrean -n 50 --no-pager
tail -50 /home/jelantah/jaga_online.log
```

| Gejala | Penyebab yang sering | Solusi |
|---|---|---|
| 502 Bad Gateway | PHP-FPM mati | `php-fpm8.3 -t`, lalu `systemctl restart php8.3-fpm` |
| 500 Server Error | `.env` salah atau belum dibaca ulang | Lihat `laravel.log`, perbaiki `.env`, lalu `php artisan optimize` |
| 403 Forbidden di semua halaman | `root` Nginx salah | Harus berakhir dengan `/web/public` |
| 419 saat login | Membuka lewat `http://`, atau domain tidak sama dengan `APP_URL` | Buka lewat `https://` dan samakan `APP_URL` |
| Tampilan tanpa warna dan gaya | Build belum jalan | Ulangi `npm ci && npm run build` |
| `password authentication failed` | `DB_PASSWORD` tidak cocok | `sudo -u postgres psql -c "\password jelantahsync"`, samakan `.env`, lalu `php artisan optimize` |
| `permission denied to create extension "postgis"` | PostGIS belum dibuat di langkah 7 | Jalankan `CREATE EXTENSION` di langkah 7, lalu ulangi langkah 10 |
| `could not find driver` | `php8.3-pgsql` belum terpasang | `apt install php8.3-pgsql`, lalu restart PHP-FPM |
| `Permission denied` di `storage` | Ada perintah yang dijalankan sebagai root | `chown -R jelantah:jelantah /srv/jelantahsync` |
| `dubious ownership` saat git | Git dijalankan sebagai root | Jalankan sebagai `jelantah` |
| `Killed` saat npm atau pip | RAM habis | Pastikan swap aktif (langkah 4) |
| Certbot gagal | DNS belum mengarah ke server, atau port 80 tertutup | Ulangi langkah 1 dan 3, tunggu, lalu coba lagi |
| Semua mesin offline | Pengirim simulasi berhenti | Lihat `jaga_online.log`, lalu jalankan skripnya manual |
| Rencana memakai urutan cadangan | Analitik mati | `systemctl restart jelantah-analitik` |
| Prediksi tidak diperbarui | Antrean atau cron mati | `systemctl status jelantah-antrean`, lalu `crontab -l` |
| Peta tanpa gambar latar | OpenStreetMap tidak terjangkau dari browser | Titik mesin tetap tampil; coba jaringan lain |

## Batasan yang perlu diketahui
- **Semua data masih SIMULASI,** kecuali nama dan titik 48 SWK (dari peta). Mesin belum terpasang di SWK mana pun. Jangan menyebutnya data nyata.
- **Rute memakai server publik OSRM** (`router.project-osrm.org`). Kalau tidak terjangkau, jarak dihitung garis lurus.
- **Paket Python tidak dikunci versinya.** Kalau analitik bermasalah setelah update, itu yang pertama dicurigai.

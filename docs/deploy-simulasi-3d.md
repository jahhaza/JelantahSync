# Pasang web simulasi 3D alat RVM

Untuk pengelola server demo JelantahSync (Debian 13, nginx, Cloudflare Tunnel). Web ini dipasang di server yang sama, tetapi terpisah dari dashboard.

- **Isi:** halaman statis (HTML dan JavaScript). Tidak butuh database, PHP, `npm`, `.env`, atau proses build.
- **Alamat yang disarankan:** `https://simulasi-jelantahsync.dhiarharianto.work`. Boleh diganti, asal sama di semua langkah.
- **Kode:** folder `simulasi-3d/` di branch **`main`**. Branch `demo` tidak punya folder ini, jadi kodenya diambil ke folder baru.
- **Lama:** sekitar 10 menit. Dashboard tidak mati selama proses.

Panduan ini tidak bergantung pada [deploy-update-demo.md](deploy-update-demo.md). Urutan mengerjakannya bebas.

## 1. Ambil kode

Dari pengguna yang punya `sudo`:

```bash
sudo mkdir -p /srv/simulasi-rvm
sudo chown jelantah:jelantah /srv/simulasi-rvm
sudo -iu jelantah
git clone --filter=blob:none --sparse -b main https://github.com/jahhaza/JelantahSync.git /srv/simulasi-rvm
cd /srv/simulasi-rvm
git sparse-checkout set simulasi-3d
ls simulasi-3d
exit
```

**Hasil:** `alat.js  bagian.js  index.html  logika.js  logika.test.js  package.json  rvm.glb`. Perintah `exit` mengembalikan Anda ke pengguna ber-`sudo`.

## 2. Pasang di nginx

Pastikan port 8081 kosong:

```bash
sudo ss -ltnp | grep ':8081'
```

**Hasil:** tidak ada keluaran. Kalau terpakai, pilih port lain dan ganti `8081` di semua langkah berikutnya.

```bash
sudo tee /etc/nginx/sites-available/simulasi-rvm > /dev/null <<'SITUS'
server {
    listen 127.0.0.1:8081;
    server_name _;

    root /srv/simulasi-rvm/simulasi-3d;
    index index.html;
    charset utf-8;

    add_header Cache-Control "no-cache";
    add_header X-Content-Type-Options "nosniff";

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ /\. { deny all; }
}
SITUS

sudo ln -sf /etc/nginx/sites-available/simulasi-rvm /etc/nginx/sites-enabled/simulasi-rvm
sudo nginx -t && sudo systemctl reload nginx
```

**Hasil:** `syntax is ok` dan `test is successful`.

> **Jangan pindahkan situs ini ke port 80.** Cron `jaga_online` mengirim data ke `http://127.0.0.1` tanpa nama domain, jadi port 80 sebaiknya hanya berisi dashboard. Kalau tertukar, semua mesin di dashboard bisa terbaca offline.

Uji dari server:

```bash
curl -s http://127.0.0.1:8081/ | grep -o '<title>.*</title>'
curl -sI http://127.0.0.1:8081/alat.js | grep -i '^content-type'
```

**Hasil:** `<title>Simulasi alat RVM</title>`, lalu `Content-Type` yang memuat kata `javascript`.

## 3. Buka lewat Cloudflare Tunnel

Pakai tunnel yang sudah ada (`jelantahsync-demo`). Tidak perlu membuat tunnel baru.

1. Buka **one.dash.cloudflare.com → Networks → Tunnels**, lalu pilih `jelantahsync-demo`.
2. Buka tab **Public Hostname** (di tampilan baru bisa bernama **Published application routes**), lalu tambahkan satu:
   - Subdomain: `simulasi-jelantahsync`
   - Domain: `dhiarharianto.work`
   - Service type: `HTTP`
   - URL: `127.0.0.1:8081`
3. Simpan. DNS dibuat otomatis.

Jangan mengubah hostname `demo-jelantahsync` yang sudah ada.

## 4. Periksa

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://simulasi-jelantahsync.dhiarharianto.work/
curl -s -o /dev/null -w '%{http_code}\n' https://demo-jelantahsync.dhiarharianto.work/up
```

**Hasil:** `200` dan `200`. Baris kedua memastikan dashboard tetap hidup.

Lalu buka alamat simulasi di laptop dan di HP:

- [ ] Model 3D mesin muncul dan bisa diputar.
- [ ] Satu setoran bisa dijalankan dari awal sampai poinnya tampil.

Kalau cocok, kirim alamatnya ke tim. Selesai.

## Memperbarui nanti

```bash
sudo -iu jelantah
cd /srv/simulasi-rvm
git pull --ff-only origin main
```

Tidak perlu build atau memuat ulang nginx. Cukup muat ulang halamannya di browser.

## Kalau ada masalah

| Gejala | Solusi |
|---|---|
| Teks muncul, model 3D kosong | Browser pengunjung harus bisa membuka `cdn.jsdelivr.net`, karena Three.js diambil dari sana. Coba jaringan lain, lalu lihat pesan di Console browser |
| 403 Forbidden | Nginx tidak bisa membaca folder. Cek dengan `namei -l /srv/simulasi-rvm/simulasi-3d/index.html`, tiap folder harus punya izin `x` untuk "others" |
| 404 di alamat simulasi | Cek `root` di berkas nginx, dan pastikan `ls /srv/simulasi-rvm/simulasi-3d` menampilkan `index.html` |
| 502 dari Cloudflare | Nginx mati atau port tidak cocok. Cek `systemctl status nginx` dan URL di Public Hostname |
| Masih tampil versi lama setelah update | Muat ulang paksa dengan Ctrl+Shift+R |

## Mencopot

Hapus hostname `simulasi-jelantahsync` di Cloudflare, lalu:

```bash
sudo rm /etc/nginx/sites-enabled/simulasi-rvm
sudo nginx -t && sudo systemctl reload nginx
```

Dashboard tidak terpengaruh.

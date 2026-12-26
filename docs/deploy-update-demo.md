# Update server demo JelantahSync

Untuk pengelola `https://demo-jelantahsync.dhiarharianto.work`. Server sudah terpasang, ini hanya memperbarui kodenya.

- **Isi update:** nama dan lokasi SWK asli, tampilan HP baru, label dan tulisan dibersihkan, dan tangki mesin menjadi 60 L.
- **Target:** commit terbaru di branch `demo`.
- **Tidak berubah:** `.env`, paket Composer, nginx, dan cron.
- **Perlu akses `sudo`** untuk memulai ulang dua layanan di langkah 4.
- **Lama:** sekitar 10–20 menit. Situs bisa error sebentar.

**Seluruh isi database demo akan dihapus dan diisi ulang di langkah 5**, sama seperti reset otomatis pukul 03.30 WIB. Semua orang harus login lagi.

**Waktu mulai:** kapan saja, asal langkah 5 tidak berjalan bersamaan dengan cron. Mulai langkah 5 antara menit ke-15 dan ke-45, dan hindari pukul 03.00–04.00 WIB.

## 1. Cek keadaan sekarang

```bash
sudo -iu jelantah
cd /srv/jelantahsync
git status --short
git rev-parse --short HEAD
```

**Hasil:** `git status` kosong. **Catat kode commit** yang muncul, dipakai kalau perlu kembali ke versi lama.

Kalau `git status` menampilkan berkas berawalan `M`, berarti ada yang pernah diubah langsung di server. Berhenti dulu dan kabari tim, supaya perubahan itu tidak hilang.

## 2. Ambil kode terbaru

```bash
git checkout demo
git pull --ff-only origin demo
git log --oneline -1
grep -c "Placeholder" docs/data/swk.csv
grep -E "capacity_l|height_cm" web/config/jelantahsync.php
```

**Hasil:** satu baris commit, angka `0`, lalu `'capacity_l' => 60` dan `'height_cm' => 30`.

## 3. Bangun ulang tampilan

```bash
cd /srv/jelantahsync/web
npm ci
npm run build
php artisan optimize
```

**Hasil:** `✓ built in ...`, lalu `config`, `events`, `routes`, dan `views` bertuliskan `DONE`.

Langkah ini wajib. Tanpa itu, tampilan HP berantakan karena CSS-nya masih yang lama.

## 4. Mulai ulang layanan

Layanan analitik dan antrean masih memegang kode lama sampai dimulai ulang.

```bash
exit
sudo systemctl restart jelantah-analitik jelantah-antrean
systemctl is-active jelantah-analitik jelantah-antrean
```

**Hasil:** dua baris `active`. Perintah `exit` mengembalikan Anda ke pengguna ber-`sudo`.

## 5. Isi ulang data demo

```bash
sudo -iu jelantah
cd /srv/jelantahsync
flock -n /tmp/reset_publik.lock tools/demo/reset_publik.sh
```

**Hasil:** `Kata sandi demo diset.`, lalu baris yang diawali tanggal dan `Selesai.`

Jangan tutup terminal sebelum selesai. Kalau perintahnya langsung berhenti tanpa pesan apa pun, reset lain sedang berjalan. Tunggu 15 menit, lalu ulangi.

Nama SWK asli dan tangki 60 L baru muncul setelah langkah ini. Sandi akun demo kembali ke yang tertulis di `tools/demo/reset_publik.sh`.

## 6. Periksa

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://demo-jelantahsync.dhiarharianto.work/up
curl -s https://demo-jelantahsync.dhiarharianto.work/login | grep -o 'app-[^"]*\.css' | sort -u
```

**Hasil:** `200`, lalu nama berkas CSS yang **bukan** `app-BimCVnR_.css` (itu versi lama).

Lalu buka situsnya dan login sebagai admin:

- [ ] Dashboard menampilkan 48 titik di peta, tanpa label atau tombol SIMULASI.
- [ ] Data master → SWK: baris pertama **SWK Dukuh Menanggal**, bukan "SWK Placeholder 01".
- [ ] Buka salah satu mesin: volume tertulis dari **60 L**, bukan 40 L.
- [ ] Rencana Angkut: tidak ada catatan "contoh data demo".
- [ ] Di HP: logo di bilah atas terus bergerak, dan filter tersembunyi di balik satu tombol.

Kalau semua cocok, kabari tim. Selesai.

## Kalau ada masalah

| Gejala | Solusi |
|---|---|
| `git pull` menolak (`Not possible to fast-forward`) | Jangan dipaksa. Kirim hasil `git status` dan `git log --oneline -3` ke tim |
| `dubious ownership` | Git dijalankan sebagai root. Ulangi dari `sudo -iu jelantah` |
| `npm` berhenti dengan `Killed` | RAM habis. Buat swap sementara 1 GB di `/srv`, bukan di `/` ([deploy-demo.md](deploy-demo.md) bagian 1), lalu ulangi langkah 3 |
| Halaman tanpa warna, atau tampilan HP berantakan | Ulangi langkah 3, lalu muat ulang paksa dengan Ctrl+Shift+R |
| `Dibatalkan: layanan analitik 8100 tidak menjawab` | Dari pengguna ber-sudo: `sudo systemctl restart jelantah-analitik`, lalu ulangi langkah 5 |
| `Port 8013 sedang dipakai program lain` | Cek dengan `ss -ltnp \| grep 8013`, hentikan sisa prosesnya, lalu ulangi langkah 5 |
| `Data belum lengkap` atau langkah 5 berhenti di tengah | Ulangi langkah 5. Aman diulang karena mulai dari awal lagi |
| Error 500 | `tail -50 /srv/jelantahsync/web/storage/logs/laravel.log`, kirim ke tim. Sensor dulu kalau ada sandi atau kunci |

## Kembali ke versi lama

Ganti `KODE` dengan commit yang dicatat di langkah 1:

```bash
cd /srv/jelantahsync
git checkout KODE
cd web
npm ci
npm run build
php artisan optimize
```

Setelah itu jalankan langkah 4 dan 5 lagi supaya datanya ikut versi lama. Untuk mencoba update lagi, mulai dari langkah 2.

---

Panduan pemasangan lengkap dari nol ada di [deploy-demo.md](deploy-demo.md).

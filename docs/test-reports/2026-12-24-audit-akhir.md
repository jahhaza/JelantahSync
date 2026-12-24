# Audit akhir JelantahSync, 24 Desember 2026

Branch `redesign-ui`, titik awal tag `sebelum-audit` (`386830d`). Instruksinya di `docs/instruksi-audit.md`.

## Ringkasan

_(diisi setelah perbaikan selesai)_

## 1. Temuan

Status ditulis per temuan. "Usulan" berarti tidak saya ubah karena menyentuh hal yang dilarang di instruksi (aturan anomali, protokol, hak akses, `.env`, atau fitur baru).

### Kritis

| # | Temuan | Cara mengulang | Status |
|---|---|---|---|
| K1 | **Bukti T-03 untuk "pengambilan liar" tidak sah.** Simulator membuat tangki lebih penuh, bukan lebih kosong, dan anomali yang muncul berasal dari pengangkutan sah. Rincian di bagian 5. | Hitung ulang aturan `LEVEL_DROP_NO_DRAIN` dengan `>=` pada waktu drain: 48 anomali menjadi 0 | Usulan |
| K2 | **Satu data mesin yang nilainya di luar batas kolom membuat sync gagal terus.** Server menjawab 500, mesin mengirim ulang batch yang sama, dan antreannya macet. | 11 dari 19 nilai ekstrem menghasilkan 500, misalnya `volume_ml` 1e12, `density` 1000, `fw` 200 huruf | Akan diperbaiki |
| K3 | **Satu pengangkutan bisa masuk beberapa batch.** | Tiga proses "Buat batch" serentak: 1.490 pengangkutan masuk 3 batch sekaligus | Akan diperbaiki |
| K4 | **Konfirmasi manual yang terkirim ganda tercatat ganda,** sehingga liter terjual ikut membesar. Di browser, ketukan ganda biasa sudah tertahan; masalahnya muncul dari dua tab, dua HP, atau kiriman ulang. | Tiga proses serentak pada titik yang sama: 3 pengangkutan | Akan diperbaiki |

### Sedang

| # | Temuan | Cara mengulang | Status |
|---|---|---|---|
| S1 | Alamat dengan ID bukan angka menghasilkan 500, bukan 404 | `/devices/abc`, `/batches/abc`, dan 8 alamat lain | Akan diperbaiki |
| S2 | Unduhan CSV dengan filter tidak sah menghasilkan 500 | `/exports/deposits?from=ngawur`, `?month=2026-13`, `?status[]=x` | Akan diperbaiki |
| S3 | Isian form yang terlalu besar menghasilkan 500 | Kapasitas tangki 1e12, stand aktif 99999999999, harga 1e15 | Akan diperbaiki |
| S4 | Tinggi tangki 0 dan jam buka "ngawur" diterima, padahal merusak hitungan isi dan deteksi offline | Form mesin dan form SWK | Akan diperbaiki |
| S5 | Batch kosong (0 L) bisa dibuat | Buat batch dua kali berturut-turut | Akan diperbaiki |
| S6 | Dashboard menjalankan 159 query per muat, 142 di antaranya berulang | `RoutePlanService::candidates()`, dua query per mesin | Akan diperbaiki |
| S7 | Minggu pada Metrik SWK salah untuk anomali yang dibuat Senin 00.00–06.59 WIB | Anomali 20 Des 18.00 UTC (Senin 01.00 WIB) masuk minggu sebelumnya. Data demo saat ini tidak terdampak | Akan diperbaiki |
| S8 | Rencana angkut dan titiknya disimpan tanpa transaksi, jadi kegagalan di tengah meninggalkan rencana setengah jadi | Baca `RoutePlanService::plan()` | Akan diperbaiki |
| S9 | Tidak ada header keamanan (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`) | `curl -I` halaman mana pun | Akan diperbaiki |
| S10 | Kiriman bertanda tangan salah tidak dibatasi jumlahnya dan selalu menambah baris `device_auth_failures` | Kirim payload palsu berulang | Usulan (protokol) |
| S11 | `sold_l` di tabel dan CSV Laporan Bulanan memakai volume pengangkutan, jadi bisa melebihi liter terkumpul | Jual semua pengangkutan di salinan | Usulan (hitungan) |

### Ringan

| # | Temuan | Status |
|---|---|---|
| R1 | 12 kolom relasi belum punya indeks | Akan diperbaiki |
| R2 | Rentang tanggal tidak sah di Audit Log dan Log Sync menghasilkan 500 (hanya lewat permintaan yang direkayasa) | Akan diperbaiki |
| R3 | 18 pengangkutan demo bervolume 0 L (tangki kosong saat dikuras) | Data simulasi, dibiarkan |
| R4 | Semua peran bisa melihat detail semua rencana angkut hari itu (`RoutePolicy::view`) | Usulan (hak akses) |
| R5 | Mesin dengan jam rusak dan `ts` jauh di masa depan tetap diterima | Usulan (protokol) |
| R6 | Tautan judul di kartu Anomali tingginya 22 px di HP. Baris kartunya sendiri bisa diketuk | Halaman acuan, tidak diubah |

## 2. Back end

| Uji | Hasil 24 Des | Pembanding 23 Des |
|---|---|---|
| Tes otomatis sebelum perbaikan | Web 230 tes: 228 lulus, 2 dilewati. Analitik 12 lulus, 4 dilewati. Simulator 26 lulus | - |
| T-01 sync, 48 mesin x 14 hari | 53.233 event terkirim dan diterima, 0 duplikat, 0 ditolak, 0 tersisa di antrean | 53.233, 0, 0 |
| T-02 integritas | 200 dari 200 payload palsu ditolak | 200 dari 200 |
| T-03 kecurangan | Skrip melaporkan 5 dari 5 jenis, **tetapi lihat K1** | 5 dari 5 |
| T-04 rute | Hemat rata-rata 53,12% (44,42–58,89%) dengan lokasi SWK yang masih acak | 53,00% |
| T-05 prediksi | Meleset rata-rata 11,89 jam, median 2,96 jam, untuk mencapai isi 70% | Sama |
| T-06 hak akses | 45 pemeriksaan, 0 gagal | Sama |
| T-07 performa | 48 marker tampil dalam 0,73–0,75 detik. Ingest 50 event median 253 ms, maksimum 302 ms | 0,54–0,58 detik, 264 ms |
| T-08 Wokwi | **Tidak bisa dijalankan** | - |
| T-09 rekomendasi | 100% cocok dengan query langsung | Sama |

**T-08** membutuhkan firmware ESP32 (belum ada di repo), server yang bisa diakses dari internet atau tunnel, satu mesin terdaftar dengan sumber `wokwi`, dan rekaman layar sebagai bukti.

**Device API,** 44 cek kotak hitam. Yang lulus: HMAC, payload diubah satu byte, kunci mesin lain, protokol salah, mesin tak dikenal (404) dan nonaktif (403), 51 event (413), kiriman ulang, enam kiriman serentak, celah nomor urut terbuka dan tertutup sendiri, serta batas 60 kiriman per menit (429). Yang gagal: 11 nilai ekstrem (K2).

**Hak akses:** semua alamat langsung, aksi Livewire, dan empat unduhan CSV diuji untuk admin, operator, collector, dan tamu. Operator hanya menerima data 5 SWK miliknya. Tidak ada yang bocor.

**Keamanan:** `/security-review` dijalankan dan seluruh perubahan backend di branch ini dibaca satu per satu, tanpa subagen. Tidak ada celah tingkat tinggi atau sedang yang bisa dieksploitasi. Rincian yang diperiksa:
- XSS: teks jahat di 20 halaman tidak pernah tampil mentah.
- SQL: semua query mentah memakai parameter atau nama kolom tetap.
- CSV injection: sel yang diawali `=`, `+`, `-`, atau `@` sudah diberi tanda kutip.
- Secret: tidak ada `.env`, kunci, atau backup di git.
- `APP_DEBUG` bernilai `true` di `.env` lokal. **Wajib `false` di server publik.**

**Keandalan:** database kosong tidak menimbulkan error di 15 halaman untuk 3 peran. Saat analitik mati, rencana angkut memakai urutan cadangan disertai peringatan.

**Kebenaran angka:** 14 angka dicocokkan dengan query langsung dan semuanya sama, termasuk 7.382,6 L, 193 anomali, 28 mesin perlu diangkut, 570 dari 8.784 setoran ditolak, dan Rp 44.295.469.

## 3. Database dan performa

**Integritas:** 22 pemeriksaan data yatim, ganda, dan saldo poin. 21 bernilai 0; satu-satunya temuan adalah R3.


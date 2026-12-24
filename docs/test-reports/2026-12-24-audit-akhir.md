# Audit akhir JelantahSync, 24 Desember 2026

Branch `redesign-ui`, titik awal tag `sebelum-audit` (`386830d`). Instruksinya di `docs/instruksi-audit.md`.

> **Dikoreksi 25 Desember 2026.** Temuan K1 sudah diperbaiki, dan angka T-01, T-03, T-04, serta T-05 di laporan ini **tidak berlaku lagi**. Angka barunya ada di `docs/test-reports/2026-12-25-uji-pengambilan-liar.md`. Angka lama yang dibiarkan sebagai catatan diberi tanda ~~coret~~.

## Ringkasan

Aplikasi layak dipakai untuk demo. Tidak ada kebocoran hak akses, dan angka di layar sama dengan database. Keempat temuan kritis dan 9 dari 11 temuan sedang sudah diperbaiki.

- **Yang paling perlu perhatian (K1):** klaim "5 dari 5 jenis kecurangan terdeteksi" tidak boleh dipakai di proposal untuk pengambilan liar. Buktinya tidak sah: 48 anomali "level turun tanpa pengurasan" di data demo adalah alarm palsu. Sudah diperbaiki 25 Desember. Dari pengambilan liar yang melewati ambang 15%, 64 dari 68 (94,1%) kini tertangkap tanpa salah deteksi.
- **Perpindahan halaman lambat:** penyebab utamanya server lokal membuka koneksi database baru di tiap permintaan. Setelah diperbaiki, pindah menu rata-rata turun dari 307 menjadi 219 ms, dan dashboard dari 518 menjadi 314 ms.
- **Tes otomatis web:** 248 tes, 246 lulus, 2 dilewati. Sebelumnya 230 tes, 228 lulus.
- **PRD:** 37 dari 41 FR P0 sudah penuh, 4 sebagian. Untuk P1, 6 dari 11 sudah dan 5 belum.
- **T-08 (Wokwi) belum bisa dijalankan** karena firmware-nya belum ada.

## 1. Temuan

Status ditulis per temuan. "Usulan" berarti tidak saya ubah karena menyentuh hal yang dilarang di instruksi (aturan anomali, protokol, hak akses, `.env`, atau fitur baru).

### Kritis

| # | Temuan | Cara mengulang | Status |
|---|---|---|---|
| K1 | **Bukti T-03 untuk "pengambilan liar" tidak sah.** Simulator membuat tangki lebih penuh, bukan lebih kosong, dan anomali yang muncul berasal dari pengangkutan sah. Rincian di bagian 5. | Hitung ulang aturan `LEVEL_DROP_NO_DRAIN` dengan `>=` pada waktu drain: 48 anomali menjadi 0 | **Diperbaiki** 25 Des, dengan urutan `seq`, bukan `>=` |
| K2 | **Satu data mesin yang nilainya di luar batas kolom membuat sync gagal terus.** Server menjawab 500, mesin mengirim ulang batch yang sama, dan antreannya macet. | 11 dari 19 nilai ekstrem menghasilkan 500, misalnya `volume_ml` 1e12, `density` 1000, `fw` 200 huruf | **Diperbaiki** |
| K3 | **Satu pengangkutan bisa masuk beberapa batch.** | Tiga proses "Buat batch" serentak: 1.490 pengangkutan masuk 3 batch sekaligus | **Diperbaiki** |
| K4 | **Konfirmasi manual yang terkirim ganda tercatat ganda,** sehingga liter terjual ikut membesar. Di browser, ketukan ganda biasa sudah tertahan; masalahnya muncul dari dua tab, dua HP, atau kiriman ulang. | Tiga proses serentak pada titik yang sama: 3 pengangkutan | **Diperbaiki** |

### Sedang

| # | Temuan | Cara mengulang | Status |
|---|---|---|---|
| S1 | Alamat dengan ID bukan angka menghasilkan 500, bukan 404 | `/devices/abc`, `/batches/abc`, dan 8 alamat lain | **Diperbaiki** |
| S2 | Unduhan CSV dengan filter tidak sah menghasilkan 500 | `/exports/deposits?from=ngawur`, `?month=2026-13`, `?status[]=x` | **Diperbaiki** |
| S3 | Isian form yang terlalu besar menghasilkan 500 | Kapasitas tangki 1e12, stand aktif 99999999999, harga 1e15 | **Diperbaiki** |
| S4 | Tinggi tangki 0 dan jam buka "ngawur" diterima, padahal merusak hitungan isi dan deteksi offline | Form mesin dan form SWK | **Diperbaiki** |
| S5 | Batch kosong (0 L) bisa dibuat | Buat batch dua kali berturut-turut | **Diperbaiki** |
| S6 | Dashboard menjalankan 159 query per muat, 142 di antaranya berulang | `RoutePlanService::candidates()`, dua query per mesin | **Diperbaiki** |
| S7 | Minggu pada Metrik SWK salah untuk anomali yang dibuat Senin 00.00–06.59 WIB | Anomali 20 Des 18.00 UTC (Senin 01.00 WIB) masuk minggu sebelumnya. Data demo saat ini tidak terdampak | **Diperbaiki** |
| S8 | Rencana angkut dan titiknya disimpan tanpa transaksi, jadi kegagalan di tengah meninggalkan rencana setengah jadi | Baca `RoutePlanService::plan()` | **Diperbaiki** |
| S9 | Tidak ada header keamanan (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`) | `curl -I` halaman mana pun | **Diperbaiki** |
| S10 | Kiriman bertanda tangan salah tidak dibatasi jumlahnya dan selalu menambah baris `device_auth_failures` | Kirim payload palsu berulang | Usulan (protokol) |
| S11 | `sold_l` di tabel dan CSV Laporan Bulanan memakai volume pengangkutan, jadi bisa melebihi liter terkumpul | Jual semua pengangkutan di salinan | Usulan (hitungan) |

### Ringan

| # | Temuan | Status |
|---|---|---|
| R1 | 13 kolom relasi belum punya indeks | **Diperbaiki** |
| R2 | Rentang tanggal tidak sah di Audit Log dan Log Sync menghasilkan 500 (hanya lewat permintaan yang direkayasa) | **Diperbaiki** |
| R3 | 18 pengangkutan demo bervolume 0 L (tangki kosong saat dikuras) | Data simulasi, dibiarkan |
| R4 | Semua peran bisa melihat detail semua rencana angkut hari itu (`RoutePolicy::view`) | Usulan (hak akses) |
| R5 | Mesin dengan jam rusak dan `ts` jauh di masa depan tetap diterima | Usulan (protokol) |
| R6 | Tautan judul di kartu Anomali tingginya 22 px di HP. Baris kartunya sendiri bisa diketuk | Halaman acuan, tidak diubah |

## 2. Back end

| Uji | Hasil 24 Des | Pembanding 23 Des |
|---|---|---|
| Tes otomatis sebelum perbaikan | Web 230 tes: 228 lulus, 2 dilewati. Analitik 12 lulus, 4 dilewati. Simulator 26 lulus | - |
| T-01 sync, 48 mesin x 14 hari | ~~53.233 event terkirim dan diterima, 0 duplikat, 0 ditolak~~ Tidak berlaku, sekarang 48.570 event dengan hasil yang sama bersihnya | ~~53.233, 0, 0~~ |
| T-02 integritas | 200 dari 200 payload palsu ditolak | 200 dari 200 |
| T-03 kecurangan | ~~5 dari 5 jenis~~ Tidak berlaku, lihat K1 | ~~5 dari 5~~ |
| T-04 rute | ~~Hemat rata-rata 53,12%~~ Tidak berlaku, sekarang 41,07% dengan lokasi SWK yang masih acak | ~~53,00%~~ |
| T-05 prediksi | ~~Meleset rata-rata 11,89 jam, median 2,96 jam~~ Tidak berlaku, sekarang rata-rata 17,66 jam, median 4,58 jam, untuk mencapai isi 70% | ~~Sama~~ |
| T-06 hak akses | 45 pemeriksaan, 0 gagal | Sama |
| T-07 performa | 48 marker tampil dalam 0,73–0,75 detik. Ingest 50 event median 253 ms, maksimum 302 ms | 0,54–0,58 detik, 264 ms |
| T-08 Wokwi | **Tidak bisa dijalankan** | - |
| T-09 rekomendasi | 100% cocok dengan query langsung | Sama |

**T-08** membutuhkan firmware ESP32 (belum ada di repo), server yang bisa diakses dari internet atau tunnel, satu mesin terdaftar dengan sumber `wokwi`, dan rekaman layar sebagai bukti.

**Device API,** 44 cek kotak hitam. Yang lulus: HMAC, payload diubah satu byte, kunci mesin lain, protokol salah, mesin tak dikenal (404) dan nonaktif (403), 51 event (413), kiriman ulang, enam kiriman serentak, celah nomor urut terbuka dan tertutup sendiri, serta batas 60 kiriman per menit (429). Yang gagal: 11 nilai ekstrem (K2). **Setelah perbaikan: 44 dari 44 lulus.**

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

**Setelah perbaikan, uji berikut diulang:** T-02 200/200 ditolak, T-06 45 pemeriksaan dan 0 gagal, T-07 marker 0,51-0,60 detik di server demo dan ingest median 198 ms, T-09 100% cocok. T-01, T-03, T-04, dan T-05 baru diulang 25 Desember.

### Kenapa pindah halaman terasa lambat

| Bagian | Waktu | Kesimpulan |
|---|---|---|
| Query database per halaman | 2-19 ms, kecuali dashboard 113 ms dan laporan 104 ms | Bukan penyebab utama |
| Membuka koneksi PostgreSQL di Windows | Sekitar 40 ms untuk menyambung, total 80-100 ms per permintaan | **Penyebab utama** |
| Kerangka aplikasi tanpa database | 17 ms | Wajar |
| Tampil di browser setelah data diterima | Sekitar 50-150 ms | Wajar |

Aset sudah di-build dan disajikan dari server sendiri. `APP_DEBUG=true` di `.env` lokal menambah sekitar 340 KB berkas skrip. Server lokal hanya melayani satu permintaan pada satu waktu, jadi halaman tetap melambat kalau laptop sibuk atau memorinya hampir habis.

Diukur di server demo (8003) saat tidak ada proses lain, median 3 kali, dalam milidetik:

| Halaman | Server sebelum | Server sesudah | Pindah menu sebelum | Pindah menu sesudah |
|---|---|---|---|---|
| Dashboard | 474 | 274 | 518 | 314 |
| Mesin | 332 | 202 | 400 | 324 |
| Detail mesin | 247 | 164 | 290 | 202 |
| Anomali | 294 | 209 | 387 | 278 |
| Laporan Bulanan | 313 | 219 | 373 | 307 |
| Pedagang | 216 | 143 | 315 | 229 |
| SWK | 211 | 140 | 276 | 212 |
| Kartu | 227 | 138 | 290 | 214 |
| Rencana Angkut | 195 | 118 | 245 | 177 |
| Batch | 181 | 111 | 221 | 149 |
| Metrik SWK | 216 | 140 | 278 | 198 |
| Rekomendasi Kebijakan | 149 | 95 | 207 | 139 |
| Offtaker | 190 | 108 | 275 | 168 |
| Audit Log | 182 | 104 | 217 | 158 |

Jumlah query dashboard turun dari 159 menjadi 16. Target PRD (peta 48 mesin paling lama 2 detik) terpenuhi.

### Perubahan database

Satu migrasi baru, `2026_12_24_000400_audit_indexes_and_wib_week`. Sudah diuji naik, turun, lalu naik lagi di salinan, kemudian dijalankan di database demo. Tidak ada data yang berubah.
- Satu pengangkutan hanya boleh ada di satu batch (indeks unik).
- 12 indeks untuk kolom relasi lainnya.
- View `swk_metrics_weekly` menghitung minggu anomali menurut WIB.

Kalau database lain sudah terlanjur berisi pengangkutan ganda di batch, migrasi ini berhenti dengan pesan error dan tidak mengubah apa-apa.

## 4. Front end dan tampilan HP

- **Semua halaman admin, operator, collector, dan tamu** dibuka di 360, 390, 768, dan 1366 px: tidak ada geser ke samping, sisa bahasa Inggris, request gagal, atau error console, selain halaman 404 yang memang disengaja.
- **Semua kendali daftar** (urutan, dropdown, pencarian, hapus filter, halaman berikutnya, menu titik tiga, unduhan) dicoba sebagai admin di 1366 dan 360 px serta operator di 390 px. Di 1366 px, 15 cek otomatis gagal karena skrip tidak menunggu cukup lama. Lima kolom dan dua halaman dropdown dari cek itu saya ulang dengan jeda, dan semuanya bekerja.
- **Alur collector di 360 px** dari login sampai konfirmasi: lulus. Ketukan ganda mencatat satu pengangkutan, dan semua tombol minimal 44 px.
- **Isi tangki:** 48 dari 48 mesin memakai persentase yang sama dengan database.
- **"Anomali" di tab Rekomendasi** terbaca benar pada zoom 100%. **Garis kuning** di judul dan tab tidak ditemukan di halaman mana pun. **Sidebar:** 16 cek lulus; kehalusannya sudah disetujui pemilik sebelumnya.
- **Teks sangat panjang** (nama 250 huruf) di 15 halaman tidak merusak tata letak. **Server gagal** saat aksi menampilkan pesan berbahasa Indonesia.
- **Keyboard:** 26 kali Tab di halaman Mesin, fokus selalu terlihat.

Skor `/impeccable audit`: aksesibilitas 3, performa 3, tema 4, responsif 4, konsistensi 4. Total **18 dari 20**; pada Tahap 0 nilainya 13. Pendeteksi otomatisnya tidak menemukan masalah. Skor ini penilaian saya sendiri, bukan hasil alat ukur.

## 5. Kenapa ke-48 mesin punya anomali tinggi

Keadaan sebelum perbaikan 25 Desember. Butir 1 dan 2 sudah diperbaiki, butir 3 belum.

| Jenis anomali tinggi | Mesin |
|---|---|
| Level turun tanpa pengurasan | 48 |
| Setoran bercampur air berulang | 47 |
| Autentikasi perangkat gagal | 10 |

1. **Level turun tanpa pengurasan: alarm palsu.** Saat mesin dikuras, data pengurasan dan data level tercatat pada menit yang sama. Aturannya hanya mencari pengurasan yang terjadi *sesudah* data level sebelumnya, sehingga pengurasan sah pada waktu yang persis sama terlewat. Dari 763 penurunan level di data demo, 178 dianggap mencurigakan. Kalau waktu yang sama ikut dihitung, hasilnya 0.
2. **Simulator membuat pengambilan liar terbalik.** `level_cm` adalah jarak sensor ke permukaan minyak. Skenario `wild_take` mengurangi angka itu, sehingga tangki justru lebih penuh. Dalam 100 percobaan, 100 kali tangki lebih penuh.
3. **Setoran bercampur air** muncul karena simulator membuat sekitar 5% setoran berair, dan tiap mesin hanya punya satu pedagang. Tiga penolakan dalam 7 hari jadi mudah tercapai. Aturannya bekerja sesuai PRD, tetapi data simulasinya terlalu padat.

**Perbaikan 25 Desember:** pengurasan dicari menurut nomor urut kejadian (`seq`), bukan jam. Usulan awal di laporan ini, yaitu mengubah `>` menjadi `>=`, ternyata kurang tepat karena masih bisa menunjuk kejadian yang salah. Arah `wild_take` juga dibalik. Hampir semua mesin masih punya anomali tinggi dari setoran bercampur air, kecuali kepadatan data simulasinya diturunkan.

## 6. Kesesuaian PRD

| FR | Prioritas | Status | Bukti atau kekurangan |
|---|---|---|---|
| 01, 02 | P0 | Sudah | T-06, 45 pemeriksaan |
| 10, 12, 13, 14, 15 | P0 | Sudah | Form SWK, mesin, kunci HMAC, pedagang, kartu |
| 11 | P0 | **Sebagian** | 48 SWK termuat, tetapi nama dan koordinatnya masih ASUMSI |
| 20-26 | P0 | Sudah | 44 cek Device API, T-01, T-02. Perintah ke mesin selalu kosong (HW-03) |
| 30-33 | P0 | Sudah | Dashboard, T-07 |
| 40 | P0 | **Sebagian** | Grafik 7 hari ada. Daftar setoran terbaru dan riwayat pengangkutan tidak ada di detail mesin |
| 41 | P0 | **Sebagian** | Prediksi tampil, tetapi keterangan "berdasarkan [n] data" tidak ada |
| 42 | P0 | Sudah | Label sumber di detail mesin |
| 50, 51, 52 | P0 | Sudah | Tes `DomainHandlerTest`, saldo poin cocok dengan ledger |
| 60 | P0 | **Sebagian** | Rencana hanya untuk hari ini, tanggal tidak bisa dipilih. Mesin dipilih dari isi saat ini atau prediksi penuh 24 jam, bukan prediksi pada waktu angkut |
| 61, 62, 63 | P0 | Sudah | Alur collector, tes `PickupTest` |
| 70, 71 | P0 | Sudah | Tes `BatchTest` |
| 80, 90 | P0 | Sudah | Angka cocok dengan database |
| 100, 101, 102, 104, 105 | P0 | Sudah | T-01. Parameter survei masih ASUMSI |
| 103 | P0 | Sudah | Pengambilan liar diperbaiki 25 Des (K1) |
| 110, 116 | P0 | Sudah | T-09, 100% cocok |
| 03, 16, 27, 53, 72, 91 | P1 | Sudah | Audit log, offtaker, Log Sync, tukar poin, penjualan, CSV |
| 34 | P1 | **Belum** | Peta hanya bisa menyaring data simulasi. Filter kondisi dan sumber ada di daftar Mesin, kecamatan tidak ada |
| 35 | P1 | **Belum** | Heatmap |
| 64 | P1 | **Belum** | Ekspor rute banyak titik ke Google Maps |
| 73 | P1 | **Belum** | PDF batch |
| 81 | P1 | **Belum** | Notifikasi email |

### Metrik bagian 1.3 untuk proposal

| Metrik | Angka | Boleh dipakai? |
|---|---|---|
| Data hilang saat koneksi diputus acak | 0 dari 48.570 | Ya, sebagai hasil simulasi |
| Data ganda tersimpan | 0 | Ya |
| Payload palsu ditolak | 200 dari 200 (100%) | Ya |
| Kecurangan terdeteksi | ~~4 dari 5 jenis~~ Pengambilan liar di atas ambang 15%: 94,1% (64 dari 68), dari seluruh sisipan 76,2% (64 dari 84) | Ya, sebutkan kedua angka. **Jangan tulis 5 dari 5.** Dua aturan lain masih punya banyak salah deteksi, dan setoran bercampur air tidak bisa dibuktikan. Rincian di `2026-12-25-uji-pengambilan-liar.md` |
| Hemat jarak rute | ~~53,12%~~ 41,07% | **Belum.** Lokasi SWK masih acak |
| Galat prediksi | ~~Rata-rata 11,89 jam, median 2,96 jam~~ Rata-rata 17,66 jam, median 4,58 jam, untuk mencapai 70% | Ya, sebutkan syaratnya dan tulis keduanya. Untuk waktu penuh rata-ratanya 24,50 jam |
| Waktu muat peta 48 mesin | 0,51-0,60 detik di laptop lokal, 0,77-0,85 detik saat laptop sibuk | Ya |

## 7. Daftar commit

| Kode | Isi |
|---|---|
| `04cfa01` | docs: laporan audit akhir, bagian temuan |
| `f6d1e85` | fix(sync): tolak nilai mesin di luar batas kolom, bukan gagal 500 (audit K2) |
| `d8b6527` | fix(batch): satu pengangkutan hanya masuk satu batch, batch kosong ditolak (audit K3, S5) |
| `c73b45b` | fix(angkut): konfirmasi manual ganda tidak tercatat dua kali (audit K4) |
| `b332bbe` | fix(rute): rencana dan titiknya disimpan dalam satu transaksi (audit S8) |
| `89af0cd` | fix(db): satu batch per pengangkutan, indeks relasi, minggu anomali menurut WIB (audit K3, S7, R1) |
| `089cd45` | perf(rute): kandidat angkut dipilih dengan satu query, bukan dua per mesin (audit S6) |
| `972169e` | perf(dashboard): mesin tiap SWK dimuat sekali, bukan satu query per SWK (audit S6) |
| `41ac52d` | fix(web): alamat dengan ID bukan angka menjawab 404, bukan 500 (audit S1) |
| `74e26d8` | fix(ekspor): filter tidak sah menjawab 422 sebelum unduhan dimulai (audit S2) |
| `69a47d5` | fix(log): rentang tanggal yang tidak terbaca diabaikan, bukan 500 (audit R2) |
| `1b50104` | fix(keamanan): kirim X-Frame-Options, nosniff, dan Referrer-Policy (audit S9) |
| `6d7bfe7` | fix(form): tolak nilai yang tidak muat di kolom atau merusak hitungan, beserta tes S1-S4, S9, R2 (audit S3, S4) |
| `259fc9b` | perf(db): server lokal memakai ulang satu koneksi database, tiap halaman 80-100 ms lebih cepat (audit) |

## 8. Cara membatalkan

**Satu perbaikan:** `git revert <kode commit>`.

**Migrasi saja,** di folder `web`: `php artisan migrate:rollback --step=1`.

**Semuanya,** di `C:\Users\asus\Downloads\jelantahsync-ui`: jalankan rollback migrasi dulu, lalu `git reset --hard sebelum-audit`. Perintah kedua juga menghapus laporan ini.

**Database demo ke keadaan sebelum audit.** Backup ada di luar repo, dan sudah dibuktikan bisa dipulihkan: isi ke-34 tabel identik. `APP_KEY` di `web/.env` jangan diganti.

```powershell
$pg = "C:\Users\asus\pgsql\bin"
& "$pg\dropdb.exe" -h localhost -U postgres --force jelantahsync_ui
& "$pg\createdb.exe" -h localhost -U postgres jelantahsync_ui
& "$pg\pg_restore.exe" -h localhost -U postgres -d jelantahsync_ui "C:\Users\asus\Downloads\jelantahsync-backup\jelantahsync_ui-sebelum-audit-20261224-2106.dump"
```

Setelah dipulihkan, jalankan `php artisan migrate` kalau kodenya masih versi terbaru.

## 9. Tidak diperbaiki

| Usulan | Kenapa menunggu |
|---|---|
| S10: batasi kiriman bertanda tangan salah | Mengubah protokol |
| S11: `sold_l` memakai setoran, bukan volume pengangkutan | Mengubah hitungan |
| R4, R5 | Hak akses dan protokol |
| FR yang sebagian atau belum | Fitur baru |
| Dua klik "Buat rencana" dari dua tab membuat dua rencana | Aplikasi memang membolehkan lebih dari satu rencana per hari, dengan peringatan |
| Pengangkutan bisa tercatat dua kali kalau dikonfirmasi manual lalu event mesinnya menyusul | Mengubah aturan pencocokan. Konfirmasi manual sudah memunculkan anomali untuk ditinjau |
| Karakter NUL di isian form masih menghasilkan 500 | Hanya lewat permintaan yang direkayasa |
| `APP_DEBUG=false` di server publik | `.env` tidak boleh diubah |

## 10. Belum dicek

- HP sungguhan, Firefox, dan Safari. Semua uji browser memakai Brave tanpa jendela.
- T-08 dan perangkat fisik.
- Pembaca layar sungguhan.
- Server publik, HTTPS, dan beban banyak pengguna sekaligus.
- OSRM mati hanya diuji lewat tes otomatis analitik, bukan dengan memutus jaringan.

Screenshot (tidak ikut git): `C:\Users\asus\Downloads\jelantahsync-ui\.playwright-mcp\audit-akhir\`.

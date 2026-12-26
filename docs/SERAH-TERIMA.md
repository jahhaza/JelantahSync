# Serah terima: branch `redesign-ui`

> **Diperbarui 26 Desember:** angka uji terbaru ada di `docs/test-reports/2026-12-26-tangki-60L.md`, dan daftar yang masih terbuka di `docs/test-reports/2026-12-24-audit-akhir.md`. Kalau berbeda dengan catatan ini, kedua laporan itu yang berlaku.

Ditulis 24 Desember 2026. Perbarui berkas ini kalau statusnya berubah.

## Status
- Perombakan UI selesai: semua halaman mengikuti pola halaman Daftar Anomali (Tahap 0 sampai 3).
- **Belum di-merge ke `main`.** Merge menunggu persetujuan pemilik setelah cek di browser. `main` tidak punya commit yang belum ada di `redesign-ui`.
- Commit kode terakhir: `11ee2a5`. Commit sesudahnya hanya catatan ini.
- Setelah merge, tiap laptop perlu `npm install` dan `npm run build` di folder `web` (dependensi baru: gsap, lenis, leaflet, @fontsource).

## Hasil uji terakhir (24 Desember 2026, kode `11ee2a5`)
| Uji | Hasil |
|---|---|
| Tes otomatis | 227 tes: 225 lulus, 2 dilewati |
| T-06 hak akses | 45 pemeriksaan, 0 gagal |
| T-07 peta | 0,69-1,16 detik (batas 2 detik) |
| T-07 ingest | median 289 ms, maksimum 429 ms (batas 500 ms) |
| T-09 rekomendasi | 100% cocok |
| Browser (Brave headless) | 32 halaman di 1366 dan 360 px: tanpa geser ke samping, console bersih |

T-01 sampai T-05 terakhir diuji 26 Desember dengan tangki 60 L (`docs/test-reports/2026-12-26-tangki-60L.md`). Sejak 23 Desember ambang warna disamakan dengan FR-30 dan query `BatchService::chain()` dipercepat (hasil sama persis untuk 813 pengangkutan).

## Masih terbuka
**Perlu keputusan atau data dari tim**
- `docs/data/swk.csv` berisi 48 nama dan titik SWK dari Google Maps, dan T-01 sampai T-05 sudah diulang dengan titik itu dan tangki 60 L (`docs/test-reports/2026-12-26-tangki-60L.md`). SWK-039 sampai SWK-048 tidak ada di daftar 2022, jadi perlu dikonfirmasi Dinkopumdag. Jumlah lapak, jam buka, dan kualitas sinyal masih ASUMSI. Server demo baru berubah setelah kode ditarik dan data diisi ulang.
- T-08 (Wokwi) lulus pada 26 Desember, dengan video (`docs/test-reports/2026-12-26-T08.md`). Alat fisik belum ada, dan kunci `JS-WOKWI-01` perlu dirotasi setelah uji.
- Semua mesin demo punya anomali tinggi, jadi prioritas belum membedakan mana yang dicek dulu. Perlu perubahan aturan di backend.
- Pembagian titik per perjalanan tidak tersimpan di database; layar hanya menyebut jumlah minimal perjalanan.
- 34 dari 813 pengangkutan di data demo sebelum diisi ulang tidak punya setoran tercatat; penyebabnya belum dicari.
- Rekomendasi Kebijakan kosong sampai ada data pilot.

**Batasan kecil**
- Kotak tanggal mengikuti bahasa browser. Audit Log dan Log Sync belum bisa diurutkan per kolom.
- Unduh CSV mengikuti dropdown, tetapi tidak mengikuti kata pencarian.
- Gambar latar peta butuh internet (OpenStreetMap); titik mesin tetap tampil tanpa itu.

**Belum dicek:** Firefox, Safari, HP sungguhan, dan pembaca layar.

## Menjalankan dan data demo
- Server web dan analitik: lihat `tools/acceptance/README.md`. Di branch ini web memakai port 8003 dan analitik 8103 (`ANALYTICS_URL` di `web/.env`).
- Mesin terbaca offline 6 jam setelah data terakhir masuk. Isi ulang sebelum demo (sekitar 8 menit, **menghapus isi database demo**):
  `simulator\.venv\Scripts\python.exe tools\demo\isi_ulang.py --hapus-isi jelantahsync_ui`

## Aturan yang tetap berlaku
- Repo publik: jangan commit `.env`, kunci perangkat, backup database, `.ai/STATUS.md`, atau berkas proposal.
- Jangan ubah halaman Daftar Anomali tanpa diminta; halaman itu acuan desain.
- Aturan desain dijaga tes `web/tests/Feature/Ui/DesignSystemTest.php`; acuan produk ada di `PRODUCT.md`.

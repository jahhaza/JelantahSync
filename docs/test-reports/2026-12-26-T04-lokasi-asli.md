# T-04 ulang: penghematan rute dengan lokasi SWK asli

26 Desember 2026. Lokasi dari peta, **volume jelantah tetap data simulasi**: 48 mesin x 14 hari, offline 20%, kecurangan 5%.

## Hasil
Rata-rata 10 rencana angkut harian, jarak jalan dari OSRM, kapasitas kendaraan 200 L.

| Data | vs urutan daftar | vs urutan acak | vs selalu ke titik terdekat |
|---|---|---|---|
| Lokasi acak lama, seed 42 | 41,07% (14,15-54,56) | 43,97% | 16,01% |
| **Lokasi asli, seed 42** | **43,16%** (31,76-53,85) | 43,82% | **19,23%** (6,99-32,71) |
| Lokasi asli, seed 1 | 42,52% (29,59-53,04) | 46,60% | 18,12% |
| Lokasi asli, seed 2 | 42,35% (12,80-58,90) | 45,24% | 21,36% |
| Lokasi asli, seed 42, depot di Siola | 43,27% (33,16-54,41) | 44,40% | 22,28% |

Baris pertama mengulang angka laporan 25 Desember persis sama (48.570 kejadian, 41,07%), jadi cara ukurnya setara.

## Cara membaca
- **"Urutan daftar" pembanding yang lemah.** Kolektor sungguhan tidak berkeliling menurut nomor mesin, dan pembanding ini tidak menghitung bolak-balik ke depot saat kendaraan penuh.
- **"Titik terdekat" lebih mirip kolektor tanpa aplikasi:** selalu ke titik terdekat yang masih muat, lalu pulang ke depot kalau penuh.
- Di proposal, tulis kedua angka bersama: 43% dan 19%.

## Asal lokasi
48 titik dari Google Maps: 37 cocok dengan daftar 49 SWK di Ermawati (2022), 10 SWK yang tidak ada di daftar itu, dan SWK Mulyorejo yang alamatnya sedikit berbeda. Sembilan dari 10 titik yang bisa dibandingkan dengan OpenStreetMap berselisih di bawah 50 m, satu titik 123 m. Koordinatnya tidak disimpan di repo karena ketentuan Google Maps.

## Batasan
- Volume setoran sama rata di semua SWK (asumsi simulator). Kalau hasil survei menunjukkan volume yang berbeda antar-SWK, angkanya berubah.
- Daftar SWK belum dikonfirmasi Dinkopumdag. Letak depot juga masih asumsi, tetapi memindahkannya ke Siola hampir tidak mengubah hasil.
- `docs/data/swk.csv` dan server demo belum diubah, jadi peta demo masih memakai lokasi placeholder.

## Mengulang
```
python simulator/run.py --nodes 48 --days 14 --seed 42 --offline-rate 0.2 --fraud-rate 0.05 --keys <keys.csv> --report-dir <folder> --dry-run
python tools/acceptance/t04_lokasi.py <folder>/events.jsonl <lokasi.csv>
```

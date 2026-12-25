# T-08 lanjutan: antrean offline dan penolakan campuran air

- Tanggal: 26 Desember 2026, 01.35-01.39 WIB
- Firmware 1.1.0 di Wokwi, mesin `JS-WOKWI-01`, server demo
- Status: **LULUS** untuk logika. Ketelitian sensor belum diuji.

## Langkah dan hasil
WiFi diputus dengan saklar uji, tiga setoran dilakukan, lalu WiFi disambung lagi.

| Setoran | Berat | Volume | Densitas | Sensor air | Hasil di alat | Tercatat di server |
|---|---|---|---|---|---|---|
| Minyak murni | 2.297,6 g | 2.520 ml | 0,912 | kering | Diterima, 23 poin | Diterima, 23 poin |
| Campur air | 2.400 g | 2.490 ml | 0,964 | basah | `WATER` | Ditolak, Bercampur air |
| Campur air, sensor air tidak terpicu | 2.400 g | 2.520 ml | 0,952 | kering | `DENSITY` | Ditolak, Massa jenis tidak sesuai |

- Selama offline: antrean naik sampai 6 (3 setoran dan 3 telemetri), layar `Ready (offline)`.
- Setelah tersambung: `[SYNC] 200 dikirim=6 ack=6 duplikat=0 ditolak=0 sisa=0`.
- Waktu mesin 01.36-01.37, diterima server 01.39. Nomor urut 1798223751-1798223756 tanpa celah.
- Isi server dicek di Log Sync dan ekspor setoran.

## Batasan
- Satu kali jalan, tiga setoran. Bukan ukuran keandalan. Untuk itu lihat T-01 (48.570 kejadian simulasi).
- Sensor air diwakili potensiometer. Yang terbukti adalah logika keputusannya.
- Luas tabung (100 cm2), ambang sensor air, dan ambang densitas 0,89-0,94 masih asumsi.
- Densitas sendirian baru menolak campuran dengan air sekitar sepertiga bagian (minyak 0,91, air 1,00, ambang 0,94). Campuran di bawah itu bergantung pada sensor air.
- Pembacaan jarak di Wokwi berubah sekitar 0,3 cm antar setoran, cukup untuk menggeser densitas sekitar 1%. Di alat fisik, HC-SR04 mungkin tidak cukup teliti.
- Listrik mati saat offline tidak diuji, karena Wokwi mengosongkan flash setiap mulai ulang.
- Tidak ada rekaman video untuk uji ini, hanya tangkapan layar.

## Uji di laptop
- `test_logic.cpp` lulus. Uji ini menemukan ambang 0,94 terbaca 0,93999 di alat, sehingga densitas tepat di ambang akan ditolak. Sudah diperbaiki.
- `FirmwarePayloadTest` lulus (12 pemeriksaan), kompilasi ESP32 berhasil.

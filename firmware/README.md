# Firmware mesin (ESP32)

Alur: tap kartu, cek tangki, tuang, timbang dan ukur volume, cek air, densitas, dan mutu, atur talang, buka katup, simpan ke flash, kirim ke server.

| Berkas | Isi |
|---|---|
| `sketch/` | Isi proyek Wokwi: `sketch.ino`, `logic.h` (logika tanpa pin), `partitions.csv`, `libraries.txt` |
| `diagram.json` | Rangkaian Wokwi |
| `test_logic.cpp` | Uji `logic.h` di laptop, sekaligus mencetak `contoh-sync.json` |
| `contoh-sync.json` | Kiriman contoh untuk `web/tests/Feature/Api/FirmwarePayloadTest.php` |

## Menjalankan T-08 (Wokwi sampai muncul di peta)

**Di dashboard, sebagai admin**
1. **Tambah mesin**: kode `JS-WOKWI-01`, sumber `WOKWI`, protokol `esp-node-v1`, kapasitas **60** L, tinggi tangki **30** cm. Salin kuncinya, hanya muncul sekali.
2. **Tambah kartu** pedagang dengan UID `01020304`. Pedagangnya harus dari SWK yang sama dengan mesin.
3. **Tambah kartu** petugas dengan UID `11223344`.

**Di <https://wokwi.com/projects/new/esp32>** (tidak perlu login)
1. Ganti isi `sketch.ino` dan `diagram.json`, lalu unggah `logic.h`, `libraries.txt`, dan `partitions.csv`.
2. Buat `rahasia.h` dari `rahasia.contoh.h` dan isi kuncinya. **Jangan klik Save atau Share**, karena proyek gratis bisa dibuka orang lain.
3. Mulai simulasi dan tunggu LCD `Ready for RFID`. Simulasi berjalan sekitar 25-60% kecepatan asli, jadi ini bisa sekitar satu menit.

**Rekam layar**

| Langkah | Yang harus terlihat |
|---|---|
| Klik pembaca kartu, `Blue Card`, `Tap` | `VENDOR VERIFIED` |
| Klik load cell, geser ke 2,3 kg. Klik sensor `Isi tabung timbang`, geser ke 25 cm | |
| Tahan tombol hijau 1 detik | `DEPOSIT SUCCESS`, `Points: 23` |
| Lihat Serial Monitor | `[SYNC] 200 ... ack=2 ... sisa=0` |
| Buka peta, Log Sync, dan halaman pedagang | Mesin online, setoran 2,3 kg, 23 poin |

Simpan hasilnya di `docs/test-reports/`, lalu ganti kunci mesin itu dari dashboard.

### Uji internet mati dan campuran air

Isi tabung timbang diatur lewat dua komponen: berat di load cell, dan jarak di sensor `Isi tabung timbang` (kosong 50 cm, tiap 1 cm lebih dekat = 100 ml).

| Setoran | Load cell | Jarak tabung | Sensor air | Hasil |
|---|---|---|---|---|
| Minyak murni | 2,3 kg | 25 cm | 0 | Diterima, 23 poin |
| Campur air, terdeteksi sensor air | 2,4 kg | 25 cm | diputar penuh | `WATER` |
| Campur air, sensor air tidak terpicu | 2,4 kg | 25 cm | 0 | `DENSITY` |

Geser saklar `Internet` ke kiri untuk memutus WiFi. Setoran masuk antrean, lalu terkirim semua begitu saklar dikembalikan. Kembalikan load cell ke 0 dan jarak ke 50 cm sebelum tap kartu berikutnya, karena keduanya dinolkan saat tap.

Wokwi mengosongkan flash setiap simulasi dimulai ulang, jadi antrean lama tidak terbawa ke simulasi berikutnya.

## Uji di laptop

```bash
pip install platformio
cd firmware && cp sketch/rahasia.contoh.h sketch/rahasia.h
pio run                                        # kompilasi ESP32
g++ -std=c++17 -I .pio/libdeps/esp32/ArduinoJson/src test_logic.cpp -o .pio/uji
.pio/uji > contoh-sync.json                    # harus sama dengan yang ada di git
```

## Sebelum dipakai di alat fisik
- `CHAMBER_AREA_CM2` (100) cocok untuk rangkaian Wokwi. Tabung di CAD berdiameter dalam sekitar 19 cm, jadi luasnya sekitar 283 cm².
- `COUNTS_PER_GRAM` adalah nilai load cell Wokwi. Kalibrasi dengan beban yang diketahui.
- `SERVER_URL` wajib `https://`. Wokwi memakai `http://` hanya karena terlalu lambat untuk TLS.
- `TANK_HEIGHT_CM` harus sama dengan tinggi tangki mesin itu di server. Nilai 30 cm dari CAD.
- `VALVE_OPEN_MS` masih waktu tetap. Ganti dengan "berat kembali nol".
- `CHAMBER_AREA_CM2` dan `WATER_RAW_MIN` masih asumsi. Ukur tabungnya dan kalibrasi sensor air. Skor mutu masih potensiometer.
- Densitas sangat peka terhadap volume: pada isi 2 liter, salah baca 1 cm (100 ml) menggeser densitas sekitar 5%, lebih lebar dari jarak 0,91 ke ambang 0,94. HC-SR04 mungkin tidak cukup teliti untuk ini.
- Densitas sendirian baru menolak campuran dengan air sekitar sepertiga bagian. Sensor air tetap wajib.
- Hapus `OFFLINE_SWITCH_PIN` dari `rahasia.h`. Saklar itu hanya untuk uji.
- Jam diambil dari internet. Kalau listrik mati saat internet mati, mesin menolak kartu sampai jam terisi, kecuali ditambah RTC.

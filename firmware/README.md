# Firmware mesin (ESP32)

Alur: tap kartu, cek tangki, tuang, timbang, cek mutu, atur talang, buka katup, simpan ke flash, kirim ke server.

| Berkas | Isi |
|---|---|
| `sketch/` | Isi proyek Wokwi: `sketch.ino`, `logic.h` (logika tanpa pin), `partitions.csv`, `libraries.txt` |
| `diagram.json` | Rangkaian Wokwi |
| `test_logic.cpp` | Uji `logic.h` di laptop, sekaligus mencetak `contoh-sync.json` |
| `contoh-sync.json` | Kiriman contoh untuk `web/tests/Feature/Api/FirmwarePayloadTest.php` |

## Menjalankan T-08 (Wokwi sampai muncul di peta)

**Di dashboard, sebagai admin**
1. **Tambah mesin**: kode `JS-WOKWI-01`, sumber `WOKWI`, protokol `esp-node-v1`, tinggi tangki **60** cm. Salin kuncinya, hanya muncul sekali.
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
| Klik load cell, geser ke 1,8 kg. Putar potensiometer ke sekitar 86% | |
| Tahan tombol hijau 1 detik | `DEPOSIT SUCCESS`, `Points: 18` |
| Lihat Serial Monitor | `[SYNC] 200 ... ack=2 ... sisa=0` |
| Buka peta, Log Sync, dan halaman pedagang | Mesin online, setoran 1,8 kg, 18 poin |

Simpan hasilnya di `docs/test-reports/`, lalu ganti kunci mesin itu dari dashboard.

Uji internet mati: isi `SERVER_URL` dengan alamat yang salah, setor dua kali, dan lihat `antrean ... tetap disimpan`. Wokwi mengosongkan flash setiap simulasi dimulai ulang, jadi antrean lama tidak terbawa ke simulasi berikutnya.

## Uji di laptop

```bash
pip install platformio
cd firmware && cp sketch/rahasia.contoh.h sketch/rahasia.h
pio run                                        # kompilasi ESP32
g++ -std=c++17 -I .pio/libdeps/esp32/ArduinoJson/src test_logic.cpp -o .pio/uji
.pio/uji > contoh-sync.json                    # harus sama dengan yang ada di git
```

## Sebelum dipakai di alat fisik
- `COUNTS_PER_GRAM` adalah nilai load cell Wokwi. Kalibrasi dengan beban yang diketahui.
- `SERVER_URL` wajib `https://`. Wokwi memakai `http://` hanya karena terlalu lambat untuk TLS.
- `TANK_HEIGHT_CM` harus sama dengan tinggi tangki mesin itu di server. Render CAD menunjukkan sekitar 25 cm, bukan 60.
- `VALVE_OPEN_MS` masih waktu tetap. Ganti dengan "berat kembali nol".
- Volume dihitung dari berat dibagi 0,91, jadi `density` tidak dikirim. Skor mutu masih potensiometer.
- Jam diambil dari internet. Kalau listrik mati saat internet mati, mesin menolak kartu sampai jam terisi, kecuali ditambah RTC.

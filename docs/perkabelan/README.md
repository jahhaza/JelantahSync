# Rancangan perkabelan mesin RVM

**Status: rancangan, belum diuji di alat fisik.** Komponennya mengikuti CAD, dan pinnya mengikuti firmware sejauh mungkin. Tim elektronik harus memeriksanya sebelum dirakit. Bagian 220 V hanya dikerjakan teknisi listrik.

**[Skematik lengkap, PDF A3, 6 lembar](skematik-rvm.pdf)**

| Lembar | Isi |
|---|---|
| [1](lembar-1.svg) | Catu daya |
| [2](lembar-2.svg) | Pengendali dan komunikasi |
| [3](lembar-3.svg) | Sensor |
| [4](lembar-4.svg) | Masukan dan keluaran panel |
| [5](lembar-5.svg) | Aktuator |
| [6](lembar-6.svg) | Daftar komponen |

## Tabel pin
<!-- tabel:awal -->
### ESP32 (U1)

| Pin | Jalur | Disambung ke | Status |
|---|---|---|---|
| IO36 | PROBE_F | R2 | Usulan |
| IO39 | AIR | B2 | Sama dengan firmware |
| IO34 | MUTU | R4 | Sama dengan firmware |
| IO35 | BTN_SELESAI | S8 | Sama dengan firmware |
| IO32 | RFID_SS | U6 | Sama dengan firmware |
| IO33 | SUHU | B6 | Usulan |
| IO25 | SERVO_PWM | M1 | Sama dengan firmware |
| IO26 | MDM_RX | U8 | Usulan |
| IO27 | TANGKI_RX | B5 | Usulan |
| IO14 | AIR_EKS | R1 | Usulan |
| IO13 | TABUNG_ECHO | R12 | Usulan |
| IO23 | SPI_MOSI | U6, U7 | Sama dengan firmware |
| IO22 | I2C_SCL | U11, U14, U9 | Sama dengan firmware |
| IO21 | I2C_SDA | U11, U14, U9 | Sama dengan firmware |
| IO19 | SPI_MISO | U6, U7 | Sama dengan firmware |
| IO18 | SPI_SCK | U6, U7 | Sama dengan firmware |
| IO5 | SD_CS | U7 | Usulan |
| IO17 | HX_SCK | U12 | Sama dengan firmware |
| IO16 | HX_DT | U12 | Sama dengan firmware |
| IO4 | RFID_RST | U6 | Sama dengan firmware |
| IO2 | K1_IN | K1-K4, R9 | Sama dengan firmware |
| IO15 | MDM_TX | U8 | Usulan |

### MCP23017 (U14)

| Pin | Jalur | Disambung ke | Status |
|---|---|---|---|
| SCL | I2C_SCL | U1, U11, U9 | Usulan |
| SDA | I2C_SDA | U1, U11, U9 | Usulan |
| RESET | MCP_RST | R7 | Usulan |
| GPB0 | LVL_UTAMA | S1 | Usulan |
| GPB1 | LVL_TOLAK | S2 | Usulan |
| GPB2 | LVL_TABUNG | S3 | Usulan |
| GPB3 | BOCOR | B7 | Usulan |
| GPB4 | POS_TERIMA | S4 | Usulan |
| GPB5 | POS_TOLAK | S5 | Usulan |
| GPB6 | TUTUP | S6 | Usulan |
| GPA0 | BTN_BATAL | S7 | Usulan |
| GPA1 | LED_HIJAU | U15 | Usulan |
| GPA2 | LED_KUNING | U15 | Usulan |
| GPA3 | LED_MERAH | U15 | Usulan |
| GPA4 | BUZZER | U15 | Usulan |
| GPA5 | K2_IN | K1-K4, R10 | Usulan |
| GPA6 | K3_IN | K1-K4, R11 | Usulan |
| GPA7 | TABUNG_TRIG | B8 | Usulan |
<!-- tabel:akhir -->

## Yang belum ada di CAD dan perlu ditambah
| Komponen | Alasan |
|---|---|
| Modul DC-UPS 12 V | Aki tidak boleh disambung langsung ke catu daya tanpa pengatur pengisian |
| MCP23017 | Pin ESP32 tidak cukup untuk semua sensor di CAD |
| ULN2803 | Lampu pilot dan buzzer 12 V tidak bisa disambung langsung ke chip |
| Penggeser level I2C | Modul LCD bekerja di 5 V, ESP32 di 3,3 V |
| Sekring per jalur, dioda flyback, resistor, kapasitor | Pengaman dan penstabil |

## Yang berbeda dari firmware sekarang
| Bagian | Firmware dan Wokwi | CAD dan diagram ini |
|---|---|---|
| RFID | MFRC522 | PN532, pin sama, pustaka berbeda |
| Sensor tangki | HC-SR04 di GPIO26 dan 27 | A02YYUW, satu kabel data di GPIO27 |
| Volume tabung uji | HC-SR04, TRIG di GPIO15 dan ECHO di GPIO36 | HC-SR04, TRIG di GPA7 (MCP23017) dan ECHO di GPIO13. GPIO36 membaca probe kapasitif |
| LCD | 16x2 | 20x4, pin sama |
| Pintu corong | Servo di GPIO14 | Kunci solenoid lewat relai kanal 2 |
| Lampu | Dua LED di GPIO13 dan 33 | Tiga lampu pilot lewat MCP23017 |
| GPIO5 | Saklar uji offline | CS microSD |

**Dua sensor tambahan:** sensor kekeruhan (B4) dan sensor jarak tabung uji (B8) ada di RAB, tetapi belum ada di CAD asli. Tim CAD perlu menyetujuinya.

## Posisi dan peran sensor tabung uji
Dihitung dari bentuk tabung di CAD, belum diukur di alat fisik.

| Sensor | Posisi | Peran | Alasan |
|---|---|---|---|
| Pin konduktivitas (B2) | Dasar kerucut, tetap seperti CAD | Penolak utama untuk air | Air turun ke dasar. Ujung pin berada di tinggi yang tercapai oleh sekitar 20 sampai 60 ml air |
| Probe kapasitif (B3) | Tegak di dalam tabung, tetap seperti CAD | Penolak kedua, untuk air yang masih tercampur | Memanjang dari dekat dasar sampai atas |
| Kekeruhan (B4) | Dinding depan kerucut, tinggi 645 mm | Skor mutu | Di atas endapan air. Terendam penuh mulai sekitar 0,5 liter, jadi setoran di bawah itu tidak diberi skor mutu |
| Jarak HC-SR04 (B8) | Tutup atas, 62 mm di depan sumbu | Tinggi isi, cek tabung kosong, dan catatan densitas | Permukaan di lubang luapan masih 38 mm dari sensor, di luar jarak buta 20 mm. Mulai sekitar 1 liter pantulannya tidak terhalang dinding kerucut |

**Densitas tidak dipakai untuk menolak setoran di alat fisik.** Batas 0,89 sampai 0,94 hanya memberi ruang salah 2,7% untuk minyak murni (0,915). Salah baca sensor lebih besar dari itu di semua ukuran setoran:

| Setoran | Salah densitas, sensor +-3 mm | Salah densitas, sensor +-1 mm |
|---|---|---|
| 0,5 liter | 15,5% | 8,6% |
| 1 liter | 9,8% | 4,4% |
| 2 liter | 5,6% | 3,0% |
| 3 liter | 3,5% | 1,8% |

Hitungan ini memakai salah timbang 10 g. Air 20% hanya menaikkan densitas 1,9%. Firmware 1.1.0 masih menolak berdasarkan densitas dan memakai luas alas 100 cm2, jadi harus disesuaikan sebelum dipasang di alat. Hasil uji T-08 di Wokwi tetap berlaku untuk logikanya.

## Urutan menyalakan pertama kali
1. Tanpa beban: cek 12 V, lalu setel U2 dan U3 ke 5,0 V dan U4 ke 6,0 V.
2. Sambungkan ESP32 saja, pastikan menyala.
3. Sambungkan modul relai dan pastikan katup **tetap tertutup** saat ESP32 dinyalakan ulang. Modul aktif LOW akan membuka katup saat boot.
4. Tambahkan sensor satu per satu, lalu servo, dan modem paling akhir.
5. Uji tombol darurat dan tombol tes ELCB.

Untuk mengubah gambar, sunting `buat.py`, jalankan `python docs/perkabelan/buat.py`, lalu buka `skematik.html` di browser dan cetak ke PDF ukuran A3. Skrip berhenti kalau ada jalur yang hanya punya satu ujung.

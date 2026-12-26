# Rancangan perkabelan mesin RVM

**Status: rancangan, belum diuji di alat fisik.** Komponennya mengikuti CAD, dan pinnya mengikuti firmware sejauh mungkin. Tim elektronik harus memeriksanya sebelum dirakit. Bagian 220 V hanya dikerjakan teknisi listrik.

1. [Jalur daya](1-daya.svg)
2. [ESP32](2-esp32.svg)
3. [Penambah pin MCP23017](3-penambah-pin.svg)

## Tabel pin
<!-- tabel:awal -->
### ESP32

| Pin | Perangkat | Sinyal | Status |
|---|---|---|---|
| GPIO16 | Load cell 20 kg + HX711 | DT | Sama dengan firmware |
| GPIO17 | Load cell 20 kg + HX711 | SCK | Sama dengan firmware |
| GPIO39 | Pin konduktivitas M4 (2 buah) | Bacaan analog, maks 3,3 V | Sama dengan firmware |
| GPIO14 | Pin konduktivitas M4 (2 buah) | Eksitasi lewat 10 kΩ | Usulan |
| GPIO36 | Probe kapasitif + osilator NE555 | Frekuensi | Usulan |
| GPIO34 | Sensor kekeruhan (mutu) | Analog | Sama dengan firmware |
| GPIO27 | Ultrasonik A02YYUW, tangki utama | TX sensor (UART1, 9600) | Usulan |
| GPIO33 | Suhu DS18B20 | Data 1-Wire | Usulan |
| GPIO35 | Tombol Selesai 22 mm | Kontak NO | Sama dengan firmware |
| GPIO21 | Jalur I2C | SDA | Sama dengan firmware |
| GPIO22 | Jalur I2C | SCL | Sama dengan firmware |
| GPIO13 | Jalur I2C | INT dari MCP23017 | Usulan |
| GPIO18 | Jalur SPI | SCK, dipakai bersama | Sama dengan firmware |
| GPIO23 | Jalur SPI | MOSI, dipakai bersama | Sama dengan firmware |
| GPIO19 | Jalur SPI | MISO, dipakai bersama | Sama dengan firmware |
| GPIO32 | Jalur SPI | SS PN532 | Sama dengan firmware |
| GPIO4 | Jalur SPI | RST PN532 | Sama dengan firmware |
| GPIO5 | Jalur SPI | CS microSD | Usulan |
| GPIO26 | Modem 4G SIM7600 | RX modem (UART2) | Usulan |
| GPIO15 | Modem 4G SIM7600 | TX modem (UART2) | Usulan |
| GPIO25 | Servo diverter DS3218 | PWM | Sama dengan firmware |
| GPIO2 | Relai kanal 1: katup CWX25S | IN1 | Sama dengan firmware |

### MCP23017

| Pin | Perangkat | Sinyal | Status |
|---|---|---|---|
| GPB0 | Pelampung tangki utama | Batas penuh | Usulan |
| GPB1 | Pelampung tangki tolak | Batas penuh | Usulan |
| GPB2 | Pelampung tabung uji | Batas luapan | Usulan |
| GPB3 | Sensor bocor FSIR02 | Keluaran digital | Usulan |
| GPB4 | Limit switch KW11 (2 buah) | Diverter posisi terima | Usulan |
| GPB5 | Limit switch KW11 (2 buah) | Diverter posisi tolak | Usulan |
| GPB6 | Reed switch MC38 | Tutup corong tertutup | Usulan |
| GPA0 | Tombol Batal 22 mm | Kontak NO | Usulan |
| GPA1 | Tiga lampu pilot 16 mm | Lampu 1: hijau | Usulan |
| GPA2 | Tiga lampu pilot 16 mm | Lampu 2: kuning | Usulan |
| GPA3 | Tiga lampu pilot 16 mm | Lampu 3: merah | Usulan |
| GPA4 | Buzzer panel 22 mm | Bunyi | Usulan |
| GPA5 | Relai kanal 2: kunci solenoid | IN2 | Usulan |
| GPA6 | Relai kanal 3: daya modem | IN3 | Usulan |
| GPA7 | Cadangan | - | Usulan |
| GPB7 | Cadangan | - | Usulan |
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
| Volume tabung uji | HC-SR04 di GPIO15 dan 36 | Tidak ada sensor jarak di CAD. GPIO36 membaca probe kapasitif |
| LCD | 16x2 | 20x4, pin sama |
| Pintu corong | Servo di GPIO14 | Kunci solenoid lewat relai kanal 2 |
| Lampu | Dua LED di GPIO13 dan 33 | Tiga lampu pilot lewat MCP23017 |
| GPIO5 | Saklar uji offline | CS microSD |

**Yang harus diputuskan tim:** tanpa sensor jarak di tabung uji, firmware tidak bisa menghitung volume dan densitas seperti pada uji T-08. Tambahkan sensor volume di tabung, atau tentukan apakah probe kapasitif yang menggantikannya.

## Urutan menyalakan pertama kali
1. Tanpa beban: cek 12 V, lalu setel buck 1 dan 2 ke 5,0 V dan buck 3 ke 6,0 V.
2. Sambungkan ESP32 saja, pastikan menyala.
3. Sambungkan modul relai dan pastikan katup **tetap tertutup** saat ESP32 dinyalakan ulang. Modul aktif LOW akan membuka katup saat boot.
4. Tambahkan sensor satu per satu, lalu servo, dan modem paling akhir.
5. Uji tombol darurat dan tombol tes ELCB.

Untuk mengubah diagram, sunting data di `buat.py`, lalu jalankan `python docs/perkabelan/buat.py`.

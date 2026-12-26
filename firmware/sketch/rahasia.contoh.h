// Salin menjadi rahasia.h, lalu isi. rahasia.h tidak ikut git.
// Proyek gratis di wokwi.com bisa dibuka orang lain: pakai mesin khusus Wokwi, bukan mesin asli.
#pragma once
#define WIFI_SSID "Wokwi-GUEST"
#define WIFI_PASS ""
// Khusus Wokwi: http, karena simulasinya terlalu lambat untuk HTTPS (server memutus setelah 15 detik).
// Kunci tidak ikut terkirim, tetapi isi datanya terbaca. Alat fisik WAJIB memakai https://.
#define SERVER_URL "http://demo-jelantahsync.dhiarharianto.work"
#define DEVICE_ID "JS-WOKWI-01"
#define OFFLINE_SWITCH_PIN 5  // saklar uji putus internet, hapus baris ini di alat fisik
#define DEVICE_SECRET "isi-kunci-dari-halaman-mesin"

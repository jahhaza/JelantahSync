// Keterangan komponen dan kabel. n = nama bagian di rvm.glb (dari CAD). pin = dari firmware/sketch dan rangkaian Wokwi. usul = dari docs/perkabelan, untuk alat ukuran penuh, belum diuji.
// Fungsi komponen yang belum ada di rangkaian dibaca dari nama dan letaknya di CAD.

export const BAGIAN = {
  rfid: { n: ['RFID_PN532_Module'], nama: 'Pembaca kartu RFID', isi: 'Mengenali kartu pedagang dan petugas. Kartu lain ditolak.', pin: 'SS 32, SCK 18, MOSI 23, MISO 19, RST 4', beda: 'CAD memakai PN532, rangkaian Wokwi MFRC522.' },
  loadcell: { n: ['LoadCell_CZL601_20kg'], nama: 'Load cell 20 kg', isi: 'Menimbang tabung ukur. Poin dihitung dari berat ini.', pin: 'Lewat HX711' },
  hx711: { n: ['HX711_Board', 'Boks_HX711_Shielded'], nama: 'Penguat HX711', isi: 'Mengubah sinyal kecil load cell menjadi angka.', pin: 'DT 16, SCK 17' },
  probe: { n: ['Probe_Kapasitif_PTFE'], nama: 'Probe kapasitif', isi: 'Membedakan minyak dan air dari sifat listriknya.', usul: 'GPIO36, lewat osilator' },
  jarakTabung: { n: ['Sensor_Jarak_Tabung_HCSR04', 'Penutup_Sensor_Jarak'], nama: 'Sensor jarak tabung', isi: 'Mengukur tinggi minyak di tabung. Volume dan berat menghasilkan densitas, untuk membantu mengenali campuran air. Ketelitiannya belum diuji.', pin: 'TRIG 15, ECHO 36', usul: 'TRIG di GPA7 MCP23017, ECHO di GPIO13', beda: 'Usulan tambahan, belum ada di CAD asli.' },
  kekeruhan: { n: ['Sensor_Kekeruhan_SEN0189'], nama: 'Sensor kekeruhan', isi: 'Membaca kejernihan minyak untuk skor mutu.', pin: '34', beda: 'Usulan tambahan, belum ada di CAD asli. Di Wokwi diwakili potensiometer.' },
  air: { n: ['Pin_Konduktivitas_M4__1', 'Pin_Konduktivitas_M4__2'], nama: 'Pin konduktivitas', isi: 'Mendeteksi air di dasar tabung. Air menghantarkan listrik, minyak tidak.', pin: 'VN (39)', beda: 'Di Wokwi diwakili potensiometer.', usul: 'GPIO14 untuk eksitasi' },
  suhu: { n: ['Sensor_Suhu_DS18B20'], nama: 'Sensor suhu DS18B20', isi: 'Membaca suhu minyak. Densitas berubah kalau minyak masih panas.', usul: 'GPIO33' },
  pelampung: { n: ['Float_Switch_SS316__1'], nama: 'Pelampung tabung', isi: 'Memberi tanda saat tabung ukur hampir penuh.', usul: 'MCP23017 GPB2' },
  pelTangki: { n: ['Float_Switch_SS316__2'], nama: 'Pelampung tangki utama', isi: 'Pengaman kedua kalau tangki utama penuh.', usul: 'MCP23017 GPB0' },
  pelTolak: { n: ['Float_Switch_SS316__3'], nama: 'Pelampung tangki tolak', isi: 'Memberi tanda saat tangki tolak penuh.', usul: 'MCP23017 GPB1' },
  ultrasonik: { n: ['Sensor_Ultrasonik_A02YYUW'], nama: 'Sensor isi tangki', isi: 'Mengukur jarak ke permukaan minyak. Makin dekat, makin penuh.', pin: 'TRIG 26, ECHO 27', beda: 'CAD memakai A02YYUW, rangkaian Wokwi HC-SR04.', usul: 'GPIO27, satu kabel data' },
  bocor: { n: ['Sensor_Bocor_FSIR02'], nama: 'Sensor bocor', isi: 'Mendeteksi minyak yang tumpah ke baki di bawah tangki.', usul: 'MCP23017 GPB3' },
  batas: { n: ['Limit_Switch_KW11__1', 'Limit_Switch_KW11__2'], nama: 'Limit switch talang', isi: 'Memastikan talang sudah berada di posisi terima atau tolak.', usul: 'MCP23017 GPB4 dan GPB5' },
  tutup: { n: ['Reed_Switch_MC38'], nama: 'Sensor tutup', isi: 'Mengetahui tutup corong terbuka atau tertutup.', usul: 'MCP23017 GPB6' },

  katup: { n: ['BallValve_Motorized_CWX25S_1in'], nama: 'Katup listrik 1 inci', isi: 'Menahan minyak di tabung sampai hasil pemeriksaan keluar.', pin: '2, lewat relai' },
  servo: { n: ['Servo_DS3218_Pro'], nama: 'Servo talang', isi: 'Memutar talang ke tangki utama atau tangki tolak.', pin: '25' },
  kunci: { n: ['Solenoid_Lock_12V'], nama: 'Kunci tutup', isi: 'Mengunci tutup corong sampai kartu dikenali.', beda: 'Rangkaian Wokwi memakai servo di pin 14.', usul: 'MCP23017 GPA5, lewat relai' },
  lcd: { n: ['LCD_2004_I2C'], nama: 'Layar LCD', isi: 'Menampilkan petunjuk, hasil, dan poin.', pin: 'SDA 21, SCL 22', beda: 'CAD memakai 20x4 huruf, firmware menulis 16x2.' },
  lampu: { n: ['Pilot_LED_16mm__1', 'Pilot_LED_16mm__2', 'Pilot_LED_16mm__3'], nama: 'Lampu status', isi: 'Hijau diterima, merah ditolak.', pin: 'Hijau 13, merah 33', usul: 'MCP23017 GPA1, GPA2, dan GPA3' },
  tombol: { n: ['Tombol_Selesai_22mm'], nama: 'Tombol selesai', isi: 'Ditekan setelah menuang atau setelah tangki dikosongkan.', pin: '35' },
  batal: { n: ['Tombol_Batal_22mm'], nama: 'Tombol batal', isi: 'Membatalkan setoran.', usul: 'MCP23017 GPA0' },
  buzzer: { n: ['Buzzer_Panel_22mm_Mount'], nama: 'Buzzer', isi: 'Bunyi penanda.', usul: 'MCP23017 GPA4' },
  darurat: { n: ['Emergency_Stop_22mm'], nama: 'Tombol darurat', isi: 'Mematikan servo, katup, kunci, lampu, dan buzzer. ESP32 tetap menyala untuk mencatat kejadian.' },

  otak: { n: ['ESP32DevKitC'], nama: 'ESP32', isi: 'Otak alat: membaca sensor, memutuskan terima atau tolak, lalu mengirim data.' },
  relai: { n: ['Relay_Module_4Ch'], nama: 'Relai 4 kanal', isi: 'Menyalakan beban 12 V, seperti katup, atas perintah ESP32.', pin: '2 untuk katup' },
  osilator: { n: ['Modul_Osilator_NE555'], nama: 'Osilator NE555', isi: 'Mengubah nilai probe kapasitif menjadi frekuensi.', usul: 'GPIO36' },
  modem: { n: ['Modem_4G_SIM7600'], nama: 'Modem 4G', isi: 'Mengirim data ke server lewat jaringan seluler.', beda: 'Firmware sekarang mengirim lewat WiFi.', usul: 'RX GPIO26, TX GPIO15' },
  rtc: { n: ['RTC_DS3231_Module'], nama: 'Jam RTC', isi: 'Menjaga waktu tetap benar saat listrik padam.', beda: 'Firmware sekarang mengambil jam dari internet.', usul: 'SDA GPIO21, SCL GPIO22' },
  sd: { n: ['MicroSD_Module'], nama: 'MicroSD', isi: 'Tempat catatan cadangan.', beda: 'Firmware sekarang menyimpan antrean di memori ESP32.', usul: 'CS GPIO5, jalur lain bersama RFID' },
  psu: { n: ['MeanWell_LRS15012'], nama: 'Catu daya 12 V', isi: 'Mengubah listrik PLN menjadi 12 V.' },
  buck: { n: ['Buck_Converter_XL4015__1', 'Buck_Converter_XL4015__2', 'Buck_Converter_XL4015__3'], nama: 'Penurun tegangan', isi: 'Menurunkan 12 V untuk ESP32, sensor, dan modem.' },
  aki: { n: ['Baterai_UPS_12V7Ah'], nama: 'Aki cadangan 12 V 7 Ah', isi: 'Menjaga alat tetap menyala saat listrik padam.' },
  mcb: { n: ['MCB_1P_10A', 'ELCB_2P_30mA'], nama: 'MCB dan ELCB', isi: 'Memutus listrik saat korsleting atau ada arus bocor.' },
  terminal: { n: ['Terminal_Block_DIN'], nama: 'Terminal kabel', isi: 'Titik pembagi daya ke komponen.' },
};

export const JENIS = { sinyal: ['#2f7de1', 'Sinyal'], daya: ['#d23b2e', 'Daya 12 V'], rendah: ['#e58a1f', 'Daya 5-6 V'], pln: ['#7a4f2a', 'Listrik PLN'] };

// [dari, ke, jenis, pasti, bagian ke-]. pasti = 1 bila sambungannya ada di firmware dan rangkaian Wokwi; jalurnya sendiri selalu perkiraan.
export const KABEL = [
  ['rfid', 'otak', 'sinyal', 1], ['lcd', 'otak', 'sinyal', 1], ['lampu', 'otak', 'sinyal', 1, 0], ['lampu', 'otak', 'sinyal', 1, 2], ['tombol', 'otak', 'sinyal', 1],
  ['loadcell', 'hx711', 'sinyal', 1], ['hx711', 'otak', 'sinyal', 1], ['ultrasonik', 'otak', 'sinyal', 1], ['air', 'otak', 'sinyal', 1, 0], ['jarakTabung', 'otak', 'sinyal', 1], ['kekeruhan', 'otak', 'sinyal', 1], ['servo', 'otak', 'sinyal', 1],
  ['relai', 'otak', 'sinyal', 1], ['katup', 'relai', 'daya', 1],
  ['probe', 'osilator', 'sinyal', 0], ['osilator', 'otak', 'sinyal', 0], ['suhu', 'otak', 'sinyal', 0], ['pelampung', 'otak', 'sinyal', 0], ['pelTangki', 'otak', 'sinyal', 0],
  ['pelTolak', 'otak', 'sinyal', 0], ['bocor', 'otak', 'sinyal', 0], ['batas', 'otak', 'sinyal', 0, 0], ['batas', 'otak', 'sinyal', 0, 1], ['tutup', 'otak', 'sinyal', 0],
  ['batal', 'otak', 'sinyal', 0], ['buzzer', 'otak', 'sinyal', 0], ['modem', 'otak', 'sinyal', 0], ['rtc', 'otak', 'sinyal', 0], ['sd', 'otak', 'sinyal', 0],
  ['kunci', 'relai', 'daya', 0], ['psu', 'terminal', 'daya', 0], ['aki', 'terminal', 'daya', 0], ['buck', 'terminal', 'daya', 0, 0], ['buck', 'terminal', 'daya', 0, 1],
  // Tombol darurat memutus 12 V ke servo dan aktuator, bukan 220 V.
  ['darurat', 'terminal', 'daya', 0], ['darurat', 'relai', 'daya', 0], ['buck', 'darurat', 'daya', 0, 2],
  ['buck', 'otak', 'rendah', 0, 0], ['buck', 'modem', 'rendah', 0, 1], ['buck', 'servo', 'rendah', 0, 2],
  ['mcb', 'psu', 'pln', 0, 0],
];

# Uji ulang setelah perbaikan pengambilan liar

25 Desember 2026, branch `redesign-ui`. Semua angka berasal dari **data simulasi**: 48 mesin x 14 hari, seed 42, offline 20%, kecurangan 5%. Laporan ini menggantikan angka T-01, T-03, T-04, dan T-05 di laporan sebelumnya.

## Yang diperbaiki
1. **Aturan "level turun tanpa pengurasan".** Pengurasan sekarang dicari menurut nomor urut kejadian (`seq`) di antara dua laporan level, bukan menurut jam. Ambang tetap 15%, dan definisinya tidak berubah.
2. **Simulator.** Pengambilan liar dulu membuat tangki lebih penuh. Sekarang tangki berkurang.
3. **T-03.** Dulu cukup cocok mesinnya. Sekarang tiap kejadian dicocokkan, dan yang lolos serta salah deteksi ikut dilaporkan.

## Frekuensi dan ukuran sisipan
Ditetapkan **sebelum** T-03 dijalankan dan tidak disetel ulang sesudahnya. Keduanya asumsi, bukan data lapangan.

| Setelan | Nilai | Alasan |
|---|---|---|
| Frekuensi | Rata-rata 1 kali per mesin per minggu | Sebelumnya sekitar 6 kali per hari, yang tidak masuk akal. Satu kali per minggu masih memberi cukup contoh untuk dihitung |
| Ukuran | 4-20 liter (tangki 40 liter) | Dari satu jeriken kecil sampai setengah tangki. Yang di bawah 6 liter (15%) sengaja ikut supaya kelemahan aturan terlihat |

## T-01 sinkronisasi
| | Dengan kecurangan | Tanpa kecurangan |
|---|---|---|
| Event dikirim dan diterima | 48.570 | 48.257 |
| Hilang, duplikat, ditolak | 0, 0, 0 | 0, 0, 0 |
| Respons 401 (disengaja) | 267 | 0 |
| Durasi | 559 detik | 533 detik |

Di database uji ada 48.906 baris (48.570 ditambah 336 dari seeder), semuanya dengan pasangan mesin dan `seq` yang unik. Kedua uji berjalan bersamaan di satu laptop, jadi durasinya bukan ukuran kecepatan.

## T-03 kecurangan

### Pengambilan liar
| Dihitung dari | Disisipkan | Tertangkap | Lolos |
|---|---|---|---|
| **Seluruh sisipan** | 84 | **64 (76,2%)** | 20 |
| **Di atas ambang (turun 15% atau lebih)** | 68 | **64 (94,1%)** | 4 |
| Di bawah ambang | 16 | 0 | 16 |

- **Salah deteksi:** 0 dari 64 pemicu.
- **Uji tanpa kecurangan:** 0 pemicu. Aturan lama menuduh 46 dari 48 mesin pada kondisi yang sama.
- **Empat yang lolos di atas ambang:** JS-SWK-010 (16,8%), JS-SWK-029 (15,4%), JS-SWK-033 (16,9%), dan JS-SWK-041 (16,3%). Pedagang menyetor di antara dua laporan level, sehingga penurunan yang terlihat hanya 12,5-14,4%.

### Jenis lain
| Jenis | Disisipkan | Tertangkap | Salah deteksi | Tanpa kecurangan |
|---|---|---|---|---|
| Pengurasan palsu | 21 | 21 (100%) | **71 dari 92 pemicu, di 36 mesin** | 60 pemicu di 32 mesin |
| Setoran melebihi batas wajar | 270 | 269 (99,6%) | 35 dari 304 pemicu, di 24 mesin | 25 pemicu di 20 mesin |
| Setoran bercampur air | 260, di 48 mesin | 48 dari 48 mesin | Tidak bisa dihitung per kejadian | **Beranomali di 48 dari 48 mesin** |
| Payload diubah | 306, di 48 mesin | Semua ditolak server. Anomali muncul di 34 dari 48 mesin | 0 mesin | 0 mesin |

- **Pengurasan palsu:** ke-71 salah deteksi adalah pengurasan sah yang hanya mengeluarkan kurang dari 20% isi tangki. Simulator kadang menguras sebagian, dan aturannya tidak bisa membedakannya dari yang palsu.
- **Setoran bercampur air: hasil ini tidak membuktikan apa-apa.** Simulator memang membuat sekitar 5% setoran wajar yang bercampur air, jadi anomali muncul di semua mesin walaupun tidak ada kecurangan.
- **Payload diubah:** anomali baru muncul setelah 5 kegagalan dalam satu jam, sehingga mesin dengan sedikit kegagalan tidak ditandai. Angka lama 48 dari 48 mesin ikut terisi oleh T-02, yang dulu dijalankan lebih dulu di database yang sama. Urutan uji sudah diperbaiki. Ada 306 event diubah tetapi 267 penolakan, karena satu kiriman bisa memuat beberapa event.

**Jangan tulis "5 dari 5 jenis kecurangan terdeteksi" di proposal.** Yang bisa dibela: "94,1% pengambilan liar di atas ambang 15% tertangkap (64 dari 68) tanpa salah deteksi; dari seluruh pengambilan liar yang disisipkan 76,2% (64 dari 84), pada data simulasi".

## T-04 rute
Sepuluh rencana, jarak dari OSRM. Hemat rata-rata **41,07%** (14,15-54,56%) dibanding urutan kunjungan tanpa optimasi. Angka lama 53,12% tidak berlaku.

Tangki sekarang tidak terisi minyak yang tidak pernah disetor, jadi titik per rencana lebih sedikit (7-20), dan rute pendek lebih sulit dihemat. **Belum boleh dipakai di proposal,** karena lokasi SWK masih acak.

## T-05 prediksi
| Ukuran | Rata-rata meleset | Median | Pasangan |
|---|---|---|---|
| **Waktu mencapai 70% (ambang angkut)** | **17,66 jam** | **4,58 jam** | 171 |
| Waktu penuh (100%, diekstrapolasi) | 24,50 jam | 15,34 jam | 159 |
| Pengangkutan berikutnya | 27,92 jam | - | 153 |

- Angka lama 11,89 jam tidak berlaku. Tanpa kecurangan hasilnya 12,87 jam (median 2,85), jadi pengambilan liar memang memperburuk prediksi.
- Rata-rata jauh di atas median karena ada beberapa tebakan yang sangat meleset, paling jauh 746,75 jam. Tulis keduanya di proposal.
- **Skrip ukurnya ikut diperbaiki.** Tangki dikuras begitu menyentuh 70%, sering sebelum laporan level berikutnya. Skrip lama hanya membaca laporan level, sehingga hampir semua pasangan hilang. Sekarang isi yang tercatat sesaat sebelum pengurasan ikut dibaca.

## Angka lain yang terdampak
| | Sebelum (data demo, 7 hari) | Sesudah (data uji, 14 hari) |
|---|---|---|
| Setoran diterima | 7.383 L | 13.593 L |
| Volume pengangkutan | 16.185 L (**219%** dari setoran) | 12.409 L (**91%** dari setoran) |

- **Batch:** semua 668 pengangkutan simulasi masuk satu batch uji, 12.397 L. Dua puluh satu di antaranya 0 L, berasal dari pengurasan palsu. Selisih 12 L dengan tabel di atas berasal dari satu pengangkutan yang sudah ada di batch bawaan seeder.
- **Liter terjual** kini tidak lagi dua kali lipat setoran. Namun untuk satu bulan, kolom "Terjual" masih bisa melebihi "Terkumpul" kalau minyak bulan sebelumnya dijual bulan itu. Di data uji: 12.397 L terjual dari 11.514 L terkumpul di Desember. Hitungannya tidak diubah.

## Uji lain setelah perubahan
| Uji | Hasil |
|---|---|
| Tes otomatis web | 250 tes: 248 lulus, 2 dilewati |
| Tes analitik dan simulator | 12 lulus dan 4 dilewati; 27 lulus |
| T-02 integritas | 200 dari 200 payload palsu ditolak |
| T-06 hak akses | 45 pemeriksaan, 0 gagal. Percobaan pertama gagal 1 karena skripnya masih membaca CSV berpemisah koma |
| T-07 performa | 48 titik peta tampil dalam 0,58-1,02 detik. Ingest 50 event median 332 ms, maksimum 432 ms |
| T-09 rekomendasi | 100% cocok |

## Data demo yang baru
Diisi ulang 25 Desember pukul 01.26 WIB: 48 mesin x 7 hari, 24.437 event, 0 duplikat, 0 ditolak.

| | Sebelum | Sesudah |
|---|---|---|
| Anomali terbuka | 193 | **148** |
| - Level turun tanpa pengurasan | 48 (semuanya salah) | 22 |
| - Setoran bercampur air berulang | 47 | 48 |
| - Setoran melebihi batas wajar | 47 | 44 |
| - Pengurasan tanpa penurunan level | 41 | 28 |
| - Autentikasi gagal | 10 | 6 |
| Setoran diterima | 7.383 L | 6.514 L |
| Volume pengangkutan | 16.185 L (219%) | 6.212 L (95%) |
| Rencana angkut | 2 | 2 baru, isinya sama |

Ke-48 mesin **masih** punya anomali tinggi, sekarang karena setoran bercampur air. Prioritas mesin karena itu belum membedakan mana yang dicek dulu.

## Belum dicek
- T-08 (Wokwi) dan perangkat fisik.
- Pengambilan liar di lapangan. Frekuensi dan ukurannya masih asumsi.
- CSV hanya diperiksa lewat program, belum dibuka langsung di Microsoft Excel.

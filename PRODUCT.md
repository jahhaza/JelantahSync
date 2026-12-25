# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- **Admin DISKOP (utama):** staf Dinas Koperasi Kota Surabaya. Harus langsung tahu mesin mana yang perlu diangkut hari ini dan anomali mana yang diperiksa dulu. Juga mengelola data master, membuat rencana angkut, dan membaca laporan.
- **Operator SWK:** petugas DISKOP di Sentra Wisata Kuliner. Mendaftarkan pedagang dan kartu, serta memantau mesin di SWK yang ditugaskan kepadanya saja.
- **Collector:** petugas angkut. Memakai web di HP saat di jalan: melihat titik berikutnya, membuka navigasi, dan mengonfirmasi pengambilan bila mesin tidak mencatatnya.
- **Juri hackathon (audiens sampai penilaian selesai):** menilai kelayakan dan kebaruan lewat demo dan tangkapan layar.
- **Tidak login:** pedagang (cukup menempelkan kartu di mesin) dan offtaker (pembeli jelantah).

## Product Purpose

DISKOP berencana menempatkan mesin pengumpul minyak jelantah di SWK, tetapi belum punya sistem untuk mencatat, memverifikasi, dan memantau setoran serta pengangkutannya. JelantahSync menerima data dari mesin, menampilkan kondisinya di peta, menyusun rute angkut, dan mencatat asal-usul jelantah sampai ke pembeli.

Berhasil bila Admin DISKOP bisa memutuskan pengangkutan hari itu tanpa membuka mesin satu per satu, dan setiap batch yang dijual bisa ditelusuri kembali ke setorannya.

## Positioning

Ketertelusuran yang terverifikasi: setiap liter bisa ditelusuri dari pedagang, mesin, pengangkutan, sampai pembeli. Data mesin bertanda tangan digital, tetap tercatat saat sinyal hilang, dan event mentahnya tidak pernah diubah.

Pendukung, bukan inti: prediksi waktu penuh dan rute teroptimasi, serta protokol perangkat yang terbuka untuk mesin dari vendor lain.

## Operating Context

- 48 mesin di 48 SWK. Alur harian: periksa rekomendasi, buat rencana angkut, collector mengangkut, mesin mencatat pengurasan, hasilnya masuk batch, batch dijual ke offtaker.
- Collector bekerja di HP, halamannya harus nyaman mulai lebar 360 px.
- Waktu ditampilkan dalam WIB.
- **Belum diketahui:** kapan, di perangkat apa, dan selama apa Admin DISKOP memakai sistem ini. Tanyakan ke DISKOP sebelum pilot.

## Capabilities and Constraints

- Aplikasi internal, seluruh isinya di balik login, dengan tiga peran dan hak akses berbeda.
- Istilah tetap: SWK, mesin, setoran, pengangkutan, batch, offtaker, collector, anomali. Kondisi mesin: Aman (di bawah 50%), Waspada (50 sampai di bawah 80%), Penuh (80% ke atas), Offline (tidak terhubung lebih dari 6 jam).
- Konfirmasi manual oleh collector hanya cadangan, dan selalu memunculkan anomali tingkat rendah.
- Rekomendasi Kebijakan belum aktif: "Tersedia setelah data pilot terkumpul".
- Belum ada node fisik; uji Wokwi (T-08) lulus pada 26 Desember 2026.
- Prioritas: demo untuk juri dulu, lalu pilot di 1 SWK. Keputusan desain untuk demo tetap harus layak dipakai petugas saat pilot.
- **Belum diputuskan DISKOP:** kapasitas tangki (asumsi 40 L), kapasitas kendaraan (asumsi 200 L), aturan penukaran poin, dan lokasi depot.

## Brand Commitments

- Nama JelantahSync, dengan logo di `web/public/logo/`. Bentuk logo tidak boleh diubah.
- Slogan: "Lacak jelantah, dari mesin sampai pembeli."
- Semua teks Bahasa Indonesia, termasuk pesan error. Lugas, tanpa istilah teknis.
- Aturan visual yang berlaku dicatat di `design-system/jelantahsync/OVERRIDES.md`.

## Evidence on Hand

- Hasil uji T-01 sampai T-09: `docs/test-reports/`. Laporan terbaru yang berlaku: `2026-12-25-uji-pengambilan-liar.md`.
- Semua data mesin saat ini SIMULASI. Nama dan koordinat di `docs/data/swk.csv` dari peta; jumlah pedagang masih ASUMSI.
- Belum ada pengguna nyata, testimoni, data pilot, atau penjualan. Jangan dikarang.

## Product Principles

1. **Keputusan dulu, data kemudian.** Setiap layar menjawab apa yang harus dilakukan sebelum menampilkan rinciannya.
2. **Asal-usul harus bisa diperiksa.** Angka penting bisa ditelusuri sampai ke mesin, setoran, dan waktunya.
3. **Jujur soal sumber data.** Perkiraan dan asumsi ditandai di layar. Data simulasi ditandai di database, ekspor CSV (kolom Jenis: VIRTUAL), laporan uji, dan proposal, tidak lagi di halaman (keputusan 26 Des 2026).
4. **Tetap berguna saat sesuatu gagal.** Mesin offline, peta mati, atau layanan analitik mati tidak boleh menghentikan pekerjaan.
5. **Layak di lapangan, bukan hanya di demo.** Petugas memakainya sambil bekerja.

## Accessibility & Inclusion

Kontras teks minimal 4,5:1, status tidak hanya dibedakan warna, bisa dipakai penuh dengan keyboard dengan fokus yang terlihat, target sentuh 44 px di HP, `prefers-reduced-motion` dihormati, dan halaman tidak bergulir ke samping.

# Pengecualian terhadap MASTER.md

Arahan pemilik proyek dan gambar referensi menang atas MASTER.md. Selain daftar ini, MASTER.md berlaku.

| Aturan MASTER.md | Yang dipakai | Alasan |
|---|---|---|
| Tombol utama hijau `#22C55E` | Biru tua `navy-800` | Warna status hanya untuk status |
| Latar gelap `#0F172A` | Latar `slate-100`, permukaan dan menu samping putih | Arahan pemilik, mengikuti referensi |
| Fira Code + Fira Sans | Barlow (`font-sans`) untuk isi, Barlow Semi Condensed (`font-display`) untuk judul dan angka besar, angka tabular | Arahan pemilik: karakter huruf rambu. Dari `@fontsource`, tanpa CDN |
| Glassmorphism, blur, kartu terangkat saat hover | Permukaan rata, border 1px, bayangan halus hanya untuk panel yang mengambang | Bersih dan tegas |
| Pola landing (hero, CTA demo) | App shell: menu samping, bilah atas, isi | Aplikasi internal wajib login |
| Primary `#1E293B` | Skala `navy` di `web/tailwind.config.js` | Warna utama biru tua |

Tidak ada pengecualian untuk aksesibilitas: kontras 4.5:1, status = ikon atau angka + teks + warna, fokus terlihat,
target sentuh 44px di HP, `prefers-reduced-motion`, tanpa scroll horizontal halaman di HP.

## Aturan yang dijaga tes (`web/tests/Feature/Ui/DesignSystemTest.php`)

Halaman yang sudah dirombak wajib memakai komponen bersama. Halaman yang belum tercatat di `BELUM_DIROMBAK` pada tes itu, dan daftarnya harus habis.

| Kebutuhan | Komponen |
|---|---|
| Header halaman | `<x-page title subtitle>` dengan slot `stats` dan `actions`: bilah putih membulat, judul di kiri, angka di tengah, aksi di kanan |
| Angka ringkasan di header | `<x-stats items label>`: kolom sama lebar, label di atas, garis tipis di antaranya, hanya angka utama yang berwarna. Isi keempat `true`: tidak tampil di HP |
| Tab berjumlah | `<x-tabs items model active>`, `client` untuk tab tanpa permintaan ke server, `rata` untuk panel sempit (berbagi lebar penuh, tanpa scroll). Pilihan aktif berupa pil biru tua |
| Tangki kecil di baris | `<x-tangki pct status>`, persennya tetap ditulis |
| Filter | `<x-filters placeholder active>` berisi `<x-select>`. Di bawah 1024px dropdown-nya terlipat di balik tombol saring, kecuali sedang dipakai atau diberi `terbuka` |
| Dropdown | `<x-select wire:model label all options>`: tombol dan panel yang sama di semua ukuran layar, di HP selebar tombolnya; kotak cari bila pilihan lebih dari 8. Jangan menulis `<select>` di halaman |
| Tabel | `<x-table columns sort dir>`, `<x-cell-title>`, `<x-level>`, `<x-row-menu>`, trait `SortsAndPaginates` |
| Pagination | `<x-pagination page>` |
| Badge | `<x-status>` untuk kondisi mesin, `<x-badge tone>` untuk yang lain |
| Tombol | `<x-button variant>`: `primary` (satu per halaman atau panel), `secondary`, `danger` |
| Keadaan kosong | `<x-empty title icon>` |
| Angka dan waktu | `App\Support\Format`: desimal koma, "24 Des 01.49" (WIB), minggu "21–27 Des" |

- **Laporan Bulanan**: header tanpa kartu (`<x-page polos>`) dan tiga kartu ringkasan (`<x-ringkasan-laporan>`, `<x-cincin>`). Cincin "Sudah terjual" menelusuri setoran bulan itu ke batch yang terjual; jangan diganti `sold_l / volume_l`, karena `sold_l` memakai volume pengangkutan dan hasilnya bisa lewat 100%.
- **Aksen** (`aksen` di `web/tailwind.config.js`, `--aksen` di CSS): kuning logo `#E9B44C`, hanya di dua tempat: garis kiri menu aktif dan ikon tambah di tombol utama. Bukan untuk judul halaman, tab, teks, latar tombol atau kartu, status, tingkat anomali, marker, legenda, atau isi tangki. Selalu hiasan tambahan, bukan satu-satunya penanda.
- **Teks** (`web/tailwind.config.js`): label dan keterangan 14 px bobot 500 (`xs`, ukuran terkecil); isi dan tabel 15 px (`sm`); tombol, tab, dan nama 16 px bobot 600 (`kuat`); isi besar dan input di HP 16 px (`base`); judul panel 20 px (`lg`); judul halaman 28 px (`xl`, hanya `h1`); angka utama header 32 px (`2xl`, hanya `<x-stats>`). Barlow Semi Condensed hanya untuk judul dan angka besar, 20 px ke atas. Jangan memakai `font-semibold` di halaman: Barlow 600 di bawah 16 px kehilangan celah titik huruf i di layar skala 125%. Penekanan di tengah kalimat dan pilihan yang aktif memakai `font-medium`. Tanpa huruf kapital semua, kecuali sumber mesin (VIRTUAL, FISIK).
- **Jarak**: kelipatan 4 px: 4, 8, 12, 16, 24, 32, 48, 64.
- **Istilah kondisi**: Aman, Waspada, Penuh, Offline. Jangan menyebut warnanya.
- **Kata yang tidak boleh tampil**: demo, simulasi, asumsi, dummy, placeholder; dijaga tes. Mesin simulator disebut VIRTUAL: tidak ditandai di header (keputusan 26 Des 2026). Kalau sumber mesin campuran, tabel memberi badge pada mesin yang sumbernya tidak umum, popup peta menulis VIRTUAL, dan dashboard menampilkan sakelar penyaring.
- **Tabel**: bergulir bersama halaman, header menempel, angka rata kanan. Nilai yang sama untuk hampir semua baris tidak ditulis di tabel, hanya di detail.
- **Lebar layar**: di bawah 1024px baris tabel menjadi satu blok berpemisah garis. Judul dulu, lalu `cell-kode` (keterangan tanpa label), `cell-polos` (nilai yang jelas tanpa label), `cell-baris` (label dan nilai sebaris); `cell-sembunyi` hanya tampil di laptop dan isinya wajib ada di halaman lain; menu samping menetap mulai 1280px (260px, atau 72px saat dilipat), di bawahnya menjadi laci.
- **Dashboard**: peta memenuhi layar sampai bawah dengan tile diredupkan, panel mengambang berisi dua tab (Angkut, Anomali), maksimal 5 item; perkiraan jam penuh ditulis di baris Angkut. Angka utama di header adalah mesin yang perlu diangkut hari ini; Mesin penuh hanya ditulis kalau di atas 0, karena sudah ada di legenda. Penanda VIRTUAL sekaligus saklar (`.saklar`, `role="switch"`) untuk menyertakan mesin virtual, hanya kalau sumbernya campuran, setinggi tombol.
- **Gerak**: satu standar, semuanya ease-out, di `app.css`: `--gerak` 250 ms (bawaan Tailwind juga). Pengecualian: panel dropdown dan menu titik tiga buka 150 ms dan tutup 100 ms (fade + skala 0,96 dari arah tombol), efek tekan 100 ms. Jangan menulis `duration-*` atau `ease-*` di halaman. Utamakan transform dan opacity. `prefers-reduced-motion` mematikan semuanya, termasuk geseran peta.
- **Sorotan bergeser** (`web/resources/js/panel.js`): pil tab dan kartu menu aktif digambar `::after`, lalu digeser dari posisi lama. Jangan memberi `z-index` negatif yang menetap pada menu aktif: item jadi tidak bisa diklik.
- **Panel melayang** (`popover`): posisinya ditulis JS, jadi wajib `wire:ignore` atau `wire:ignore.self`, supaya poll tidak menghapusnya.
- **Animasi halaman** (`web/resources/js/motion.js`, GSAP dan Lenis): `data-masuk` untuk elemen yang muncul saat halaman dibuka, `data-gulir` pada pembungkus halaman panjang (Laporan, Rekomendasi Kebijakan, Metrik SWK), `data-muncul` untuk isi di bawah layar pada halaman itu, `card-angkat` untuk kartu yang naik saat hover. Tidak ada yang terulang saat poll atau update Livewire.
- **Jangan** memberi `data-masuk` pada panel rekomendasi di dashboard: terukur menambah jeda sekitar 200 ms pada kunjungan pertama.
- **Gaya menu samping**: latar putih; halaman aktif berupa kartu putih (garis tipis dan bayangan `shadow-kartu`), judul grup berlatar `slate-100`, submenu menjorok dan berikon. Tanpa petunjuk pintasan keyboard.
- **Menu samping**: status lipat ada di `<html data-lipat>` dan `localStorage` (`menu-lipat`), dipasang skrip kecil di `layouts/app` sebelum menu digambar. Hanya grup halaman aktif yang terbuka, dan membuka satu grup menutup yang lain. Badge merah hanya untuk anomali terbuka.
- **Melipat menu** (`web/resources/js/menu.js`): tata letak dihitung di awal dan akhir saja. Jangan menganimasikan `width` atau `padding`: terukur membuat 10 dari 51 frame lebih lama dari 33 ms. Jangan pula menggeser sel tabel satu per satu; hasilnya lebih lambat lagi.
- **Peta di HP**: selama belum diperbesar (zoom di bawah 13), angka hanya di marker Penuh dan sisanya titik kecil; diperbesar, semua angka muncul.
- **Logo**: gelombangnya mengalir di menu samping dan bilah atas HP (`arus`), diam di halaman masuk.
- **Peta**: selalu mulai dari 72 px di bawah menu, jadi ukurannya tetap saat menu dilipat. Marker diperbarui di tempat saat poll, tidak dibuat ulang.
- **Nilai 0** untuk Penuh dan Offline tampil pudar di header dan legenda.
- **Halaman masuk**: ilustrasi panel kiri (`<x-jejak>`) memakai lengkung gelombang logo sebagai permukaan minyak; hanya di layar mulai 1024px. Animasi pembuka 1,2 detik di `app.css` (`data-buka`) hanya saat halaman dimuat penuh.

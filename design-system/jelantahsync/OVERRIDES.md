# Pengecualian terhadap MASTER.md

Arahan pemilik proyek dan gambar referensi menang atas MASTER.md. Selain daftar ini, MASTER.md berlaku.

| Aturan MASTER.md | Yang dipakai | Alasan |
|---|---|---|
| Tombol utama hijau `#22C55E` | Biru tua `navy-800` | Warna status hanya untuk status |
| Latar gelap `#0F172A` | Latar `slate-100`, permukaan dan menu samping putih | Arahan pemilik, mengikuti referensi |
| Fira Code + Fira Sans | Public Sans untuk judul dan isi, angka tabular | Satu font sans, tanpa monospace |
| Glassmorphism, blur, kartu terangkat saat hover | Permukaan rata, border 1px, bayangan halus hanya untuk panel yang mengambang | Bersih dan tegas |
| Pola landing (hero, CTA demo) | App shell: menu samping, bilah atas, isi | Aplikasi internal wajib login |
| Primary `#1E293B` | Skala `navy` di `web/tailwind.config.js` | Warna utama biru tua |

Tidak ada pengecualian untuk aksesibilitas: kontras 4.5:1, status = ikon atau angka + teks + warna, fokus terlihat,
target sentuh 44px di HP, `prefers-reduced-motion`, tanpa scroll horizontal halaman di HP.

## Aturan yang dijaga tes (`web/tests/Feature/Ui/DesignSystemTest.php`)

Halaman yang sudah dirombak wajib memakai komponen bersama. Halaman yang belum tercatat di `BELUM_DIROMBAK` pada tes itu, dan daftarnya harus habis.

| Kebutuhan | Komponen |
|---|---|
| Header halaman | `<x-page title subtitle simulasi>` dengan slot `stats` dan `actions` |
| Tab berjumlah | `<x-tabs items model active>`, `client` untuk tab tanpa permintaan ke server, `rata` untuk panel sempit (kolom sama lebar, tanpa scroll) |
| Tangki kecil di baris | `<x-tangki pct status>`, persennya tetap ditulis |
| Filter | `<x-filters placeholder active>` berisi `<x-select>` |
| Tabel | `<x-table columns sort dir>`, `<x-cell-title>`, `<x-level>`, `<x-row-menu>`, trait `SortsAndPaginates` |
| Pagination | `<x-pagination page>` |
| Badge | `<x-status>` untuk kondisi mesin, `<x-badge tone>` untuk yang lain |
| Tombol | `<x-button variant>`: `primary` (satu per halaman atau panel), `secondary`, `danger` |
| Keadaan kosong | `<x-empty title icon>` |
| Angka dan waktu | `App\Support\Format`: desimal koma, "24 Des 01.49" (WIB), minggu "21–27 Des" |

- **Teks**: 12, 14, 16, 20 px (`xs`, `sm`, `base`, `xl`).
- **Jarak**: kelipatan 4 px: 4, 8, 12, 16, 24, 32, 48, 64.
- **Istilah kondisi**: Aman, Waspada, Penuh, Offline. Jangan menyebut warnanya.
- **SIMULASI**: satu penanda di header. Kalau sumber mesin campuran, tabel memberi badge pada mesin yang sumbernya tidak umum, dan popup peta menulis SIMULASI pada mesin simulasi.
- **Tabel**: bergulir bersama halaman, header menempel, angka rata kanan. Nilai yang sama untuk hampir semua baris tidak ditulis di tabel, hanya di detail.
- **Lebar layar**: di bawah 1024px baris tabel menjadi kartu; menu samping menetap mulai 1280px (260px, atau 72px saat dilipat), di bawahnya menjadi laci.
- **Dashboard**: peta memenuhi layar sampai bawah dengan tile diredupkan, panel mengambang berisi satu daftar bertab, maksimal 5 item. Angka utama di header adalah mesin yang perlu diangkut hari ini. Penanda SIMULASI sekaligus kotak centang untuk menyertakan data simulasi.
- **Gerak**: satu durasi dan easing untuk semua, `--gerak` di `app.css` (250 ms, bawaan Tailwind juga). Jangan menulis `duration-*` atau `ease-*` di halaman. Utamakan transform dan opacity. `prefers-reduced-motion` mematikan semuanya, termasuk geseran peta.
- **Animasi halaman** (`web/resources/js/motion.js`, GSAP dan Lenis): `data-masuk` untuk elemen yang muncul saat halaman dibuka, `data-gulir` pada pembungkus halaman panjang (Laporan, Rekomendasi Kebijakan, Metrik SWK), `data-muncul` untuk isi di bawah layar pada halaman itu, `card-angkat` untuk kartu yang naik saat hover. Tidak ada yang terulang saat poll atau update Livewire.
- **Jangan** memberi `data-masuk` pada panel rekomendasi di dashboard: terukur menambah jeda sekitar 200 ms pada kunjungan pertama.
- **Menu samping**: status lipat ada di `<html data-lipat>` dan `localStorage` (`menu-lipat`), dipasang skrip kecil di `layouts/app` sebelum menu digambar. Hanya grup halaman aktif yang terbuka, dan membuka satu grup menutup yang lain. Badge merah hanya untuk anomali terbuka.
- **Melipat menu** (`web/resources/js/menu.js`): tata letak dihitung di awal dan akhir saja. Jangan menganimasikan `width` atau `padding`: terukur membuat 10 dari 51 frame lebih lama dari 33 ms. Jangan pula menggeser sel tabel satu per satu; hasilnya lebih lambat lagi.
- **Peta**: selalu mulai dari 72 px di bawah menu, jadi ukurannya tetap saat menu dilipat. Marker diperbarui di tempat saat poll, tidak dibuat ulang.
- **Nilai 0** untuk Penuh dan Offline tampil pudar di header dan legenda.

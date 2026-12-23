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

## Pola halaman

- **Bilah atas** (`<x-page>`): judul, ringkasan (`stats`), lalu paling banyak satu tombol utama di kanan.
- **Dashboard**: peta mengisi bidang utama, latar peta diredam, panel mengambang di atasnya. Di HP panel mengalir di bawah peta.
- **Marker**: lingkaran warna status berisi persen isi; mesin offline memakai ikon.
- **Tangki** (`<x-tank>`): pengenal visual kartu mesin, garis putus-putus = ambang penuh.
- **Tabel** (`.data-table`): tab kondisi berjumlah, bilah filter, header menempel, aksi lain di `<x-row-menu>`. Di bawah 1024px tiap baris menjadi kartu.
- **Keadaan khusus**: kosong menjelaskan langkah berikutnya, memuat memakai `wire:loading`, gagal memberi tombol muat ulang.

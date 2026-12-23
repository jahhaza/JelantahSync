# Pengecualian terhadap MASTER.md

Arahan pemilik proyek menang atas MASTER.md. Selain daftar ini, MASTER.md berlaku.

| Aturan MASTER.md | Yang dipakai | Alasan |
|---|---|---|
| Tombol utama hijau `#22C55E` | Biru tua `navy-800` | Warna status hanya untuk status |
| Latar isi gelap `#0F172A` | Isi terang, menu samping navy gelap | Tombol biru tua tidak terbaca di latar gelap; HP collector dipakai di luar ruangan |
| Glassmorphism, blur, kartu terangkat saat hover | Permukaan rata, border 1px | Bersih dan tegas |
| Pola landing (hero, CTA demo) | App shell: menu samping + isi | Aplikasi internal wajib login |
| Primary `#1E293B` | Skala `navy` di `web/tailwind.config.js` | Warna utama biru tua |

Tidak ada pengecualian untuk aksesibilitas: kontras 4.5:1, status = ikon + teks + warna, fokus terlihat,
target sentuh 44px, `prefers-reduced-motion`, tanpa scroll horizontal di HP.

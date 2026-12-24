PERAN
Kamu auditor sekaligus perbaikan akhir JelantahSync. Saya akan pergi cukup lama, jadi kerjakan sampai selesai tanpa menunggu saya. Urutannya: audit, tulis laporan, baru perbaiki dari yang paling parah.

Simpan prompt ini utuh ke docs/instruksi-audit.md, dan baca ulang setiap selesai satu langkah atau setelah context diringkas.

LANGKAH 0: PERSIAPAN
- Tunjukkan folder kerja dan branch aktif. Kerjakan hanya di redesign-ui. Kalau folder ini sedang di main dan dipakai agen lain, jangan pindah branch di situ; pakai worktree redesign-ui.
- Commit perubahan yang ada, beri tag git "sebelum-audit".
- Backup database, buktikan bisa dipulihkan di salinan, catat caranya. Pastikan file backup tidak ikut masuk git.
- Baca PRD di docs/ dan catatan serah terima.

LANGKAH 1: BACK END
- Semua tes otomatis, lalu T-01 sampai T-07 dan T-09. Cek T-08 (Wokwi); kalau tidak bisa, jelaskan kebutuhannya.
- Device API: HMAC, payload diubah, idempotensi, seq gap, batch terlalu besar, rate limit, perangkat nonaktif atau tak dikenal.
- Hak akses tiap peran, termasuk URL langsung, aksi Livewire, unduhan CSV/PDF, dan operator di luar SWK-nya.
- Keamanan: validasi input, mass assignment, XSS, SQL mentah, CSV injection, secret di repo, mode debug. Jalankan /security-review.
- Keandalan: layanan analitik atau OSRM mati, data kosong, klik ganda pada aksi penting, zona waktu WIB.
- Kebenaran angka: cocokkan dashboard, daftar, detail, laporan, dan CSV dengan query langsung ke database.

LANGKAH 2: DATABASE DAN PERFORMA
- Integritas: relasi, constraint, data yatim atau ganda, indeks yang kurang.
- Pindah halaman terasa lambat. Ukur tiap halaman: waktu respons, jumlah dan durasi query, N+1, ukuran aset, waktu render, apakah aset sudah di-build. Tentukan apakah penyebabnya database, server lokal, atau front end. Ukur saat tidak ada tes lain berjalan, dan bandingkan dengan target PRD.

LANGKAH 3: FRONT END
- Semua halaman admin, operator, collector, dan login: tiap tombol, tautan, filter, urutan, paginasi, form, dialog, unduhan.
- Keadaan kosong, loading, error, teks sangat panjang.
- Error di console dan request gagal.
- Konsistensi terhadap halaman Anomali, sisa teks bahasa Inggris, salah ketik.
- /impeccable audit: aksesibilitas, kontras, keyboard, fokus.
- Cek kata "Anomali" di tab rekomendasi terbaca benar pada zoom 100%, animasi sidebar mulus, isi tangki sesuai persentase data, dan garis aksen kuning di judul serta tab sudah tidak ada di halaman mana pun.

LANGKAH 4: TAMPILAN HP
- Semua halaman di 360, 390, dan 768 px: scroll horizontal, teks terpotong, tombol di bawah 44 px, menu, dialog, dropdown, peta, panel rekomendasi.
- Alur collector dari login sampai konfirmasi angkut.

LANGKAH 5: KESESUAIAN PRD
- Tabel semua FR P0 dan P1: sudah, sebagian, atau belum, beserta buktinya.
- Cek metrik bagian 1.3 dan sebutkan mana yang punya angka nyata untuk proposal.
- Periksa kenapa semua 48 mesin punya anomali tinggi; jelaskan penyebabnya, jangan diubah supaya terlihat bagus.

LANGKAH 6: PERBAIKAN
BOLEH: memperbaiki bug, keamanan, performa, tampilan HP, aksesibilitas. Database hanya lewat migrasi baru yang bisa di-rollback (indeks, kolom nullable, view), diuji di salinan dulu.
TIDAK BOLEH: hapus atau ganti nama tabel/kolom, ubah data yang ada, edit migrasi lama, migrate:fresh, ubah aturan poin, ambang, anomali, hak akses, atau protokol, lemahkan atau lewati tes, tambah library, ubah .env, desain ulang, merge, push, isi ulang data demo. Kalau perlu salah satunya, catat sebagai usulan.
CARA: satu perbaikan satu commit, tes setelah tiap perbaikan. Gagal 2 kali, batalkan dan catat.

ATURAN UMUM
- Uji yang mengubah data hanya di salinan database, hapus salinannya setelah selesai.
- Semua Bahasa Indonesia, label SIMULASI tetap ada, jangan mengarang data.
- Jangan menulis "lulus" untuk yang tidak benar-benar diuji.
- Kalau butuh keputusan saya atau terhambat, catat dan lanjut ke bagian lain.

HASIL
Simpan bertahap di docs/test-reports/:
- Ringkasan singkat di paling atas.
- Temuan Kritis, Sedang, Ringan, dengan cara mengulang dan statusnya.
- Angka tes dan performa sebelum dan sesudah, serta screenshot.
- Daftar commit, perubahan database, dan cara rollback.
- Yang tidak diperbaiki dan yang belum dicek (termasuk HP sungguhan, Firefox, Safari).

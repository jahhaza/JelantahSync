# Rencana Perbaikan Hasil Review PR #1

Sumber: review "request changes" PR #1 (22 Des 2026). Dikerjakan planner di branch `fix/pr1-review` (di atas `feat/jelantahsync-mvp`). Setiap butir ditutup dengan test yang membuktikan perbaikannya.

## Wajib (memblokir merge)
- [x] **F0 Pendaftaran publik ditutup.** Hapus rute/tampilan `register` dan test Breeze-nya; default `users.role` jadi `collector` (migrasi baru). Test: `GET /register` → 404.
- [x] **F1 Ingestion atomik.** Insert `device_events` + `EventRecorder::record()` per event dalam satu `DB::transaction`. Test: recorder melempar exception → baris event tidak tersimpan, kirim ulang → `ack` (bukan `duplicate`) dan setoran tercatat.
- [x] **F2 Validasi silang drain.** Pickup hanya dicatat bila kartu collector aktif + `button_pressed = true`; selain itu anomali `DRAIN_UNAUTHORIZED` (high) dan tidak ada pickup. Test: kartu pedagang, kartu tak dikenal, tombol tidak ditekan.
- [x] **F3 Scope SWK operator di ekspor & laporan bulanan.** Ekspor (4 dataset) dan halaman `/reports/monthly` hanya memuat SWK milik operator. Test: operator SWK-001 hanya menerima baris SWK-001.
- [x] **F4 Batas nilai di API.** `weight_g`, `volume_ml`, `level_cm`, `level_before_cm`, `level_after_cm` ≥ 0. Test: berat negatif → `rejected`.
- [x] **F5 Test bisa diulang di mesin lain.** Fixture kunci simulator dibuat dari test vector di `tmp_path`; perbarui `DashboardTest` sesuai tampilan collector terbaru. Semua suite hijau.

## Sebaiknya (sebelum demo)
- [x] **F6** `.ai/IMPLEMENTATION-PLAN.md`: ganti path `/home/frank/...` ke path Windows tim.
- [x] **F7** Cek kartu ganda memakai UID yang sudah dinormalisasi (pesan validasi, bukan 500).
- [x] **F8** Badge sumber 4 jenis (SIMULASI/WOKWI/FISIK/VENDOR); `is_simulated` hanya untuk `simulator`/`wokwi`.
- [x] **F9** Form kartu bisa mendaftarkan kartu collector (admin).
- [x] **F11** `DEPOSIT_OUTLIER` per pedagang (riwayat dibatasi 100 setoran terakhir); jendela `WATER_REJECT_REPEAT` relatif terhadap `device_ts`.

## Tidak dikerjakan di sini
- F10/F12 (angka T-05, T-07, definisi T-03): keputusan isi proposal, dicatat untuk tim.
- Nit duplikat haversine dan struktur file DSS.

## Verifikasi akhir
`php artisan test`, `pytest` (analytics, simulator) hijau; ulangi bukti F0 di browser; simulator 48 × 2 hari tetap 0 hilang / 0 duplikat.

## Hasil (22 Des 2026)
- Pest 187 lolos / 2 skip; analytics pytest 12 lolos / 4 skip; simulator pytest 26 lolos (tanpa file kunci di mesin penulis).
- `GET /register` → 404 di server yang berjalan.
- Simulator 48 node × 2 hari (seed 42): 7.649 event = 7.649 tersimpan, 0 duplikat; 223 pickup sah, 0 `DRAIN_UNAUTHORIZED` (simulator memakai kartu collector + tombol).

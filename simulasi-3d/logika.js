// Logika alat RVM: urutan, ambang, dan rumus poin mengikuti firmware/sketch.
// Tambahan yang belum ada di firmware: cek wadah tolak penuh.

export const UKURAN = {            // cm; semua ASUMSI dari proporsi render CAD dengan lebar alat 60 cm
  lebar: 60, dalam: 60, tinggi: 130, meja: 85,
  tangki: { p: 35, d: 46, t: 25 }, // ruang dalam, sekitar 40 L
};
export const KAP = { tangki: 40, tolak: 14, tabung: 2.7 }; // liter; tabung = sampai lubang luapan
export const TUANG_MAKS = 3.5;     // liter per setoran di simulasi
export const DENSITAS = 0.91;      // g/ml, sketch.ino
export const POIN_PER_KG = 10;     // aturan poin awal di server
export const MUTU_MIN = 71;        // sketch.ino
export const BATAS_PENUH = 90;     // % tangki, sketch.ino
export const BATAS_KOSONG = 10;    // % tangki setelah dikosongkan, sketch.ino

const bulat = (n, d = 2) => Math.round(n * 10 ** d) / 10 ** d;
const SIAP = ['JELANTAHSYNC', 'Ready for RFID'];
const MATI = { hijau: false, merah: false };

export const persen = (m) => (m.tangki / KAP.tangki) * 100;
// Jarak sensor ke permukaan minyak: makin besar, makin kosong (kontrak Device API).
export const jarak = (m) => bulat(UKURAN.tangki.t * (1 - m.tangki / KAP.tangki), 1);

export function kelas(mutu) {
  if (mutu < MUTU_MIN) return 'ditolak';
  if (mutu <= 80) return 'sedang';
  return mutu <= 90 ? 'baik' : 'sangat baik';
}
// Sama dengan firmware dan server: poin dari berat, mutu hanya menentukan diterima atau ditolak.
export const poinAlat = (gram) => Math.round((POIN_PER_KG * gram) / 1000);

export const mesinBaru = (tangki = 12, tolak = 2) =>
  ({ mode: 'SIAP', tangki, tolak, tabung: 0, seq: 1024, acara: [] });

function catat(m, isi) {
  const e = { seq: m.seq++, ...isi };
  m.acara.unshift(e);
  return e;
}

/** Tiap fungsi mengubah m dan mengembalikan langkah animasi:
 *  { ms, ket, lcd?, led?, set?, alir?, fokus? }, set = nilai akhir bagian yang bergerak. */
export function tapKartu(m, jenis) {
  if (m.mode !== 'SIAP') return [];
  const tap = { ms: 900, ket: 'Kartu ditempelkan ke pembaca.', kartu: true, fokus: 'layar' };
  const tolak = (lcd, ket) => [tap,
    { ms: 2200, ket, lcd, led: { hijau: false, merah: true } },
    { ms: 300, ket: 'Alat siap dipakai.', lcd: SIAP, led: MATI }];

  if (jenis === 'petugas') {
    m.mode = 'PETUGAS';
    m.awalAngkut = jarak(m);
    return [tap, { ms: 1600, ket: 'Petugas dikenali. Pintu servis terbuka.', lcd: ['COLLECTOR MODE', 'Empty tank'],
      led: MATI, set: { pintu: 1 }, fokus: 'tangki' }];
  }
  if (jenis !== 'pedagang') return tolak(['ACCESS DENIED', 'Unknown RFID'], 'Kartu tidak terdaftar, alat tetap terkunci.');
  if (persen(m) >= BATAS_PENUH)
    return tolak(['TANK NEAR FULL', 'Deposit blocked'], `Tangki sudah ${Math.round(persen(m))}%. Setoran ditahan sampai diangkut.`);
  if (m.tolak + TUANG_MAKS > KAP.tolak)
    return tolak(['REJECT FULL', 'Call operator'], 'Wadah tolak hampir penuh. Petugas perlu mengosongkannya.');

  m.mode = 'SETOR';
  return [tap, { ms: 1100, ket: 'Pedagang dikenali. Tutup dibuka, timbangan dinolkan.',
    lcd: ['VENDOR VERIFIED', 'Pour used oil'], led: MATI, set: { tutup: 1 }, fokus: 'corong' }];
}

export function tuang(m, liter) {
  if (m.mode !== 'SETOR' || m.tabung > 0 || !(liter > 0)) return [];
  const total = Math.min(liter, TUANG_MAKS);
  m.tabung = bulat(Math.min(total, KAP.tabung));
  const luap = bulat(total - m.tabung);
  const l = [{ ms: 700 + 900 * m.tabung, ket: 'Minyak masuk lewat saringan dan ditahan katup di tabung.',
    set: { tabung: m.tabung }, alir: 'tuang', fokus: 'tabung' }];
  if (luap > 0) {
    m.tolak = bulat(m.tolak + luap);
    l.push({ ms: 1200 + 900 * luap, ket: `Tabung penuh. ${koma(luap)} L meluap ke wadah tolak dan tidak ikut ditimbang.`,
      set: { tolak: m.tolak }, alir: 'luap', fokus: 'tabung' });
  }
  l.push({ ms: 500, ket: 'Tutup alat, lalu tekan tombol selesai.', set: { tutup: 0 } });
  return l;
}

export function selesai(m, mutu) {
  if (m.mode === 'PETUGAS') return selesaiAngkut(m);
  if (m.mode !== 'SETOR' || m.tabung <= 0) return [];
  const ml = Math.round(m.tabung * 1000), gram = Math.round(ml * DENSITAS);
  const terima = mutu >= MUTU_MIN, sebelum = jarak(m), poin = terima ? poinAlat(gram) : 0;
  const lama = 900 + 1000 * m.tabung;

  if (terima) m.tangki = bulat(m.tangki + m.tabung);
  else m.tolak = bulat(m.tolak + m.tabung);
  m.tabung = 0;
  m.mode = 'SIAP';
  const acara = catat(m, {
    type: 'deposit', card_uid: '01020304', weight_g: gram, volume_ml: ml, density: DENSITAS, water_detected: false,
    accepted: terima, reject_reason: null, level_before_cm: sebelum, level_after_cm: jarak(m), device_points: poin,
  });
  return [
    { nama: 'Timbang', ms: 1300, ket: `Load cell membaca ${koma(gram / 1000)} kg, setara ${koma(ml / 1000)} L.`, fokus: 'tabung' },
    { nama: 'Cek mutu', ms: 1100, ket: `Skor mutu ${mutu}: ${kelas(mutu)}. Batas terima ${MUTU_MIN}.` },
    { nama: 'Putar talang', ms: 800, ket: terima ? 'Talang berputar ke tangki utama.' : 'Talang berputar ke wadah tolak.',
      set: { talang: terima ? 1 : -1 }, fokus: 'talang' },
    { nama: 'Buka katup', ms: lama, ket: terima ? 'Katup terbuka, minyak turun ke tangki utama.' : 'Katup terbuka, minyak turun ke wadah tolak.',
      lcd: terima ? ['DEPOSIT SUCCESS', `Points: ${poin}`] : ['OIL REJECTED', 'Quality < 71'],
      led: { hijau: terima, merah: !terima }, set: { katup: 1, tabung: 0, tangki: m.tangki, tolak: m.tolak },
      alir: terima ? 'terima' : 'tolak' },
    { nama: 'Catat setoran', ms: 900, ket: 'Setoran tercatat. Katup tertutup, alat siap dipakai lagi.', lcd: SIAP, led: MATI,
      set: { katup: 0, talang: 0 }, acara },
  ];
}

export function kosongkan(m) {
  if (m.mode !== 'PETUGAS' || (m.tangki === 0 && m.tolak === 0)) return [];
  const l = [];
  if (m.tangki > 0) {
    l.push({ ms: 1500 + 60 * m.tangki, ket: `${koma(m.tangki)} L dipindahkan ke drum petugas.`,
      set: { tangki: 0 }, alir: 'angkut', fokus: 'tangki' });
    m.tangki = 0;
  }
  if (m.tolak > 0) l.push({ ms: 900, ket: 'Wadah tolak ikut dikosongkan. Tekan tombol selesai.', set: { tolak: 0 } });
  m.tolak = 0;
  return l;
}

function selesaiAngkut(m) {
  if (persen(m) > BATAS_KOSONG)
    return [{ ms: 2000, ket: `Tangki masih ${Math.round(persen(m))}%. Pengangkutan belum bisa dicatat.`,
      lcd: ['NOT VERIFIED', 'Tank still filled'], led: { hijau: false, merah: true }, fokus: 'tangki' },
    { ms: 300, ket: 'Kosongkan tangki dulu, lalu tekan tombol selesai.', lcd: ['COLLECTOR MODE', 'Empty tank'], led: MATI }];
  m.mode = 'SIAP';
  const acara = catat(m, { type: 'drain', card_uid: '11223344', level_before_cm: m.awalAngkut, level_after_cm: jarak(m), button_pressed: true });
  return [
    { nama: 'Pastikan tangki kosong', ms: 1800, ket: 'Sensor memastikan tangki kosong. Pengangkutan tercatat.', lcd: ['PICKUP SUCCESS', 'Tank reset OK'],
      led: { hijau: true, merah: false }, acara },
    { nama: 'Tutup pintu servis', ms: 1400, ket: 'Pintu servis tertutup.', lcd: ['SERVICE CLOSED', 'System ready'], led: MATI, set: { pintu: 0 } },
    { ms: 300, ket: 'Alat siap dipakai.', lcd: SIAP }];
}

export const koma = (n, d = 2) => Number(n).toLocaleString('id-ID', { maximumFractionDigits: d });

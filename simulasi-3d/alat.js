// Model 3D alat RVM dari CAD tim (rvm.glb). Satuan cm: x kanan, y atas, z depan (sisi pengguna).
// Yang digambar di sini hanya yang tidak ada di CAD: minyak, kartu, jeriken, drum, isi layar, dan kabel.
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { MeshoptDecoder } from 'three/addons/libs/meshopt_decoder.module.js';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { UKURAN, KAP } from './logika.js';
import { BAGIAN, KABEL, JENIS } from './bagian.js';

const V = (x, y, z) => new THREE.Vector3(x, y, z);
const cat = (color, o = {}) => new THREE.MeshStandardMaterial({ color, roughness: 0.6, metalness: 0.05, envMapIntensity: 0.55, ...o });
const PZ = 14.5;                                    // sumbu tabung, corong, dan katup
const T = { x: 7.5, y: 11.2, z: -0.8, p: 37.4, d: 48.7 };    // badan tangki utama
const R = { x: -21, y: 11.2, z: 0.4, p: 12.6, d: 51 };       // badan tangki tolak
const TB = { r: 9.35, dasar: 68, kerucut: 0.75 };            // tabung ukur, liter di bagian kerucut
const MIRING = -Math.PI / 6;                        // papan tombol
const TALANG = 22 * Math.PI / 180, TUTUP = 61.96 * Math.PI / 180;

const PINTU = ['Pintu_Servis_Depan', 'Kaca_Inspeksi_PC', 'Handle_Kunci_T', 'Engsel_Pintu_Daun__1', 'Engsel_Pintu_Daun__2'];
const KONSOL = ['Boks_Tower_Atas', 'Panel_UI_Akrilik', 'Tutup_Corong_SS304', 'Karet_Seal_Tutup', 'Gagang_Tutup_SS', 'Gas_Spring_Tabung', 'Gas_Spring_Piston',
  ...['rfid', 'lcd', 'lampu', 'tombol', 'batal', 'buzzer'].flatMap((k) => BAGIAN[k].n)];

export async function bangunAlat() {
  const { scene: alat } = await new GLTFLoader().setMeshoptDecoder(MeshoptDecoder).loadAsync(new URL('./rvm.glb', import.meta.url).href);
  const simpul = Object.fromEntries(alat.children.map((n) => [n.userData.name ?? n.name, n]));
  const M = {
    cat: cat('#fff', { vertexColors: true }), logam: cat('#fff', { vertexColors: true, roughness: 0.38, metalness: 0.35 }),
    kaca: cat('#dfeff5', { transparent: true, opacity: 0.22, roughness: 0.08, depthWrite: false, side: THREE.DoubleSide }),
    hitam: cat('#1c2126'), rangka: cat('#414d5c'), merah: cat('#d92d20', { roughness: 0.35 }), krem: cat('#f0ead6', { roughness: 0.5 }),
    minyak: cat('#eb9d0c', { roughness: 0.25, emissive: '#b86a00', emissiveIntensity: 0.35 }),
  };
  M.logam.side = THREE.DoubleSide;
  const kotak = (n) => new THREE.Box3().setFromObject(simpul[n]);
  alat.updateMatrixWorld(true);
  for (const n of alat.children) {
    const besar = new THREE.Box3().setFromObject(n).getSize(V(0, 0, 0)).length() > 14;
    n.traverse((m) => { if (m.isMesh) { m.material = M[m.material.name]; m.castShadow = besar && m.material !== M.kaca; m.receiveShadow = true; if (m.material === M.kaca) m.renderOrder = 3; } });
  }
  // Bagian yang jadi tembus pandang di mode potongan punya bahan sendiri.
  const kulit = {};
  for (const [k, n] of [['tangki', 'Tangki_Utama_60L'], ['tolak', 'Tangki_Reject_12L'], ['kerucut', 'Kerucut_Bawah_SS304']])
    simpul[n].traverse((m) => { if (m.isMesh) { m.material = kulit[k] = m.material.clone(); m.renderOrder = 2; } });

  const pasang = (geo, bahan, p = [0, 0, 0], induk = alat, bayang = true) => {
    const m = new THREE.Mesh(geo, bahan);
    m.position.set(...p); m.castShadow = bayang; m.receiveShadow = true; induk.add(m);
    return m;
  };
  const balok = (p, l, t, d, bahan, induk, r) => pasang(r ? new RoundedBoxGeometry(l, t, d, 4, r) : new THREE.BoxGeometry(l, t, d), bahan, p, induk);
  const tabung = (p, r1, r2, t, bahan, induk) => pasang(new THREE.CylinderGeometry(r1, r2, t, 48), bahan, p, induk);
  const pipa = (titik, r, bahan, induk) => pasang(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(titik, false, 'centripetal'), 40, r, 20), bahan, [0, 0, 0], induk);

  // Bagian bergerak: dipindah ke grup dengan titik putar dari CAD
  const grup = (p, nama) => { const g = new THREE.Group(); g.position.set(...p); alat.add(g); g.updateMatrixWorld(true); for (const n of nama) g.attach(simpul[n]); return g; };
  const pintu = grup([28.9, 0, 33.35], PINTU);
  const tutup = grup([0, 92.45, 1.2], ['Tutup_Corong_SS304', 'Karet_Seal_Tutup', 'Gagang_Tutup_SS']);
  const talang = grup([0, 47.2, 0], ['Talang_Ayun_SS304', 'Poros_Diverter_8mm', 'Shaft_Coupler_5to8mm']);
  // Peredam gas: tabung berputar di meja, batangnya mengikuti tutup
  const PEGAS = V(13.2, 92.75, 3.5), UJUNG = V(13.2, 105.95, 7.85), arah0 = UJUNG.clone().sub(PEGAS).normalize();
  const pegas = grup(PEGAS.toArray(), ['Gas_Spring_Tabung']), batang = grup(UJUNG.toArray(), ['Gas_Spring_Piston']);
  const ujung0 = UJUNG.clone().sub(tutup.position), sumbuX = V(1, 0, 0);

  // Garis tepi pengganti panel yang dibuka di mode potongan
  const mTepi = new THREE.LineBasicMaterial({ color: '#36414f', transparent: true, opacity: 0.45 }), tepi = [];
  for (const n of ['Panel_Samping_Kanan', 'Pintu_Servis_Depan']) simpul[n].traverse((m) => {
    if (!m.isMesh) return;
    const g = new THREE.LineSegments(new THREE.EdgesGeometry(m.geometry, 40), mTepi);
    m.updateWorldMatrix(true, false); alat.add(g); g.applyMatrix4(m.matrixWorld); if (n[1] === 'i') pintu.attach(g);
    tepi.push(g);
  });

  // Minyak
  const isian = (y, m) => { const g = new THREE.Group(); g.position.set(0, y, PZ); g.add(m); m.castShadow = false; alat.add(g); return g; };
  const oKerucut = isian(61.2, tabung([0, 3.4, 0], TB.r, 1.3, 6.8, M.minyak, new THREE.Group()));
  const oTabung = isian(TB.dasar, tabung([0, 0.5, 0], TB.r, TB.r, 1, M.minyak, new THREE.Group()));
  const isi = (w) => { const g = new THREE.Group(); g.position.set(w.x, w.y, w.z); alat.add(g); balok([0, 0.5, 0], w.p, 1, w.d, M.minyak, g).receiveShadow = false; return g; };
  const oTangki = isi(T), oTolak = isi(R);

  // Isi layar, nyala lampu, dan kartu di papan tombol
  const hadap = (p, n = 0) => { const g = new THREE.Group(); g.position.set(...p); g.rotation.x = MIRING; g.translateZ(n); alat.add(g); return g; };
  const gambarLcd = document.createElement('canvas'); gambarLcd.width = 640; gambarLcd.height = 216;
  const texLcd = new THREE.CanvasTexture(gambarLcd); texLcd.colorSpace = THREE.SRGBColorSpace; texLcd.anisotropy = 8;
  const layar = hadap([7.5, 131.08, -14.26], 0.98);
  pasang(new THREE.PlaneGeometry(7.7, 2.6), new THREE.MeshBasicMaterial({ map: texLcd, toneMapped: false }), [0, 0, 0], layar, false);
  const led = {};
  for (const [k, x, warna] of [['hijau', 4.5, '#22ff66'], ['siaga', 8, '#ffffff'], ['merah', 11.5, '#ff2a1a']]) {
    led[k] = cat('#7d858b', { roughness: 0.25, emissive: warna, emissiveIntensity: k === 'siaga' ? 0.5 : 0 });
    const kap = pasang(new THREE.SphereGeometry(0.72, 24, 12, 0, Math.PI * 2, 0, Math.PI / 2), led[k], [0, 0, 0], hadap([x, 124.87, -9.61], 0.62), false); kap.rotation.x = Math.PI / 2;
  }
  const pembaca = hadap([-7.5, 131.3, -13.9]);
  const kartu = balok([0, 0, 3], 8.5, 5.4, 0.15, cat('#1E3F7A'), pembaca, 0.05); balok([-2.4, 0.9, 0.1], 1.6, 1.2, 0.05, cat('#E9B44C'), kartu); kartu.visible = false;

  // Jeriken dan drum petugas: hanya muncul saat dipakai
  const jeriken = new THREE.Group(); jeriken.position.set(9, 109, PZ + 2); alat.add(jeriken);
  balok([5, 4, 0], 9, 14, 7, M.krem, jeriken, 1); tabung([1.8, 12, 0], 1, 1.2, 2.6, M.merah, jeriken); balok([6, 11.8, 0], 5, 1, 1.4, M.krem, jeriken, 0.4);
  const drum = new THREE.Group(); drum.position.set(24, 0, 92); alat.add(drum);
  tabung([0, 24, 0], 15, 15, 48, cat('#2c4a78', { roughness: 0.5 }), drum); for (const y of [16, 32]) { const g = pasang(new THREE.TorusGeometry(15.1, 0.6, 10, 48), M.rangka, [0, y, 0], drum); g.rotation.x = Math.PI / 2; }
  pipa([V(-5.5, 27, -61), V(-5.5, 28, -52), V(-4, 50, -24), V(0, 58, -7), V(0, 46, 0)], 1.2, M.hitam, drum);

  // Aliran minyak: pipa tipis dan butir terang yang bergerak
  const jalur = {
    tuang: [V(3.6, 109, PZ + 2), V(1.2, 106, PZ + 1), V(0, 97, PZ), V(0, 84, PZ), V(0, 66, PZ)],
    terima: [V(0, 52, PZ), V(0, 49, PZ), V(4.6, 46.4, PZ), V(8.6, 44.4, PZ), V(9.4, 41, PZ), V(9.4, 13, PZ)],
    tolak: [V(0, 52, PZ), V(0, 49, PZ), V(-6, 45.6, PZ), V(-12, 43, PZ), V(-19, 40.4, PZ), V(-20.6, 36, PZ), V(-20.6, 13, PZ)],
    luap: [V(-8, 77.2, 11), V(-13, 77.2, 9), V(-16.2, 76.6, 7.6), V(-16.5, 73, 7.5), V(-16.5, 40, 7.5), V(-16.5, 13, 7.5)],
    angkut: [V(18.5, 27, 26), V(18.5, 27, 31), V(18.5, 28, 40), V(20, 50, 68), V(24, 58, 85), V(24, 46, 92)],
  };
  const aliran = {}, gButir = new THREE.SphereGeometry(0.75, 12, 8), mButir = new THREE.MeshBasicMaterial({ color: '#ffd36b' });
  for (const [k, titik] of Object.entries(jalur)) {
    const kurva = new THREE.CatmullRomCurve3(titik, false, 'centripetal'), g = new THREE.Group();
    // Di dalam selang dan pipa, butir digambar di atas segalanya supaya arahnya terlihat.
    const tertutup = k === 'luap' || k === 'angkut';
    if (!tertutup) pasang(new THREE.TubeGeometry(kurva, 48, 0.6, 12), M.minyak, [0, 0, 0], g, false);
    const b = new THREE.InstancedMesh(gButir, tertutup ? new THREE.MeshBasicMaterial({ color: '#ffb52e', depthTest: false, transparent: true }) : mButir, 14);
    b.frustumCulled = false; b.renderOrder = 9; g.add(b); g.visible = false; alat.add(g);
    aliran[k] = { g, b, kurva };
  }

  // Titik dan ukuran tiap komponen, dari kotak luarnya di CAD
  const pusat = {}, titik = {};
  for (const [k, b] of Object.entries(BAGIAN)) {
    const semua = b.n.map(kotak), gab = semua.reduce((a, c) => a.clone().union(c));
    pusat[k] = semua.map((c) => c.getCenter(V(0, 0, 0)));
    titik[k] = { v: pusat[k].length > 1 && k !== 'hx711' ? pusat[k][0] : gab.getCenter(V(0, 0, 0)), besar: gab.getSize(V(0, 0, 0)).length(), nama: b.nama };
  }
  Object.assign(titik, {
    corong: { v: V(-6, 92.6, PZ + 7), nama: 'Lubang tuang' }, tabung: { v: V(-5, 73, PZ + 8), nama: 'Tabung ukur' }, luapan: { v: V(-16.5, 60, 7.5), nama: 'Pipa luapan' },
    talang: { v: V(-3, 47.5, PZ + 4), nama: 'Talang putar' }, tangki: { v: V(18, 32, 23.6), nama: 'Tangki utama' }, tolak: { v: V(-21, 26, 25.9), nama: 'Tangki tolak' },
    salur: { v: V(-22, 117.9, -26.2), nama: 'Jalur kabel' },
  });

  // Kabel. CAD hanya punya jalur kabelnya, jadi rutenya disusun lewat jalur itu.
  const kabel = new THREE.Group(); alat.add(kabel);
  const DH = 117.9, DZ = -27.4, DV = -27.7;         // jalur mendatar (tinggi, kedalaman) dan jalur tegak (x)
  const PANEL = new Set(['otak', 'relai', 'osilator', 'modem', 'rtc', 'sd', 'psu', 'buck', 'aki', 'mcb', 'terminal']), ATAS = new Set(['rfid', 'lcd', 'lampu', 'tombol', 'batal', 'buzzer', 'darurat']);
  const loreng = document.createElement('canvas'); loreng.width = 32; loreng.height = 4;
  { const c = loreng.getContext('2d'); c.fillStyle = '#fff'; c.fillRect(0, 0, 32, 4); c.fillStyle = '#9aa3ae'; c.fillRect(20, 0, 12, 4); }
  const bahanKabel = {};
  for (const [j, [warna]] of Object.entries(JENIS)) for (const pasti of [0, 1]) bahanKabel[j + pasti] = { warna, pasti };
  const keJalur = (k, p, s) => { // titik dari komponen sampai masuk jalur mendatar
    if (PANEL.has(k)) return [p, V(p.x + s, p.y, DZ + 2.4), V(p.x + s, DH, DZ + 0.6)];
    if (ATAS.has(k)) return [p, V(p.x, p.y - 1, p.z - 5), V(p.x + s, DH + 1, -21), V(p.x + s, DH, DZ + 0.6)];
    const h = p.y + (k === 'ultrasonik' || k.startsWith('pelT') ? 6 : k === 'bocor' ? 2 : 0);
    const depan = k === 'bocor' ? [] : [V(p.x, h, p.z), V(p.x, h, DZ + 1.5 + s * 0.3)];
    return [p, ...depan, V(DV + s * 0.5, h, DZ + 0.4), V(DV + s * 0.5, 95, DZ + 0.4), V(DV + s * 0.5 + 1.5, DH, DZ + 0.6)];
  };
  const halus = (t) => { // sudut dibulatkan
    const o = [t[0]];
    for (let i = 1; i < t.length - 1; i++) {
      const a = t[i - 1], b = t[i], c = t[i + 1], r1 = Math.min(1.6, a.distanceTo(b) / 2.1), r2 = Math.min(1.6, b.distanceTo(c) / 2.1);
      if (r1 < 0.05 || r2 < 0.05) continue;
      o.push(b.clone().lerp(a, r1 / a.distanceTo(b)), b.clone().lerp(c, r2 / b.distanceTo(c)));
    }
    return [...o, t.at(-1)];
  };
  const seratKabel = KABEL.map(([a, z, jenis, pasti, i = 0], n) => {
    const s = ((n * 7) % 11 - 5) * 0.22, A = pusat[a][i], Z = pusat[z][z === 'buck' ? i : 0];
    let t;
    if (a === 'loadcell') t = [A, V(A.x - 3, A.y - 2, A.z), Z];
    else if (a === 'darurat') t = [A, V(-27, A.y, A.z), V(-27, 129, DZ + 2.4), V(Z.x, 129, DZ + 6), Z];
    else if (PANEL.has(a) && PANEL.has(z) && Math.abs(A.y - Z.y) < 3) t = [A, V((A.x + Z.x) / 2, A.y + 1.5 + s, DZ + 3), Z];
    else { const u = keJalur(a, A, s), w = keJalur(z, Z, s); t = [...u, ...w.reverse()]; }
    const titikKabel = halus(t), panjang = titikKabel.reduce((x, p, k) => x + (k ? p.distanceTo(titikKabel[k - 1]) : 0), 0);
    const kurva = new THREE.CatmullRomCurve3(titikKabel, false, 'centripetal');
    const b = cat(bahanKabel[jenis + pasti].warna, { roughness: 0.5 });
    if (!pasti) { b.map = new THREE.CanvasTexture(loreng); b.map.wrapS = THREE.RepeatWrapping; b.map.repeat.set(Math.round(panjang / 2.5), 1); b.map.colorSpace = THREE.SRGBColorSpace; }
    const m = pasang(new THREE.TubeGeometry(kurva, Math.min(260, Math.round(panjang * 1.6)), jenis === 'sinyal' ? 0.16 : 0.24, 6), b, [0, 0, 0], kabel, false);
    m.userData.ujung = [a, z];
    return m;
  });

  // Garis ukuran
  const ukur = new THREE.Group(); ukur.visible = false; alat.add(ukur);
  const garis = [], mGaris = new THREE.LineBasicMaterial({ color: '#12264B' });
  const dim = (a, b, tik, cm) => {
    const t = V(...tik).multiplyScalar(1.5), [p, q] = [V(...a), V(...b)];
    ukur.add(new THREE.LineSegments(new THREE.BufferGeometry().setFromPoints([p, q, p.clone().sub(t), p.clone().add(t), q.clone().sub(t), q.clone().add(t)]), mGaris));
    garis.push({ p: p.lerp(q, 0.5), teks: `${cm} cm` });
  };
  const { lebar, dalam, tinggi, meja } = UKURAN;
  dim([-lebar / 2, 3, 39], [lebar / 2, 3, 39], [0, 1, 0], lebar); dim([-40, 3, -dalam / 2], [-40, 3, dalam / 2], [0, 1, 0], dalam);
  dim([-40, 0, -37], [-40, tinggi, -37], [1, 0, 0], tinggi); dim([40, 0, 35], [40, meja, 35], [1, 0, 0], meja);

  // Sorotan komponen yang sedang dipakai atau dipilih
  const jaring = {}, pemilik = new Map(), mTembus = new THREE.MeshBasicMaterial({ color: '#ff9d00', transparent: true, opacity: 0.38, depthTest: false, depthWrite: false });
  for (const [k, b] of Object.entries(BAGIAN)) jaring[k] = b.n.flatMap((n) => { const a = []; simpul[n].traverse((m) => { if (m.isMesh) { a.push([m, m.material, Object.assign(m.material.clone(), { emissive: new THREE.Color('#ff9d00') })]); pemilik.set(m, k); } }); return a; });
  // Lapisan tipis yang tetap terlihat walau komponennya tertutup bagian lain
  for (const a of Object.values(jaring)) for (const x of a) { const h = new THREE.Mesh(x[0].geometry, mTembus); h.renderOrder = 8; h.visible = false; x[0].add(h); x.push(h); }
  let nyala = new Set();
  function sorot(kunci, t) {
    const baru = new Set(kunci);
    for (const k of nyala) if (!baru.has(k)) for (const [m, asli, , h] of jaring[k]) { m.material = asli; h.visible = false; }
    for (const k of baru) for (const [m, , terang, h] of jaring[k]) { m.material = terang; h.visible = true; terang.emissiveIntensity = 0.55 + 0.25 * Math.sin(t * 6); }
    nyala = baru;
  }

  const mat4 = new THREE.Matrix4(), arah = V(0, 0, 0);
  /** s = keadaan tampilan (angka 0..1, liter); t = detik */
  function perbarui(s, t) {
    tutup.rotation.x = TUTUP * (1 - s.tutup);
    batang.position.copy(ujung0).applyAxisAngle(sumbuX, tutup.rotation.x).add(tutup.position);
    pegas.quaternion.setFromUnitVectors(arah0, arah.copy(batang.position).sub(PEGAS).normalize()); batang.quaternion.copy(pegas.quaternion);
    pintu.rotation.y = 2.2 * s.pintu;
    talang.rotation.z = TALANG * (1 - s.talang);
    const k = Math.min(1, s.tabung / TB.kerucut), sisa = Math.max(0, s.tabung - TB.kerucut);
    oKerucut.visible = s.tabung > 0.005; oKerucut.scale.setScalar(Math.cbrt(k) || 0.001);
    oTabung.visible = sisa > 0.005; oTabung.scale.y = (sisa * 1000) / (Math.PI * TB.r ** 2) || 0.001;
    oTangki.visible = s.tangki > 0.01; oTangki.scale.y = Math.max(0.001, (s.tangki / KAP.tangki) * (UKURAN.tangki - 0.6));
    oTolak.visible = s.tolak > 0.01; oTolak.scale.y = Math.max(0.001, (s.tolak * 1000) / (R.p * R.d));
    for (const w of ['hijau', 'merah']) led[w].emissiveIntensity = s.led[w] ? 2.2 : 0;
    kartu.visible = s.kartu > 0; kartu.position.z = 1.2 + 13 * (1 - Math.sin(Math.PI * s.kartu));
    jeriken.visible = s.alir === 'tuang' || s.tutup > 0.5; jeriken.rotation.z = s.alir === 'tuang' ? 1.05 : 0.15;
    drum.visible = s.pintu > 0.5;
    for (const [nama, a] of Object.entries(aliran)) {
      a.g.visible = s.alir === nama || (nama === 'tuang' && s.alir === 'luap');
      if (!a.g.visible) continue;
      for (let i = 0; i < 14; i++) { const p = a.kurva.getPointAt((i / 14 + t * 0.7) % 1); a.b.setMatrixAt(i, mat4.makeTranslation(p.x, p.y, p.z)); }
      a.b.instanceMatrix.needsUpdate = true;
    }
    sorot(s.pakai ?? [], t);
  }

  function tulisLcd(b1, b2) {
    const c = gambarLcd.getContext('2d');
    c.fillStyle = '#1f4fd1'; c.fillRect(0, 0, 640, 216);
    c.fillStyle = '#f4f8ff'; c.font = '84px VT323, "Courier New", monospace'; c.textBaseline = 'middle';
    c.fillText(b1.slice(0, 16), 28, 66); c.fillText(b2.slice(0, 16), 28, 150);
    texLcd.needsUpdate = true;
  }

  const tembus = (m, o) => { m.transparent = o < 1; m.opacity = o; m.depthWrite = o === 1; m.needsUpdate = true; };
  const terbuka = new Set(['Panel_Samping_Kanan', 'Apron_Atas_Pintu', ...PINTU]);
  function lihat({ potongan, listrik }) {
    for (const n of terbuka) simpul[n].visible = !potongan;
    for (const g of tepi) g.visible = !!potongan;
    for (const n of KONSOL) simpul[n].visible = !listrik;
    for (const g of [layar, ...Object.values(led)]) g.visible = !listrik;
    // Dinding tangki dicerahkan saat tembus pandang supaya warna minyak di dalamnya tidak berubah.
    for (const k of ['tangki', 'tolak']) { kulit[k].color.setScalar(potongan ? 1.8 : 1); tembus(kulit[k], potongan ? 0.2 : 1); }
    tembus(kulit.kerucut, potongan ? 0.4 : 1);
  }
  /** Kabel yang tampil: semua, atau hanya yang menuju satu komponen. */
  function tampilKabel(ada, pilih, listrik) {
    kabel.visible = ada;
    for (const m of seratKabel) {
      const [a] = m.userData.ujung;
      // Di tampilan Listrik papan tombolnya dilepas, jadi kabelnya ikut disembunyikan.
      m.visible = (!pilih || m.userData.ujung.includes(pilih)) && !(listrik && a !== pilih && a !== 'darurat' && ATAS.has(a));
    }
  }
  const cariBagian = (m) => pemilik.get(m);

  return { alat, titik, garis, ukur, perbarui, tulisLcd, lihat, tampilKabel, cariBagian };
}

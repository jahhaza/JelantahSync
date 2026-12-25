// Model 3D alat RVM, disusun ulang dari 9 render CAD. Satuan cm: x kanan, y atas, z depan (sisi pengguna).
import * as THREE from 'three';
import { RoundedBoxGeometry } from 'three/addons/geometries/RoundedBoxGeometry.js';
import { UKURAN, KAP } from './logika.js';

const V = (x, y, z) => new THREE.Vector3(x, y, z);
const cat = (color, o = {}) => new THREE.MeshStandardMaterial({ color, roughness: 0.6, metalness: 0.05, envMapIntensity: 0.55, ...o });
const PZ = 13.3;                                  // sumbu tabung, corong, dan katup
const T = { x: 7, y: 10, z: 0.5, ...UKURAN.tangki };   // tangki utama
const R = { x: -20, y: 10, z: 0.5, p: 12, d: 46, t: 21.5 }; // wadah tolak
const TB = { r: 8.7, dasar: 62.5, kerucut: 0.66 };       // tabung ukur

export function bangunAlat() {
  const alat = new THREE.Group();
  const M = {
    hijau: cat('#2f8557'), putih: cat('#e6e7e5'), biru: cat('#4f7ba0'), rangka: cat('#414d5c', { roughness: 0.55, metalness: 0.1 }),
    logam: cat('#c3c9ce', { roughness: 0.38, metalness: 0.3 }), plat: cat('#a3abb1', { roughness: 0.5, metalness: 0.2 }),
    hitam: cat('#1c2126', { roughness: 0.6 }), tangki: cat('#22806a', { roughness: 0.4 }), jingga: cat('#d56f4e', { roughness: 0.45 }),
    katup: cat('#3d97d9', { roughness: 0.35 }), saring: cat('#c79a45', { metalness: 0.2, roughness: 0.4 }),
    kaca: cat('#dfeff5', { transparent: true, opacity: 0.22, roughness: 0.08, depthWrite: false, side: THREE.DoubleSide }),
    minyak: cat('#eb9d0c', { roughness: 0.25, emissive: '#b86a00', emissiveIntensity: 0.35 }),
    merah: cat('#d92d20', { roughness: 0.35 }), pcb: cat('#1f7a43'), krem: cat('#e8c9a0'),
  };
  // Bagian yang jadi tembus pandang di mode potongan punya bahan sendiri.
  const kulit = { tangki: M.tangki.clone(), jingga: M.jingga.clone(), konsol: M.biru.clone(), belakang: M.putih.clone() };

  const pasang = (geo, bahan, p = [0, 0, 0], induk = alat, bayang = true) => {
    const m = new THREE.Mesh(geo, bahan);
    m.position.set(...p);
    m.castShadow = bayang; m.receiveShadow = true;
    induk.add(m);
    return m;
  };
  const balok = (p, l, t, d, bahan, induk, r) =>
    pasang(r ? new RoundedBoxGeometry(l, t, d, 4, r) : new THREE.BoxGeometry(l, t, d), bahan, p, induk);
  const tabung = (p, r1, r2, t, bahan, induk, o = {}) =>
    pasang(new THREE.CylinderGeometry(r1, r2, t, o.sisi ?? 48, 1, !!o.buka), bahan, p, induk);
  const batang = (a, b, r, bahan, induk) => {
    const m = tabung([0, 0, 0], r, r, a.distanceTo(b), bahan, induk, { sisi: 20 });
    m.position.copy(a).lerp(b, 0.5);
    m.quaternion.setFromUnitVectors(V(0, 1, 0), b.clone().sub(a).normalize());
    return m;
  };
  // Garis tepi pengganti panel yang dibuka di mode potongan.
  const mTepi = new THREE.LineBasicMaterial({ color: '#36414f', transparent: true, opacity: 0.45 }), tepi = [], penutup = [];
  const bukaan = (m) => { const g = new THREE.LineSegments(new THREE.EdgesGeometry(m.geometry, 30), mTepi); g.position.copy(m.position); m.parent.add(g); tepi.push(g); penutup.push(m); return m; };
  const pipa = (titik, r, bahan, induk) => pasang(new THREE.TubeGeometry(new THREE.CatmullRomCurve3(titik, false, 'centripetal'), 40, r, 20), bahan, [0, 0, 0], induk);

  // Rangka baja
  const tiang = 2.8;
  for (const x of [-28.6, 28.6]) {
    balok([x, 68.3, -28.6], tiang, 123.4, tiang, M.rangka);
    balok([x, 68.3, -6.1], tiang, 123.4, tiang, M.rangka);
    balok([x, 45.3, 28.6], tiang, 77.4, tiang, M.rangka);
    for (const y of [8, 41.7, 83]) balok([x, y, 0], tiang, tiang, 57, M.rangka);
    balok([x, 128.6, -17.3], tiang, tiang, 22, M.rangka);
  }
  for (const [y, z] of [[8, 28.6], [8, -28.6], [83, 28.6], [83, -28.6], [54, -6.1], [128.6, -28.6], [128.6, -6.1]]) balok([0, y, z], 57, tiang, tiang, M.rangka);
  for (const z of [PZ - 7, PZ + 7]) balok([0, 43.2, z], 57, 0.8, 1.6, M.rangka);
  for (const x of [-26, 26]) for (const z of [-26, 26]) {
    tabung([x, 4.2, z], 0.7, 0.7, 5.5, M.hitam); tabung([x, 1, z], 2.4, 2.6, 2, M.hitam);
  }

  // Panel samping berbentuk L, panel belakang, atap
  const sisi = new THREE.Shape([[-30, 6.6], [30, 6.6], [30, 84.5], [-4.7, 84.5], [-4.7, 130], [-30, 130]].map((p) => new THREE.Vector2(...p)));
  const gSisi = new THREE.ExtrudeGeometry(sisi, { depth: 0.4, bevelEnabled: false }).rotateY(-Math.PI / 2);
  bukaan(pasang(gSisi, M.hijau, [-30, 0, 0]));
  pasang(gSisi, M.hijau, [30.4, 0, 0]);
  const belakang = new THREE.Group(); alat.add(belakang);
  balok([0, 68.3, -30.3], 59, 123, 0.5, kulit.belakang, belakang);
  for (let i = 0; i < 6; i++) balok([0, 98 + i * 2, -30.8], 20, 0.7, 0.8, M.logam, belakang);
  balok([0, 130.5, -11.4], 61.6, 0.8, 39.4, M.putih); balok([0, 129, 8.1], 61.6, 2.2, 0.6, M.biru);
  const penyangga = new THREE.ExtrudeGeometry(new THREE.Shape([[-8, 130.1], [8, 130.1], [8, 127.9], [1, 121.5], [-4.4, 121.5]].map((p) => new THREE.Vector2(...p))), { depth: 0.5, bevelEnabled: false }).rotateY(-Math.PI / 2);
  for (const x of [-30.3, 30.8]) pasang(penyangga, M.biru, [x, 0, 0]);
  // Tombol darurat
  const darurat = tabung([-31.6, 113, -15], 1.2, 1.2, 2.6, M.merah); darurat.rotation.z = Math.PI / 2;
  const kepala = tabung([-33.4, 113, -15], 2.6, 2.6, 1.6, M.merah); kepala.rotation.z = Math.PI / 2;

  // Meja dengan lubang tuang
  const meja = new THREE.Shape([[-30, -30], [30, -30], [30, 4.7], [-30, 4.7]].map((p) => new THREE.Vector2(...p)));
  meja.holes.push(new THREE.Path().absarc(0, -PZ, 10, 0, Math.PI * 2));
  pasang(new THREE.ExtrudeGeometry(meja, { depth: 0.8, bevelEnabled: false, curveSegments: 48 }).rotateX(-Math.PI / 2), M.plat, [0, 84.6, 0]);
  const cincin = pasang(new THREE.TorusGeometry(10.4, 0.7, 14, 64), M.logam, [0, 85.5, PZ]); cincin.rotation.x = Math.PI / 2;
  pasang(new THREE.LatheGeometry([[8.2, 5], [8.2, 0], [0, 0]].map((p) => new THREE.Vector2(...p)), 48), Object.assign(M.saring, { side: THREE.DoubleSide }), [0, 80.4, PZ]);
  pasang(new THREE.LatheGeometry([[10.2, 85], [10, 80], [2.4, 76.5], [2.4, 74]].map((p) => new THREE.Vector2(...p)), 48), Object.assign(M.logam.clone(), { side: THREE.DoubleSide }), [0, 0, PZ]);
  // Rak jeriken di depan
  for (let i = 0; i < 7; i++) balok([0, 82, 32.2 + i * 1.6], 25, 0.7, 0.9, M.hitam);
  for (const x of [-10, 10]) balok([x, 80.4, 35.5], 0.6, 2.6, 8, M.logam);

  // Tutup berengsel
  const tutup = new THREE.Group(); tutup.position.set(0, 86.3, PZ - 12); alat.add(tutup);
  tabung([0, 0.3, 12], 11.4, 11.4, 0.8, M.logam, tutup);
  tabung([0, -0.3, 12], 10.6, 10.6, 0.5, M.hitam, tutup);
  batang(V(-3.5, 2, 21), V(3.5, 2, 21), 0.4, M.logam, tutup);
  for (const x of [-3.5, 3.5]) batang(V(x, 0.5, 21), V(x, 2.1, 21), 0.4, M.logam, tutup);

  // Pintu servis, engsel di kanan
  const pintu = new THREE.Group(); pintu.position.set(27.4, 0, 30.4); alat.add(pintu);
  const daun = new THREE.Shape([[-54, 9.6], [0, 9.6], [0, 75.6], [-54, 75.6]].map((p) => new THREE.Vector2(...p)));
  daun.holes.push(new THREE.Path([[-38, 51.5], [-16, 51.5], [-16, 73], [-38, 73]].map((p) => new THREE.Vector2(...p))));
  pasang(new THREE.ExtrudeGeometry(daun, { depth: 0.6, bevelEnabled: false }), M.putih, [0, 0, 0], pintu);
  bukaan(pintu.children[0]);
  const kacaPintu = pasang(new THREE.PlaneGeometry(22, 21.5), M.kaca, [-27, 62.2, 0.3], pintu, false); penutup.push(kacaPintu);
  const gagang = new THREE.Group(); pintu.add(gagang); penutup.push(gagang);
  balok([-50.5, 43, 1.2], 2, 6.5, 1, M.hitam, gagang); balok([-49, 43, 2.2], 5, 1.1, 1, M.hitam, gagang);
  for (const y of [20, 69]) balok([0.3, y, 0.8], 2, 5.5, 1.4, M.logam, pintu);
  balok([0, 80.4, 30.3], 59, 8.4, 0.5, M.putih);
  penutup.push(balok([-28.6, 41.2, 30.2], 3, 69.2, 0.5, M.hijau)); balok([28.8, 41.2, 30.2], 2.6, 69.2, 0.5, M.hijau);

  // Tabung ukur, kerucut, dan minyak di dalamnya
  tabung([0, 73.6, PZ], 10.3, 10.3, 1, M.logam); tabung([0, 62, PZ], 10.3, 10.3, 1.2, M.logam);
  const kacaTabung = tabung([0, 67.9, PZ], 9, 9, 10.8, M.kaca, alat, { buka: true }); kacaTabung.castShadow = false; kacaTabung.renderOrder = 3;
  for (let i = 0; i < 4; i++) { const a = Math.PI / 4 + (i * Math.PI) / 2, c = Math.cos(a) * 9.7, s = Math.sin(a) * 9.7; batang(V(c, 61, PZ + s), V(c, 75, PZ + s), 0.3, M.logam); }
  const kerucutMat = M.logam.clone(); kerucutMat.transparent = true; kerucutMat.side = THREE.DoubleSide;
  const kerucut = tabung([0, 58.8, PZ], 9, 1.6, 6.4, kerucutMat, alat, { buka: true }); kerucut.renderOrder = 2;
  const oKerucut = tabung([0, 3.4, 0], TB.r, 1.4, 6.8, M.minyak, new THREE.Group()); oKerucut.parent.position.set(0, 55.6, PZ); alat.add(oKerucut.parent);
  const oTabung = tabung([0, 0.5, 0], TB.r, TB.r, 1, M.minyak, new THREE.Group()); oTabung.parent.position.set(0, TB.dasar, PZ); alat.add(oTabung.parent);

  // Load cell dan dudukannya
  balok([0, 57, -0.5], 3.6, 3.6, 10, M.hitam); balok([0, 59.4, 3], 12, 0.8, 5, M.logam); balok([0, 55.1, -5], 6, 0.8, 5, M.logam);
  // Katup listrik
  const segi = { sisi: 6 };
  tabung([0, 55, PZ], 2.3, 2.3, 1.4, M.logam, alat, segi); tabung([0, 53.4, PZ], 2.6, 2.6, 2, M.katup, alat, segi);
  tabung([0, 51, PZ], 2.7, 2.7, 3, M.katup); tabung([0, 48.8, PZ], 2.6, 2.6, 1.6, M.katup, alat, segi); tabung([0, 47.4, PZ], 1.6, 1.6, 1.6, M.katup);
  balok([-1, 51.3, PZ - 5.2], 4.4, 6, 4.6, M.katup, alat, 0.4);
  const tuas = balok([-1, 54.8, PZ - 5.2], 3.2, 0.5, 0.9, M.merah);

  // Talang putar (diverter) dan talang tetap ke wadah tolak
  const alur = (panjang) => { const s = new THREE.Shape([[-3, 2.2], [0, 0], [3, 2.2], [3.3, 1.9], [0, -0.5], [-3.3, 1.9]].map((p) => new THREE.Vector2(...p))); return new THREE.ExtrudeGeometry(s, { depth: panjang, bevelEnabled: false }).translate(0, 0, -panjang / 2).rotateY(Math.PI / 2); };
  const talang = new THREE.Group(); talang.position.set(1, 43.4, PZ); alat.add(talang);
  pasang(alur(17), M.logam, [0, 0, 0], talang);
  batang(V(1, 42.4, PZ - 6.5), V(1, 42.4, PZ + 6.5), 0.5, M.logam);
  balok([1, 43, PZ + 6.4], 7, 3.6, 0.5, M.rangka); balok([1, 43, PZ - 6.4], 7, 3.6, 0.5, M.rangka);
  balok([4, 43, PZ - 9], 4, 3.6, 4, M.hitam);     // servo
  const tetap = pasang(alur(15), M.logam, [-13.6, 37.4, PZ]); tetap.rotation.z = 0.36;
  tabung([-20.6, 33.8, PZ], 1.9, 1.9, 3, M.logam);

  // Luapan
  const siku = [V(-7.5, 71.5, 8), V(-14, 71.5, 8), V(-18, 71, 8), V(-19, 67.6, 8)];
  pipa(siku, 1.5, M.hitam); const mur = tabung([-9.4, 71.5, 8], 2.4, 2.4, 1.4, M.hitam, alat, segi); mur.rotation.z = Math.PI / 2;
  tabung([-19, 65, 8], 2.4, 1.6, 2.4, M.rangka); tabung([-19, 49, 8], 1.5, 1.5, 31, M.rangka);

  // Tangki utama dan wadah tolak, minyaknya kotak yang diskalakan
  const wadah = (w, bahan, tebal) => { const m = balok([w.x, w.y + w.t / 2 + 0.4, w.z], w.p + tebal, w.t + tebal, w.d + tebal, bahan, alat, 1.6); m.renderOrder = 2; return m; };
  const isi = (w) => { const g = new THREE.Group(); g.position.set(w.x, w.y + 0.4, w.z); alat.add(g); balok([0, 0.5, 0], w.p, 1, w.d, M.minyak, g).receiveShadow = false; return g; };
  wadah(T, kulit.tangki, 1.2); wadah(R, kulit.jingga, 1.2);
  const oTangki = isi(T), oTolak = isi(R);
  const mulut = (x, y, z, r, bahan) => pasang(new THREE.CylinderGeometry(r, r * 0.62, 2.2, 40, 1, true), Object.assign(bahan.clone(), { side: THREE.DoubleSide }), [x, y, z]);
  mulut(9.5, 37.2, PZ, 4.6, M.tangki); mulut(-20.6, 33.4, PZ, 3.4, M.jingga); mulut(-19, 33.4, 6.5, 2.8, M.jingga);
  balok([-20, 34, -8], 2, 1.6, 8, M.jingga, alat, 0.5);
  const kopling = tabung([19, 25, 25.8], 1.9, 1.9, 4, M.logam); kopling.rotation.x = Math.PI / 2;
  // Sensor ultrasonik di atas tangki
  tabung([3, 38, -3], 2.1, 2.1, 3.4, M.hitam); balok([3, 40.4, -3], 6.5, 1.4, 3.4, M.hitam); for (const x of [1.4, 4.6]) tabung([x, 41.5, -3], 1.1, 1.1, 0.9, M.hitam);
  // Baki tetesan
  balok([0, 9.2, 0.5], 54, 0.6, 50, M.rangka); balok([0, 10, 25.6], 54, 2.4, 0.5, M.rangka);

  // Konsol miring
  const konsol = new THREE.Group(); alat.add(konsol);
  const prof = new THREE.Shape([[-19.6, 88], [-7, 88], [-7, 109], [-17, 127], [-19.6, 127]].map((p) => new THREE.Vector2(...p)));
  pasang(new THREE.ExtrudeGeometry(prof, { depth: 54, bevelEnabled: false }).rotateY(-Math.PI / 2), kulit.konsol, [27, 0, 0], konsol);
  const papan = new THREE.Group(); papan.position.set(0, 118, -11.9); papan.rotation.x = -Math.atan2(10, 18); konsol.add(papan);
  balok([0, 0, 0], 32.5, 18, 0.6, M.hitam, papan); balok([0, 0, 0.3], 29, 14.5, 0.4, M.plat, papan);
  balok([-8, 3, 0.8], 10, 5.4, 0.5, M.krem, papan, 0.2);
  const gambarLcd = document.createElement('canvas'); gambarLcd.width = 512; gambarLcd.height = 208;
  const texLcd = new THREE.CanvasTexture(gambarLcd); texLcd.colorSpace = THREE.SRGBColorSpace; texLcd.anisotropy = 8;
  balok([6, 3, 0.8], 14.4, 6.6, 0.7, M.hitam, papan, 0.2);
  pasang(new THREE.PlaneGeometry(13.4, 5.5), new THREE.MeshBasicMaterial({ map: texLcd, toneMapped: false }), [6, 3, 1.2], papan, false);
  const tekan = (x, bahan) => { const t = tabung([x, -4, 1], 1.35, 1.35, 1.2, bahan, papan); t.rotation.x = Math.PI / 2; return t; };
  tekan(-11.5, M.putih); tekan(-7.6, M.merah); const tombol = tekan(-3.7, cat('#17a34a', { roughness: 0.35 }));
  const lampu = (x, warna) => { const m = cat('#7d858b', { roughness: 0.25, metalness: 0.4, emissive: warna, emissiveIntensity: 0 }); const l = pasang(new THREE.SphereGeometry(0.95, 24, 16), m, [x, -4, 0.8], papan); l.userData.warna = warna; return m; };
  const led = { hijau: lampu(6, '#22ff66'), merah: lampu(9, '#ff2a1a') }; lampu(12, '#ffffff').emissiveIntensity = 0.5;

  // Panel listrik di belakang konsol, tata letak dari render CAD. Kabel tidak digambar karena tidak ada di CAD.
  const listrikGrup = new THREE.Group(); alat.add(listrikGrup);
  const D = -26.35;                                // muka pelat; k() menempelkan komponen di atasnya
  const k = (x, y, z, l, t, d, bahan, r) => balok([x, y, D + z + d / 2], l, t, d, bahan, listrikGrup, r);
  const sekrup = (x, y, z, r = 0.38, bahan = M.logam) => { const m = tabung([x, y, D + z], r, r, 0.3, bahan, listrikGrup, { sisi: 16 }); m.rotation.x = Math.PI / 2; return m; };
  const B = { pelat: cat('#8f979f', { roughness: 0.5, metalness: 0.2 }), gelap: cat('#2b3036'), abu: cat('#5a616b'), papan: cat('#6fbf57'), relai: cat('#3f6fe8', { roughness: 0.4 }), tua: cat('#1d5b35'), aki: cat('#3a3f4c') };
  k(0, 107.5, -0.5, 50, 38, 0.5, B.pelat);
  for (const x of [-23.6, 23.6]) for (const y of [90.5, 125]) sekrup(x, y, 0.1, 0.5, M.putih);
  // Catu daya: terminal sekrup di kiri, kisi udara di muka
  k(-14.4, 118.6, 0, 11.4, 9.6, 3.8, M.logam); k(-21.2, 118.6, 0, 2.2, 9.6, 1.4, M.logam);
  for (let i = 0; i < 7; i++) { k(-21.2, 122.4 - i * 1.27, 1.4, 1.7, 1, 0.3, B.abu); sekrup(-21.2, 122.4 - i * 1.27, 1.8); }
  const kisi = document.createElement('canvas'); kisi.width = kisi.height = 256;
  const ck = kisi.getContext('2d'); ck.fillStyle = '#c9ced3'; ck.fillRect(0, 0, 256, 256); ck.fillStyle = '#59616a';
  for (let b = 0; b < 12; b++) for (let i = 0; i < 11; i++) { ck.beginPath(); for (let s = 0; s < 6; s++) ck.lineTo(14 + i * 23 + (b % 2) * 11 + 9 * Math.sin(s * Math.PI / 3), 14 + b * 20.5 + 9 * Math.cos(s * Math.PI / 3)); ck.fill(); }
  const texKisi = new THREE.CanvasTexture(kisi); texKisi.colorSpace = THREE.SRGBColorSpace; texKisi.anisotropy = 8;
  pasang(new THREE.PlaneGeometry(9.4, 8.6), cat('#fff', { map: texKisi }), [-13.6, 118.6, D + 3.83], listrikGrup, false);
  // Rel, terminal hijau, dan pemutus arus
  k(8.5, 119.6, 0, 19, 3.2, 0.3, M.putih); k(9, 119.6, 0.3, 15, 2.6, 0.5, M.plat);
  for (const y of [118.4, 120.8]) k(9, y, 0.8, 15, 0.3, 0.3, M.logam);
  for (let i = 0; i < 7; i++) k(2.8 + i * 1.9, 119.6, 0.8, 1, 0.5, 0.04, B.gelap);
  k(9.6, 119.6, 0.8, 1.3, 4.4, 2.4, B.papan); for (const y of [118.4, 119.6, 120.8]) k(10.4, y, 1.4, 0.5, 0.7, 1.4, B.papan);
  k(19, 119.6, 0.3, 6.2, 8.4, 4.2, M.putih, 0.15); k(19, 119.6, 4.5, 6.2, 4.6, 1.5, M.putih, 0.15); k(19, 119.8, 6, 3.6, 1, 0.8, B.abu, 0.15);
  for (const x of [17, 19, 21]) for (const y of [116.4, 122.8]) sekrup(x, y, 4.55, 0.5, B.abu);
  // Jalur kabel berlubang
  k(1.5, 110.6, 0, 45, 3.8, 2.8, M.putih); for (let i = 0; i < 16; i++) k(-19.5 + i * 2.8, 110.6, 2.8, 1, 2.6, 0.04, B.abu);
  // Papan-papan kecil
  k(0.6, 104.8, 0.4, 2.6, 2.7, 0.2, M.krem); k(0.6, 104.6, 0.6, 1.5, 1.4, 0.2, M.logam); k(4, 105, 0.4, 2.2, 2.2, 0.2, M.krem); k(4.2, 104.9, 0.6, 0.9, 1.2, 0.3, B.gelap);
  k(2.9, 99.4, 0.4, 3.8, 3.4, 0.2, M.pcb); for (const [x, y, l] of [[1.9, 98.6, 1.2], [3.4, 99.2, 1.1], [2.5, 100.3, 0.8]]) k(x, y, 0.6, l, 1.1, 0.6, M.tangki);
  k(8, 100.8, 0.4, 2.8, 12, 0.3, B.gelap); k(8, 104.7, 0.7, 2.4, 3.2, 0.35, B.abu); k(8, 100.4, 0.7, 1.6, 1.8, 0.3, B.abu); k(8, 97, 0.7, 1.8, 2.8, 0.3, B.abu); k(9.4, 100.6, 0.6, 0.6, 0.9, 0.6, M.logam);
  for (const y of [96.6, 98.6, 102.6, 105.4]) k(6.5, y, 0.5, 0.4, 0.8, 0.4, M.hitam);
  // Relai 4 kanal
  k(13.6, 102.8, 0.4, 5.8, 5.8, 0.25, B.papan);
  for (let i = 0; i < 4; i++) { const x = 11.6 + i * 1.34; k(x, 102.6, 0.65, 1.22, 2.1, 1.7, B.relai, 0.08); k(x, 104.7, 0.65, 1.22, 1.2, 1.1, B.gelap); sekrup(x, 104.7, 1.8, 0.28); k(x, 100.8, 0.65, 0.5, 0.5, 0.4, B.gelap); }
  k(19.6, 104.6, 0.4, 5, 2.8, 0.2, B.tua); k(18.6, 104.6, 0.6, 1.9, 2, 0.3, M.logam); k(21, 104.8, 0.6, 0.6, 0.8, 0.3, B.gelap);
  for (const [x, y] of [[11, 94.2], [15.4, 94.6], [19.8, 95]]) { k(x, y, 0.4, 3.4, 2.4, 0.2, M.putih); k(x, y - 0.2, 0.6, 1.4, 1.4, 0.7, M.putih, 0.1); sekrup(x - 1, y, 0.8, 0.4, M.putih); const s = tabung([x + 1.6, y, D + 1], 0.35, 0.35, 1.4, M.putih, listrikGrup); s.rotation.z = Math.PI / 2; }
  // Dua aki di dudukannya
  k(-16, 89.3, 0.2, 18, 1.8, 6.4, M.rangka); k(-16, 97.6, 0, 18, 3, 0.3, M.rangka);
  for (const x of [-20.2, -11.8]) { k(x, 93.6, 0.4, 7, 7.2, 5.8, B.aki, 0.15); k(x, 97.6, 0.3, 7.1, 1, 6, B.gelap, 0.15); k(x + 2.2, 98.4, 4.6, 0.9, 0.8, 0.8, B.abu); k(x - 2.2, 98.4, 4.6, 0.9, 0.8, 0.8, M.merah); }
  k(-16, 93.8, 0.4, 1.9, 9, 6.1, M.rangka);
  // Baki biru; bagian depannya bagian dari konsol, jadi hanya tampak saat konsol dibuka
  balok([0, 88, -23.2], 54, 0.6, 7.2, M.biru, listrikGrup);
  const baki = new THREE.Group(); alat.add(baki);
  balok([0, 88, -13.3], 54, 0.6, 12.6, M.biru, baki); balok([0, 89.2, -7.1], 54, 3, 0.5, M.biru, baki); for (const x of [-26.8, 26.8]) balok([x, 89.2, -13.3], 0.5, 3, 12.6, M.biru, baki);
  for (const x of [-23, 23]) { tabung([x, 88.9, -16], 1.5, 1.5, 1.2, B.abu, baki, { sisi: 6 }); tabung([x, 90, -16], 1.2, 1.3, 1.2, M.hitam, baki); }
  const karet = pasang(new THREE.TorusGeometry(1.2, 0.45, 10, 32), M.hitam, [4, 88.4, -11], baki); karet.rotation.x = Math.PI / 2;

  // Kartu, jeriken, dan drum petugas: hanya muncul saat dipakai
  const kartu = balok([-8, 3, 3], 5.4, 3.4, 0.15, cat('#1E3F7A'), papan, 0.05); balok([-1.5, 0.6, 0.1], 1.4, 1, 0.05, cat('#E9B44C'), kartu); kartu.visible = false;
  const jeriken = new THREE.Group(); jeriken.position.set(9, 101, PZ); alat.add(jeriken);
  balok([5, 4, 0], 9, 14, 7, cat('#f0ead6', { roughness: 0.5 }), jeriken, 1); tabung([1.8, 12, 0], 1, 1.2, 2.6, M.merah, jeriken); balok([6, 11.8, 0], 5, 1, 1.4, cat('#f0ead6'), jeriken, 0.4);
  jeriken.visible = false;
  const drum = new THREE.Group(); drum.position.set(24, 0, 84); alat.add(drum);
  tabung([0, 19, 0], 12.5, 12.5, 38, cat('#2c4a78', { roughness: 0.5 }), drum); for (const y of [13, 25]) { const g = pasang(new THREE.TorusGeometry(12.6, 0.6, 10, 48), M.rangka, [0, y, 0], drum); g.rotation.x = Math.PI / 2; }
  const selang = pipa([V(-5, 25, -56), V(-5, 26, -48), V(-3, 44, -22), V(0, 48, -6), V(0, 37, 0)], 1.2, M.hitam, drum);
  drum.visible = false;

  // Aliran minyak: pipa tipis dan butir terang yang bergerak
  const jalur = {
    tuang: [V(3.6, 101, PZ), V(1.2, 98, PZ), V(0, 90, PZ), V(0, 76, PZ), V(0, 60, PZ)],
    terima: [V(0, 48, PZ), V(0.4, 44.8, PZ), V(4.6, 43.2, PZ), V(8.6, 41, PZ), V(9.5, 37, PZ), V(9.5, 14, PZ)],
    tolak: [V(0, 48, PZ), V(-0.6, 44.8, PZ), V(-6, 41.4, PZ), V(-13, 38.5, PZ), V(-19.4, 36, PZ), V(-20.6, 32, PZ), V(-20.6, 13, PZ)],
    luap: [V(-6, 71.5, 8), ...siku.slice(1), V(-19, 50, 8), V(-19, 13, 8)],
    angkut: [V(19, 25, 24), V(19, 25, 28), V(19, 26, 36), V(21, 44, 62), V(24, 48, 78), V(24, 37, 84)],
  };
  const aliran = {};
  const gButir = new THREE.SphereGeometry(0.75, 12, 8), mButir = new THREE.MeshBasicMaterial({ color: '#ffd36b' });
  for (const [k, titik] of Object.entries(jalur)) {
    const kurva = new THREE.CatmullRomCurve3(titik, false, 'centripetal'), g = new THREE.Group();
    // Di dalam selang dan pipa, butir digambar di atas segalanya supaya arahnya terlihat.
    const tertutup = k === 'luap' || k === 'angkut';
    if (!tertutup) pasang(new THREE.TubeGeometry(kurva, 48, 0.6, 12), M.minyak, [0, 0, 0], g, false);
    const b = new THREE.InstancedMesh(gButir, tertutup ? new THREE.MeshBasicMaterial({ color: '#ffb52e', depthTest: false, transparent: true }) : mButir, 14);
    b.frustumCulled = false; b.renderOrder = 9; g.add(b); g.visible = false; alat.add(g);
    aliran[k] = { g, b, kurva };
  }

  // Garis ukuran
  const ukur = new THREE.Group(); ukur.visible = false; alat.add(ukur);
  const garis = [], mGaris = new THREE.LineBasicMaterial({ color: '#12264B' });
  const dim = (a, b, tik, teks) => {
    const t = V(...tik).multiplyScalar(1.5), [p, q] = [V(...a), V(...b)];
    ukur.add(new THREE.LineSegments(new THREE.BufferGeometry().setFromPoints([p, q, p.clone().sub(t), p.clone().add(t), q.clone().sub(t), q.clone().add(t)]), mGaris));
    garis.push({ p: p.lerp(q, 0.5), teks });
  };
  dim([-30, 3, 36], [30, 3, 36], [0, 1, 0], '60 cm'); dim([-37, 3, -30], [-37, 3, 30], [0, 1, 0], '60 cm');
  dim([-37, 0, -34], [-37, 130, -34], [1, 0, 0], '130 cm'); dim([37, 0, 32], [37, 85, 32], [1, 0, 0], '85 cm');

  // Angka ketiga memaksa sisi label: 0 kiri, 1 kanan.
  const titik = {
    kartu: [V(-12.4, 121, -11.5), 'Pembaca kartu'], lcd: [V(12.6, 121, -11.5), 'Layar LCD', 1], tombol: [V(-3.7, 114.5, -8), 'Tombol selesai'],
    corong: [V(-6, 85, PZ + 5), 'Lubang tuang'], tabung: [V(6, 69, PZ + 6), 'Tabung ukur'],
    luapan: [V(-19, 60, 8), 'Pipa luapan'], beban: [V(-1.8, 57, -2), 'Load cell'], katup: [V(1.5, 51, PZ + 2.4), 'Katup listrik'],
    talang: [V(-3, 43.5, PZ + 3), 'Talang putar'], tangki: [V(18, 30, 24), 'Tangki utama'], tolak: [V(-20, 24, 24), 'Wadah tolak'],
    sensor: [V(3, 41, -3), 'Sensor isi tangki'], psu: [V(-18.6, 121, -22.5), 'Catu daya', 0], mcb: [V(21, 121, -20.4), 'Pemutus arus', 1],
    jalur: [V(-20.5, 110.6, -23.5), 'Jalur kabel', 0],
    relai: [V(16, 102.4, -24), 'Relai 4 kanal', 1], otak: [V(9, 98, -25.4), 'Papan kendali', 1], aki: [V(-22, 93, -20), 'Aki cadangan', 0],
  };

  const mat4 = new THREE.Matrix4();
  /** s = keadaan tampilan (angka 0..1, liter); t = detik */
  function perbarui(s, t) {
    tutup.rotation.x = -1.2 * s.tutup;
    pintu.rotation.y = 2.5 * s.pintu;
    talang.rotation.z = -0.4 * s.talang;
    tuas.rotation.y = s.katup * Math.PI / 2;
    const k = Math.min(1, s.tabung / TB.kerucut), sisa = Math.max(0, s.tabung - TB.kerucut);
    oKerucut.parent.visible = s.tabung > 0.005; oKerucut.parent.scale.setScalar(Math.cbrt(k) || 0.001);
    oTabung.parent.visible = sisa > 0.005; oTabung.parent.scale.y = (sisa * 1000) / (Math.PI * TB.r ** 2) || 0.001;
    for (const [g, liter, w, kap] of [[oTangki, s.tangki, T, KAP.tangki], [oTolak, s.tolak, R, KAP.tolak]]) {
      g.visible = liter > 0.01; g.scale.y = Math.max(0.001, (liter / kap) * w.t);
    }
    for (const w of ['hijau', 'merah']) led[w].emissiveIntensity = s.led[w] ? 2.2 : 0;
    kartu.visible = s.kartu > 0; kartu.position.z = 1.6 + 12 * (1 - Math.sin(Math.PI * s.kartu));
    jeriken.visible = s.alir === 'tuang' || s.tutup > 0.5; jeriken.rotation.z = s.alir === 'tuang' ? 1.05 : 0.15;
    drum.visible = s.pintu > 0.5; selang.visible = drum.visible;
    for (const [nama, a] of Object.entries(aliran)) {
      a.g.visible = s.alir === nama || (nama === 'tuang' && s.alir === 'luap');
      if (!a.g.visible) continue;
      for (let i = 0; i < 14; i++) { const p = a.kurva.getPointAt((i / 14 + t * 0.7) % 1); a.b.setMatrixAt(i, mat4.makeTranslation(p.x, p.y, p.z)); }
      a.b.instanceMatrix.needsUpdate = true;
    }
  }

  function tulisLcd(b1, b2) {
    const c = gambarLcd.getContext('2d');
    c.fillStyle = '#1f4fd1'; c.fillRect(0, 0, 512, 208);
    c.fillStyle = '#f4f8ff'; c.font = '72px VT323, "Courier New", monospace'; c.textBaseline = 'middle';
    c.fillText(b1.slice(0, 16), 24, 68); c.fillText(b2.slice(0, 16), 24, 142);
    texLcd.needsUpdate = true;
  }

  const tembus = (m, o) => { m.transparent = o < 1; m.opacity = o; m.depthWrite = o === 1; m.needsUpdate = true; };
  const asli = [kulit.tangki.color.clone(), kulit.jingga.color.clone()];
  function lihat({ potongan, listrik }) {
    for (const p of penutup) p.visible = !potongan;
    for (const g of tepi) g.visible = !!potongan;
    // Dinding tangki dipucatkan saat tembus pandang supaya warna minyak di dalamnya tidak berubah.
    kulit.tangki.color.copy(asli[0]); kulit.jingga.color.copy(asli[1]);
    if (potongan) { kulit.tangki.color.lerp(new THREE.Color('#fff'), 0.35); kulit.jingga.color.lerp(new THREE.Color('#fff'), 0.35); }
    tembus(kulit.tangki, potongan ? 0.2 : 1); tembus(kulit.jingga, potongan ? 0.24 : 1); tembus(kerucutMat, potongan ? 0.45 : 1);
    konsol.visible = !listrik; baki.visible = !!listrik; listrikGrup.visible = !!potongan;
  }

  return { alat, titik, garis, ukur, perbarui, tulisLcd, lihat };
}

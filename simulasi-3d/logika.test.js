// Jalankan: node --test simulasi-3d/logika.test.js
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import * as L from './logika.js';
import { BAGIAN, KABEL, JENIS } from './bagian.js';

const setor = (m, liter, mutu) => { L.tapKartu(m, 'pedagang'); L.tuang(m, liter); return L.selesai(m, mutu); };
const total = (m) => +(m.tangki + m.tolak + m.tabung).toFixed(2);

test('ambang mutu dan poin sama dengan firmware dan server', () => {
  assert.deepEqual([70, 71, 80, 81, 90, 91].map(L.kelas), ['ditolak', 'sedang', 'sedang', 'baik', 'baik', 'sangat baik']);
  assert.equal(L.poinAlat(1820), 18); // sama dengan firmware/test_logic.cpp
  assert.equal(L.poinAlat(1450), 15);
});

test('setoran diterima masuk tangki, ditolak masuk wadah tolak', () => {
  const m = L.mesinBaru(12, 2);
  setor(m, 2, 85);
  assert.deepEqual([m.tangki, m.tolak, m.tabung, m.mode], [14, 2, 0, 'SIAP']);
  setor(m, 1, 70);
  assert.deepEqual([m.tangki, m.tolak], [14, 3]);
  assert.deepEqual(m.acara.map((e) => [e.seq, e.accepted, e.device_points]), [[1025, false, 0], [1024, true, 18]]);
  assert.ok(m.acara[1].level_after_cm < m.acara[1].level_before_cm);
});

test('luapan masuk wadah tolak dan tidak ada minyak yang hilang', () => {
  const m = L.mesinBaru(10, 1);
  setor(m, 3.5, 95);
  assert.equal(m.tangki, 13);
  assert.equal(total(m), 14.5);
  assert.equal(m.acara[0].volume_ml, 3000);
});

test('tangki 90% atau wadah tolak penuh menahan setoran', () => {
  for (const m of [L.mesinBaru(54, 0), L.mesinBaru(10, 11)]) {
    L.tapKartu(m, 'pedagang');
    assert.equal(m.mode, 'SIAP');
    assert.deepEqual(L.tuang(m, 2), []);
  }
});

test('tangki dan wadah tolak tidak pernah melebihi kapasitas', () => {
  for (const mutu of [50, 95]) {
    const m = L.mesinBaru(0, 0);
    for (let i = 0; i < 60; i++) {
      setor(m, 3.5, mutu);
      assert.ok(m.tangki <= L.KAP.tangki && m.tolak <= L.KAP.tolak, `${m.tangki}/${m.tolak}`);
    }
  }
});

test('pengangkutan baru tercatat setelah tangki kosong', () => {
  const m = L.mesinBaru(30, 3);
  L.tapKartu(m, 'petugas');
  L.selesai(m);
  assert.equal(m.mode, 'PETUGAS');
  assert.equal(m.acara.length, 0);
  L.kosongkan(m); L.selesai(m);
  assert.equal(m.mode, 'SIAP');
  assert.equal(m.acara[0].type, 'drain');
  assert.ok(m.acara[0].level_after_cm > m.acara[0].level_before_cm);
});

test('urutan salah dan kartu asing tidak mengubah apa pun', () => {
  const m = L.mesinBaru();
  L.tapKartu(m, 'asing'); L.tuang(m, 2); L.selesai(m, 90); L.kosongkan(m);
  assert.deepEqual(m, L.mesinBaru());
});

test('teks LCD muat di layar 16 karakter', () => {
  const semua = [];
  for (const [t, r, q] of [[12, 2, 85], [12, 2, 50], [54, 0, 90], [5, 12, 90]]) {
    const m = L.mesinBaru(t, r);
    semua.push(...L.tapKartu(m, 'asing'), ...L.tapKartu(m, 'pedagang'), ...L.tuang(m, 2), ...L.selesai(m, q),
      ...L.tapKartu(m, 'petugas'), ...L.selesai(m), ...L.kosongkan(m), ...L.selesai(m));
  }
  const panjang = new Set(semua.flatMap((l) => l.lcd ?? []).filter((s) => s.length > 16));
  assert.deepEqual([...panjang], []);
});

test('komponen, kabel, dan sorotan merujuk bagian yang ada di model CAD', () => {
  const b = readFileSync(new URL('./rvm.glb', import.meta.url));
  const ada = new Set(JSON.parse(b.subarray(20, 20 + b.readUInt32LE(12)).toString()).nodes.map((n) => n.name));
  for (const [k, v] of Object.entries(BAGIAN)) for (const n of v.n) assert.ok(ada.has(n), `${k}: ${n}`);
  for (const [a, z, jenis, pasti, i = 0] of KABEL) {
    assert.ok(BAGIAN[a]?.n[i] && BAGIAN[z] && JENIS[jenis], `${a}-${z}`);
    if (pasti && a !== 'loadcell') assert.ok(BAGIAN[a].pin, `${a} belum punya nomor pin`);
  }
  const rancangan = readFileSync(new URL('../docs/perkabelan/README.md', import.meta.url), 'utf8');
  for (const [k, v] of Object.entries(BAGIAN)) for (const p of v.usul?.match(/GP(IO|A|B)\d+/g) ?? []) assert.match(rancangan, new RegExp(`\\b(GP)?${p.replace('GPIO', 'IO')}\\b`), `${k}: ${p}`);
  const m = L.mesinBaru();
  const semua = [...L.tapKartu(m, 'pedagang'), ...L.tuang(m, 3.5), ...L.selesai(m, 90), ...L.tapKartu(m, 'petugas'), ...L.kosongkan(m), ...L.selesai(m)];
  for (const k of semua.flatMap((l) => l.pakai ?? [])) assert.ok(BAGIAN[k], k);
});

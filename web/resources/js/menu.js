/**
 * Lipat menu samping tanpa menghitung tata letak tiap frame: tata letak hanya dihitung di awal dan di akhir.
 * Selama bergerak (<html data-gerak>) menu dan isi halaman memakai ukuran terlebarnya. Bingkai menu digeser ke kiri dan
 * isinya digeser balik, jadi ikon diam dan teks terpotong tepi menu.
 * Bagian yang lebarnya tetap digeser dengan translate; yang melebar (tabel, kartu) muncul halus di susunan barunya.
 */
const gerak = { duration: 250, easing: 'cubic-bezier(0, 0, 0.2, 1)', fill: 'both' };
const html = document.documentElement;
let berjalan = false;

/** @returns {boolean} apakah menu sekarang terlipat */
window.lipatMenu = () => {
    if (berjalan) return html.hasAttribute('data-lipat');

    const konten = document.getElementById('konten');
    const selesai = () => konten.dispatchEvent(new Event('menu-selesai'));
    const utuh = '#map, .card, .panel, table, svg';
    const bagian = [...konten.querySelectorAll('*')].filter((el) => ! el.parentElement.closest(utuh));
    const ukur = () => new Map(bagian.map((el) => [el, el.getBoundingClientRect()]));

    const awal = ukur();
    const terlipat = html.toggleAttribute('data-lipat');
    try { localStorage.setItem('menu-lipat', terlipat ? '1' : ''); } catch {}
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) { selesai(); return terlipat; }

    const akhir = ukur();
    const [lebar, sempit] = terlipat ? [akhir, awal] : [awal, akhir];
    const geser = [], muncul = [];
    const telusuri = (el) => {
        const l = lebar.get(el), s = sempit.get(el);
        if (! l.width || ! s.width || Math.min(l.top, s.top) > innerHeight || Math.max(l.bottom, s.bottom) < 0 || el.id === 'map') return;
        if (Math.abs(l.width - s.width) < 1) {
            const [x, y] = [s.left - l.left, s.top - l.top];
            if (Math.abs(x) > 0.5 || Math.abs(y) > 0.5) geser.push([el, `${x}px ${y}px`]);
        } else if (el.matches('.card, .panel')) muncul.push(...el.children);
        // translate tidak berlaku untuk teks dan elemen inline, jadi induknya yang diperlakukan utuh.
        else if (el.matches(utuh) || ! el.children.length || [...el.childNodes].some((n) => n.nodeType === 3 ? n.data.trim() : n.nodeType === 1 && getComputedStyle(n).display === 'inline')) muncul.push(el);
        else [...el.children].forEach(telusuri);
    };
    [...konten.children].forEach(telusuri);

    const munculkan = () => muncul.forEach((el) => el.animate({ opacity: [0, 1] }, { ...gerak, fill: 'none' }));
    const bingkai = document.querySelector('.menu-bingkai');
    const tepi = [[bingkai, '-188px'], [bingkai.firstElementChild, '188px'], [document.querySelector('.menu-lipat'), '-188px']];
    // Latar yang terlihat ikut tepi menu, supaya ujung kanannya tetap membulat. Ujung kirinya dijaga CSS ([data-gerak] di app.css).
    const latar = bingkai.querySelectorAll('.menu-baris[aria-current]:not(.menu-anak), .menu-baris[data-grup]');
    html.toggleAttribute('data-gerak', true);
    // Grup yang terbuka tetap di tempat selama bergerak: isinya memudar dan menu di bawahnya digeser naik.
    const isi = bingkai.querySelector('[data-grup][aria-expanded=true] + .menu-isi');
    const tinggi = isi?.offsetHeight;
    for (let li = isi?.parentElement.nextElementSibling; li; li = li.nextElementSibling) tepi.push([li, `0px ${-tinggi}px`]);
    const animasi = [
        konten.animate([], gerak), // penanda waktu, juga saat tidak ada yang digeser
        ...geser.map(([el, posisi]) => el.animate({ translate: terlipat ? [posisi, '0px 0px'] : ['0px 0px', posisi] }, gerak)),
        ...tepi.map(([el, x]) => el.animate({ translate: terlipat ? ['0px 0px', x] : [x, '0px 0px'] }, gerak)),
        ...[...latar].map((el) => el.animate({ translate: terlipat ? ['0px 0px', '-188px'] : ['-188px', '0px 0px'] }, { ...gerak, pseudoElement: '::after' })),
    ];
    if (isi) animasi.push(isi.animate({ opacity: terlipat ? [1, 0] : [0, 1] }, gerak));
    berjalan = true;
    if (terlipat) munculkan();

    Promise.allSettled(animasi.map((a) => a.finished)).then(() => {
        html.removeAttribute('data-gerak');
        animasi.forEach((a) => a.cancel());
        if (! terlipat) munculkan();
        berjalan = false;
        selesai();
    });

    return terlipat;
};

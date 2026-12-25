/**
 * Lipat menu samping. Geraknya sepenuhnya transisi CSS dari satu nilai, --menu di app.css: menu, isi halaman, dan peta
 * berubah di frame yang sama. Klik di tengah gerak berbalik dari posisi saat itu.
 *
 * @returns {boolean} apakah menu sekarang terlipat
 */
window.lipatMenu = () => {
    const konten = document.getElementById('konten');
    const terlipat = document.documentElement.toggleAttribute('data-lipat');
    try { localStorage.setItem('menu-lipat', terlipat ? '1' : ''); } catch {}

    // Gerak yang dibalik di tengah jalan ditolak promise-nya; klik terakhir yang memberi tahu peta.
    Promise.all(konten.getAnimations().map((a) => a.finished)).then(() => konten.dispatchEvent(new Event('menu-selesai')), () => {});

    return terlipat;
};

/** Panel melayang (dropdown dan menu titik tiga) serta sorotan yang bergeser ke posisi barunya. */
const gerak = { duration: 250, easing: 'cubic-bezier(0, 0, 0.2, 1)' };
const kalem = matchMedia('(prefers-reduced-motion: reduce)');

/** Panel di bawah tombol, atau di atasnya bila tidak muat. Skala buka-tutup berawal dari sudut di dekat tombol. */
window.letakPanel = (panel, tombol, { tinggi, sisi = 'left' }) => {
    const r = tombol.getBoundingClientRect();
    const naik = r.bottom + tinggi + 8 > innerHeight && r.top > innerHeight - r.bottom;
    Object.assign(panel.style, {
        inset: 'auto',
        [sisi]: (sisi === 'left' ? r.left : document.documentElement.clientWidth - r.right) + 'px',
        [naik ? 'bottom' : 'top']: (naik ? innerHeight - r.top : r.bottom) + 4 + 'px',
        transformOrigin: `${naik ? 'bottom' : 'top'} ${sisi}`,
    });
};

/**
 * Isi <x-select>. <select> asli tersembunyi dan tetap pemegang nilai: pilihan dibaca darinya dan perubahan dikirim lewat
 * event change, jadi wire:model bekerja seperti biasa.
 */
const sentuh = matchMedia('(pointer: coarse)');
document.addEventListener('alpine:init', () => window.Alpine.data('pilihan', (model, awal) => ({
    buka: false, cari: '', aktif: 0, semua: [],

    get nilai() { return String(this.$wire[model] ?? ''); },
    get teks() { return this.semua.find((o) => o.nilai === this.nilai)?.teks ?? awal; },
    get hasil() {
        const kata = this.cari.trim().toLowerCase();
        return this.semua.filter((o) => o.teks.toLowerCase().includes(kata));
    },

    init() {
        this.baca();
        // Teks pilihan bisa berubah saat Livewire memperbarui halaman, misalnya jumlahnya.
        new MutationObserver(() => this.baca()).observe(this.$refs.asli, { childList: true, subtree: true, characterData: true });
    },
    baca() { this.semua = [...this.$refs.asli.options].map((o) => ({ nilai: o.value, teks: o.text })); },
    akanBuka(e) {
        this.buka = e.newState === 'open';
        if (! this.buka) return;
        this.baca();
        this.cari = '';
        this.aktif = Math.max(0, this.semua.findIndex((o) => o.nilai === this.nilai));
        this.$refs.panel.style.minWidth = this.$refs.tombol.offsetWidth + 'px';
        this.letak();
    },
    letak() {
        const { panel, tombol } = this.$refs;
        panel.style.width = innerWidth < 1024 ? Math.max(tombol.offsetWidth, 96) + 'px' : '';
        window.letakPanel(panel, tombol, { tinggi: 360 });
    },
    // Papan ketik HP menggulir halaman saat kotak cari ditekan: panel mengikuti tombolnya, tidak tertutup.
    tergulir() {
        if (sentuh.matches && document.activeElement === this.$refs.cari) this.letak();
        else this.$refs.panel.hidePopover();
    },
    terbuka() {
        // Di layar sentuh kotak cari tidak langsung difokus, supaya papan ketik tidak menutupi pilihannya.
        ((! sentuh.matches && this.$refs.cari) || this.$refs.daftar).focus({ preventScroll: true });
        this.gulir();
    },
    gulir() { this.$nextTick(() => this.$refs.daftar.querySelector('[data-aktif]')?.scrollIntoView({ block: 'nearest' })); },
    tekan(e) {
        const akhir = this.hasil.length - 1;
        const tujuan = { ArrowDown: Math.min(this.aktif + 1, akhir), ArrowUp: Math.max(this.aktif - 1, 0), PageDown: akhir, PageUp: 0 }[e.key];
        if (tujuan !== undefined) { this.aktif = tujuan; this.gulir(); }
        else if (e.key === 'Enter') { if (this.hasil[this.aktif]) this.pilih(this.hasil[this.aktif]); }
        else return;
        e.preventDefault();
    },
    pilih(o) {
        this.$refs.panel.hidePopover();
        if (o.nilai === this.nilai) return;
        this.$refs.asli.value = o.nilai;
        this.$refs.asli.dispatchEvent(new Event('change', { bubbles: true }));
    },
})));

/** Sorotan digambar oleh ::after, jadi cukup dimulai dari kotak lama lalu bergeser ke tempatnya sendiri. */
function geser(el, dari) {
    const ke = el.getBoundingClientRect();
    if (kalem.matches || ! dari.width || ! ke.width) return;
    el.animate({
        transformOrigin: ['0 0', '0 0'],
        transform: [`translate(${dari.left - ke.left}px, ${dari.top - ke.top}px) scale(${dari.width / ke.width}, ${dari.height / ke.height})`, 'none'],
    }, { ...gerak, pseudoElement: '::after' });
}

// Pil tab bergeser saat ditekan, tanpa menunggu jawaban server.
document.addEventListener('click', (e) => {
    const tab = e.target.closest?.('.tab');
    const lama = tab?.parentElement.querySelector('.tab[data-loading]') ?? tab?.parentElement.querySelector('.tab[aria-pressed=true]');
    if (lama && lama !== tab) geser(tab, lama.getBoundingClientRect());
}, true);

// Menu digambar ulang tiap pindah halaman, jadi posisi sorotan lama dicatat sebelum halaman diganti.
const sorotan = () => [...document.querySelectorAll('.menu-baris[aria-current]')].find((el) => el.checkVisibility({ visibilityProperty: true })) ?? document.querySelector('.menu-grup-aktif');
let asal = null;
document.addEventListener('livewire:navigating', () => { asal = sorotan()?.getBoundingClientRect(); });
document.addEventListener('livewire:navigated', () => {
    const el = sorotan();
    if (asal && el && ! kalem.matches) {
        geser(el, asal);
        // Selama bergeser di bawah menu lain, supaya teksnya tidak tertutup. Tidak menetap: z-index negatif membuat menu tidak bisa diklik.
        el.animate({ zIndex: [-1, -1] }, gerak);
    }
    asal = null;
});

// Menu digambar ulang tiap pindah halaman; gelombang logo melanjutkan posisinya, tidak mulai dari awal.
const arus = () => [...document.querySelectorAll('.logo-arus')].flatMap((el) => el.getAnimations());
let mulaiArus = null;
document.addEventListener('livewire:navigating', () => { mulaiArus = arus()[0]?.startTime ?? null; });
document.addEventListener('livewire:navigated', () => { if (mulaiArus !== null) arus().forEach((a) => { a.startTime = mulaiArus; }); });

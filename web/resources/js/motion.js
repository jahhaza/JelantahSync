import { gsap } from 'gsap';
import { CustomEase } from 'gsap/CustomEase';

/**
 * Gerak halaman. Penanda di Blade:
 *   data-masuk   muncul sekali saat halaman dibuka
 *   data-gulir   halaman panjang: gulir halus (Lenis) dan data-muncul saat digulir (ScrollTrigger)
 * CSS menyembunyikan data-masuk sampai <html> diberi kelas "siap", supaya isi tidak tampil lalu hilang lagi.
 */
const kalem = matchMedia('(prefers-reduced-motion: reduce)');
// lazy: false, supaya posisi awal langsung tertulis dan isi tidak sempat terlihat satu frame sebelum bergerak.
gsap.registerPlugin(CustomEase);
// Durasi dan easing sama dengan --gerak di app.css.
const gaya = { duration: 0.25, ease: CustomEase.create('gerak', '0.4,0,0.2,1'), clearProps: 'opacity,transform', lazy: false };
let animasi = null;
let lenis = null;
let kunjungan = 0;

// Semua elemen kembali tampil biasa. Dipakai juga setelah update Livewire, supaya tidak ada yang terulang.
function lepas() {
    animasi?.revert();
    animasi = null;
}

function bersihkan() {
    kunjungan++;
    lepas();
    lenis?.destroy();
    lenis = null;
}

async function pasang() {
    bersihkan();
    const html = document.documentElement;
    const masuk = [...document.querySelectorAll('[data-masuk]')];
    // Tidak dianimasikan bila sudah terlihat: kembali lewat tombol Back, atau JS terlambat dan CSS sudah menampilkannya.
    const terlihat = html.classList.contains('siap') || masuk.some((el) => getComputedStyle(el).opacity === '1');

    animasi = gsap.context(() => {});
    if (masuk.length && ! terlihat && ! kalem.matches) {
        animasi.add(() => gsap.fromTo(masuk, { opacity: 0, y: 10 }, { opacity: 1, y: 0, stagger: 0.04, ...gaya }));
    }
    html.classList.add('siap');

    if (! document.querySelector('[data-gulir]') || kalem.matches) return;

    const ini = kunjungan;
    const [{ ScrollTrigger }, { default: Lenis }] = await Promise.all([import('gsap/ScrollTrigger'), import('lenis'), import('lenis/dist/lenis.css')]);
    if (ini !== kunjungan) return; // sudah pindah halaman selagi mengunduh

    gsap.registerPlugin(ScrollTrigger);
    lenis = new Lenis({ autoRaf: true, lerp: 0.14, prevent: (el) => el.matches('#menu, #map, .panel, [popover], [role=dialog], dialog') });
    lenis.on('scroll', ScrollTrigger.update);

    // Hanya yang masih di bawah layar; yang sudah terlihat tidak disentuh.
    animasi?.add(() => [...document.querySelectorAll('[data-muncul]')]
        .filter((el) => el.getBoundingClientRect().top > innerHeight)
        .forEach((el) => gsap.from(el, { opacity: 0, y: 10, ...gaya, scrollTrigger: { trigger: el, start: 'clamp(top 95%)', once: true } })));
}

document.addEventListener('livewire:navigated', pasang);
document.addEventListener('livewire:navigating', bersihkan);
addEventListener('beforeprint', lepas);
kalem.addEventListener('change', () => kalem.matches && bersihkan());

const boot = () => {
    window.Livewire.hook('morphed', lepas);
    // Ganti tab, sortir, atau halaman tabel: hanya baris yang baru datang yang muncul halus (CSS).
    window.Livewire.hook('morph.added', ({ el }) => el.matches?.('.data-table tr') && el.classList.add('muncul'));
};
if (window.Livewire) boot();
else document.addEventListener('livewire:init', boot);

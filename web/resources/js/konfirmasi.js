/**
 * Konfirmasi sebelum aksi, menggantikan confirm() bawaan browser. Pada tombolnya:
 *   data-yakin="Hapus mesin JS-001?"   judul; tanpa nilai ini tombol langsung bekerja
 *   data-yakin-isi, data-yakin-tombol  akibatnya, dan teks tombol setuju
 *   data-yakin-bahaya                  tombol setuju berwarna merah
 */
let lolos = null;

document.addEventListener('click', (e) => {
    const el = e.target.closest?.('[data-yakin]');
    if (! el || el.disabled || el === lolos) return;
    e.preventDefault();
    e.stopImmediatePropagation();

    const dialog = document.getElementById('konfirmasi');
    const ya = dialog.querySelector('[value=ya]');
    dialog.querySelector('h2').textContent = el.dataset.yakin;
    dialog.querySelector('p').textContent = el.dataset.yakinIsi;
    ya.textContent = el.dataset.yakinTombol;
    ya.className = 'yakinBahaya' in el.dataset ? 'btn-danger' : 'btn-primary';
    dialog.returnValue = ''; // Escape tidak mengubahnya, jadi jawaban lama harus dihapus

    dialog.onclose = () => {
        // Isi menu titik tiga sudah tertutup, jadi fokus kembali ke tombol titik tiganya.
        (el.closest('[popover]')?.previousElementSibling ?? el).focus();
        if (dialog.returnValue !== 'ya') return;
        lolos = el;
        el.click();
        lolos = null;
    };
    dialog.showModal();
}, true);

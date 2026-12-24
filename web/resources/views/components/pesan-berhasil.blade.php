{{-- Kabar bahwa simpan atau hapus berhasil, dari event yang sudah dikirim tiap halaman. @persist: tetap tampil saat pindah ke halaman daftar. --}}
@persist('pesan-berhasil')
<div x-data="{ teks: '', tampil: false, tunda: null, kabari(t) { clearTimeout(this.tunda); this.teks = t; this.tampil = true; this.tunda = setTimeout(() => this.tampil = false, 5000); } }"
     @foreach (__('label.success') as $event => $teks) x-on:{{ $event }}.window="kabari(@js($teks))" @endforeach
     role="status" class="pointer-events-none fixed inset-x-4 bottom-20 z-40 lg:bottom-4 lg:left-auto lg:right-4">
    <div x-show="tampil" x-cloak x-transition.opacity.duration.250ms class="panel flex items-center gap-3 px-4 py-3 text-sm font-semibold text-navy-950 lg:w-80">
        <x-icon name="check" class="h-5 w-5 text-navy-800" /><p x-text="teks"></p>
    </div>
</div>
@endpersist

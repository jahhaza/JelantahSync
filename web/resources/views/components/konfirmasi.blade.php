{{-- Satu dialog konfirmasi untuk seluruh aplikasi, diisi resources/js/konfirmasi.js dari atribut data-yakin pada tombol. Rupanya sama dengan <x-dialog>. --}}
<dialog id="konfirmasi" role="alertdialog" aria-labelledby="konfirmasi-judul" aria-describedby="konfirmasi-isi" class="panel muncul m-auto w-[calc(100%-32px)] max-w-lg p-0 backdrop:bg-navy-950/50">
    <form method="dialog">
        <div class="card-head flex-nowrap">
            <h2 id="konfirmasi-judul"></h2>
            <button value="" aria-label="{{ __('Tutup') }}" class="btn-ikon -my-1 -mr-2 h-11 w-11 shrink-0 lg:h-9 lg:w-9"><x-icon name="close" /></button>
        </div>
        <div class="space-y-4 p-4">
            <p id="konfirmasi-isi" class="text-sm text-slate-700"></p>
            <div class="flex justify-end gap-2">
                <x-button type="submit" value="" variant="secondary" autofocus>{{ __('Batal') }}</x-button>
                <x-button type="submit" value="ya"></x-button>
            </div>
        </div>
    </form>
</dialog>

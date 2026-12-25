{{-- Rentang tanggal WIB, mengisi properti $from dan $to. --}}
@foreach (['from' => __('Dari'), 'to' => __('Sampai')] as $model => $teks)
    <label class="flex items-center gap-2 text-xs text-slate-600"><span class="w-20 shrink-0 lg:w-auto">{{ $teks }}</span><input type="date" wire:model.live="{{ $model }}" class="field min-w-0 flex-1" /></label>
@endforeach

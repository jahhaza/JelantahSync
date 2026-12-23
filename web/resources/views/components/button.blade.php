@props(['variant' => 'primary', 'href' => null])
{{-- Tiga jenis: primary (aksi utama, satu per halaman), secondary, danger. --}}
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'btn-'.$variant]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => 'btn-'.$variant]) }}>{{ $slot }}</button>
@endif

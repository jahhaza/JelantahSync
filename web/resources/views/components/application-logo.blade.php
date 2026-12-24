@props(['id', 'versi' => 'lengkap', 'arus' => false])
{{-- Sumber gambarnya public/logo/*.svg. id wajib berbeda tiap logo di satu halaman: mask milik logo yang sedang disembunyikan tidak berlaku untuk logo lain. --}}
@php $svg = file_get_contents(public_path("logo/$versi.svg")); @endphp
@if ($arus)
    {{-- Gelombang mengalir. Batas kuning dan biru di logo berulang tepat tiap 72 unit, selebar simbolnya, jadi digambar dua kali lalu digeser satu periode.
         Gelombangnya <svg> sendiri, bukan <g>, supaya digerakkan GPU dan peta tidak ikut terbebani. --}}
    @php
        $atas = str_repeat('q13.933-13.933 24.528-13.012q9.606.835 16.986 13.751q5.561 9.731 11.514 10.249q7.345.639 18.972-10.988', 3);
        $bawah = str_repeat('q11.627-11.627 18.972-10.988q5.953.518 11.514 10.249q7.38 12.916 16.986 13.751q10.595.921 24.528-13.012', 3);
    @endphp
    <span role="img" aria-label="JelantahSync" {{ $attributes->class(['relative block shrink-0']) }}>
        {!! str_replace('<svg ', '<svg aria-hidden="true" class="h-full w-auto" ', preg_replace('~<mask.*</mask><g mask=.*?</g>~s', '', $svg)) !!}
        <svg width="0" height="0" class="absolute" aria-hidden="true"><clipPath id="tetes-{{ $id }}" clipPathUnits="objectBoundingBox"><path transform="scale(.0138888889 .0108695652) translate(-14 -4)" d="M14,60A36 36 0 0 1 22.4,36.9L50,4L77.6,36.9A36 36 0 0 1 86,60A36 36 0 0 1 14,60Z"/></clipPath></svg>
        <span class="absolute left-0 top-0 h-full overflow-hidden" style="aspect-ratio: 72 / 92; clip-path: url(#tetes-{{ $id }})">
            <svg class="logo-arus h-full w-auto max-w-none" viewBox="14 4 144 92" aria-hidden="true"><path fill="#E9B44C" d="M11.525 57.525{{ $atas }}V0H11.525Z"/><path fill="#1B2F5E" d="M-55.525 62.475{{ $bawah }}V100H-55.525Z"/></svg>
        </span>
    </span>
@else
    {!! str_replace(['<svg ', 'id="gelombang"', '#gelombang'], ['<svg role="img" aria-label="JelantahSync" '.$attributes->class(['shrink-0']).' ', "id=\"gelombang-$id\"", "#gelombang-$id"], $svg) !!}
@endif

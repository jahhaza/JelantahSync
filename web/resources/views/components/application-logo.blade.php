@props(['id', 'versi' => 'lengkap'])
{{-- Sumber gambarnya public/logo/*.svg. id wajib berbeda tiap logo di satu halaman: mask milik logo yang sedang disembunyikan tidak berlaku untuk logo lain. --}}
{!! str_replace(['<svg ', 'id="gelombang"', '#gelombang'], ['<svg role="img" aria-label="JelantahSync" '.$attributes->class(['shrink-0']).' ', "id=\"gelombang-$id\"", "#gelombang-$id"], file_get_contents(public_path("logo/$versi.svg"))) !!}

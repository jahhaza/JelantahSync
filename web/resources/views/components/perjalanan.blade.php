@props(['liter'])
{{-- Muatan yang tidak cukup sekali angkut. Pembagian titik per perjalanan tidak tersimpan, jadi yang disebut hanya jumlah minimalnya. --}}
@php($muat = (int) config('jelantahsync.routes.vehicle_capacity_l'))
@if ($liter > $muat)
    <x-notice icon="truck" {{ $attributes }}><strong class="font-semibold">{{ __('Perlu minimal') }} {{ (int) ceil($liter / $muat) }} {{ __('perjalanan') }}.</strong> {{ __('Muatan') }} {{ \App\Support\Format::liter($liter, 0) }}, {{ __('kapasitas kendaraan') }} {{ \App\Support\Format::liter($muat, 0) }}.</x-notice>
@endif

@props(['status'])
<x-titik :warna="$status" {{ $attributes }}>{{ __('label.device.'.$status) }}</x-titik>

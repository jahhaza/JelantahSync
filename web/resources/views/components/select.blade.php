@props(['label', 'all', 'options'])
<select aria-label="{{ $label }}" {{ $attributes->merge(['class' => 'field']) }}>
    <option value="">{{ $all }}</option>
    @foreach ($options as $value => $teks)<option value="{{ $value }}">{{ $teks }}</option>@endforeach
</select>

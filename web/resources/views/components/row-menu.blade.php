@props(['id', 'label'])
{{-- Popover bawaan browser: tidak terpotong wadah tabel, tertutup dengan Escape atau klik di luar. --}}
<button type="button" popovertarget="{{ $id }}" aria-label="{{ $label }}" class="flex h-11 w-11 items-center justify-center rounded-lg text-slate-600 transition-colors duration-150 hover:bg-slate-200 hover:text-slate-900 lg:h-9 lg:w-9">
    <x-icon name="more" />
</button>
<div id="{{ $id }}" popover x-data
     x-on:beforetoggle="if ($event.newState === 'open') {
         const r = $el.previousElementSibling.getBoundingClientRect(), naik = r.bottom + 220 > innerHeight;
         Object.assign($el.style, { inset: 'auto', right: (document.documentElement.clientWidth - r.right) + 'px', top: naik ? 'auto' : r.bottom + 4 + 'px', bottom: naik ? innerHeight - r.top + 4 + 'px' : 'auto' });
     }"
     x-on:scroll.window.capture.passive="$el.matches(':popover-open') && $el.hidePopover()"
     class="panel m-0 w-52 p-1">
    {{ $slot }}
</div>

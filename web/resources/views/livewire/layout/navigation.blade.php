<?php

use App\Livewire\Actions\Logout;
use Livewire\Volt\Component;

new class extends Component
{
    /**
     * Log the current user out of the application.
     */
    public function logout(Logout $logout): void
    {
        $logout();

        $this->redirect('/', navigate: true);
    }

    /** Menu per kelompok: [label, rute, pola aktif, ikon]. Hak akses tetap dijaga policy tiap halaman. */
    public function with(): array
    {
        $role = auth()->user()->role;

        if ($role === 'collector') {
            return ['groups' => ['' => [
                ['Beranda', 'dashboard', 'dashboard', 'dashboard'],
                ['Rencana Angkut', 'routes.index', 'routes.*', 'truck'],
            ]]];
        }

        $admin = $role === 'admin';

        return ['groups' => [
            'Pantau' => [
                ['Dashboard', 'dashboard', 'dashboard', 'dashboard'],
                ['Mesin', 'devices.index', 'devices.*', 'device'],
                ['Anomali', 'anomalies.index', 'anomalies.*', 'alert'],
            ],
            'Pengangkutan' => array_filter([
                ['Rencana Angkut', 'routes.index', 'routes.*', 'truck'],
                $admin ? ['Batch', 'batches.index', 'batches.*', 'batch'] : null,
                $admin ? ['Offtaker', 'offtakers.index', 'offtakers.*', 'building'] : null,
            ]),
            'Data master' => [
                ['SWK', 'swk.index', 'swk.*', 'pin'],
                ['Pedagang', 'vendors.index', 'vendors.*', 'users'],
                ['Kartu', 'cards.index', 'cards.*', 'card'],
            ],
            'Evaluasi' => array_filter([
                ['Laporan', 'reports.monthly', 'reports.*', 'report'],
                ['Metrik SWK', 'metrics.index', 'metrics.*', 'chart'],
                ['Rekomendasi Kebijakan', 'recommendations.index', 'recommendations.*', 'idea'],
                $admin ? ['Audit Log', 'audit-logs.index', 'audit-logs.*', 'history'] : null,
            ]),
        ]];
    }
}; ?>

<div x-data="{ open: false }" x-on:keydown.escape.window="open = false">
    <div class="sticky top-0 z-30 flex h-14 items-center gap-3 bg-navy-950 px-2 text-white lg:hidden">
        <button type="button" x-on:click="open = true" :aria-expanded="open" aria-controls="menu" aria-label="{{ __('Buka menu') }}" class="flex h-11 w-11 items-center justify-center rounded-lg hover:bg-navy-800 focus-visible:outline-white">
            <x-icon name="menu" class="h-6 w-6" />
        </button>
        <a href="{{ route('dashboard') }}" wire:navigate class="flex min-h-[44px] items-center gap-2 font-mono font-semibold focus-visible:outline-white">
            <x-application-logo class="h-7 w-7" />JelantahSync
        </a>
    </div>

    <div x-show="open" x-cloak x-transition.opacity x-on:click="open = false" class="fixed inset-0 z-40 bg-black/60 lg:hidden"></div>

    <aside id="menu" class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col bg-navy-950 text-navy-100 transition-[transform,visibility] duration-200 lg:visible lg:translate-x-0"
           :class="open ? 'visible translate-x-0' : 'invisible -translate-x-full'">
        <a href="{{ route('dashboard') }}" wire:navigate class="flex h-16 shrink-0 items-center gap-3 px-4 font-mono text-lg font-semibold text-white focus-visible:outline-white">
            <x-application-logo class="h-8 w-8" />JelantahSync
        </a>

        <nav aria-label="{{ __('Menu utama') }}" class="flex-1 overflow-y-auto px-2 pb-4">
            @foreach ($groups as $group => $items)
                @if ($group)
                    <p class="px-3 pb-1 pt-3 text-xs font-medium text-navy-300">{{ $group }}</p>
                @endif
                @foreach ($items as [$label, $to, $pattern, $icon])
                    @php($active = request()->routeIs($pattern))
                    <a href="{{ route($to) }}" wire:navigate @if ($active) aria-current="page" @endif
                       class="flex min-h-[44px] items-center gap-3 rounded-lg px-3 text-sm transition-colors duration-200 focus-visible:outline-white lg:min-h-[34px] {{ $active ? 'bg-white font-semibold text-navy-950' : 'hover:bg-navy-800 hover:text-white' }}">
                        <x-icon :name="$icon" />{{ $label }}
                    </a>
                @endforeach
            @endforeach
        </nav>

        <div class="flex shrink-0 items-center gap-1 border-t border-navy-800 p-2">
            <a href="{{ route('profile') }}" wire:navigate class="flex min-h-[44px] min-w-0 flex-1 items-center gap-3 rounded-lg px-3 py-1 transition-colors duration-200 hover:bg-navy-800 focus-visible:outline-white">
                <x-icon name="user" />
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-white" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name"></span>
                    <span class="block text-xs text-navy-200">{{ __('label.role.'.auth()->user()->role) }}</span>
                </span>
            </a>
            <button type="button" wire:click="logout" aria-label="{{ __('Keluar') }}" title="{{ __('Keluar') }}" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg transition-colors duration-200 hover:bg-navy-800 hover:text-white focus-visible:outline-white">
                <x-icon name="logout" />
            </button>
        </div>
    </aside>

    @if (auth()->user()->role === 'collector')
        <nav aria-label="{{ __('Menu cepat') }}" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-2 border-t border-slate-300 bg-white pb-[env(safe-area-inset-bottom)] lg:hidden">
            @foreach ($groups[''] as [$label, $to, $pattern, $icon])
                @php($active = request()->routeIs($pattern))
                <a href="{{ route($to) }}" wire:navigate @if ($active) aria-current="page" @endif
                   class="flex min-h-[60px] flex-col items-center justify-center gap-1 border-t-4 text-xs {{ $active ? 'border-navy-800 font-semibold text-navy-900' : 'border-transparent text-slate-600' }}">
                    <x-icon :name="$icon" />{{ $label }}
                </a>
            @endforeach
        </nav>
    @endif
</div>

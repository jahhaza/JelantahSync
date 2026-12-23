<?php

use App\Livewire\Actions\Logout;
use App\Models\Anomaly;
use App\Support\Format;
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

    /**
     * Isi menu: [label, ikon, rute, pola aktif] atau grup [label, ikon, 'isi' => [[label, rute, pola aktif], ...]].
     * Hak akses tetap dijaga policy tiap halaman.
     */
    public function with(): array
    {
        $user = auth()->user();

        if ($user->role === 'collector') {
            return ['anomali' => 0, 'menu' => [
                ['Beranda', 'dashboard', 'dashboard', 'dashboard'],
                ['Rencana Angkut', 'truck', 'routes.index', 'routes.*'],
            ]];
        }

        $admin = $user->isAdmin();

        return [
            // Cakupan sama dengan halaman Anomali: operator hanya SWK miliknya.
            'anomali' => Anomaly::open()
                ->unless($admin, fn ($q) => $q->whereHas('device', fn ($d) => $d->whereIn('swk_id', $user->swks()->select('swk_id'))))
                ->count(),
            'menu' => [
                ['Dashboard', 'dashboard', 'dashboard', 'dashboard'],
                ['Mesin', 'device', 'devices.index', 'devices.*'],
                ['Anomali', 'alert', 'anomalies.index', 'anomalies.*'],
                ['Pengangkutan', 'truck', 'isi' => array_filter([
                    ['Rencana Angkut', 'routes.index', 'routes.*'],
                    $admin ? ['Batch', 'batches.index', 'batches.*'] : null,
                    $admin ? ['Offtaker', 'offtakers.index', 'offtakers.*'] : null,
                ])],
                ['Data master', 'layers', 'isi' => [
                    ['SWK', 'swk.index', 'swk.*'],
                    ['Pedagang', 'vendors.index', 'vendors.*'],
                    ['Kartu', 'cards.index', 'cards.*'],
                ]],
                ['Evaluasi', 'chart', 'isi' => array_filter([
                    ['Laporan', 'reports.monthly', 'reports.*'],
                    ['Metrik SWK', 'metrics.index', 'metrics.*'],
                    ['Rekomendasi Kebijakan', 'recommendations.index', 'recommendations.*'],
                    $admin ? ['Audit Log', 'audit-logs.index', 'audit-logs.*'] : null,
                ])],
            ],
        ];
    }
}; ?>

<div x-data="{
        open: false,
        grup: [...$el.querySelectorAll('[data-grup][aria-expanded=true]')].map((b) => b.dataset.grup),
        terlipat: document.documentElement.hasAttribute('data-lipat'),
        simpan(kunci, nilai) { try { localStorage.setItem(kunci, nilai) } catch {} },
        lipat() {
            this.terlipat = document.documentElement.toggleAttribute('data-lipat');
            this.simpan('menu-lipat', this.terlipat ? '1' : '');
        },
        tekanGrup(nama, li) {
            {{-- Saat terlipat isi grup ada di panel melayang, bukan di accordion. --}}
            if (this.terlipat && matchMedia('(min-width: 1280px)').matches) return li.querySelector('.menu-melayang a').focus();
            this.grup = this.grup.includes(nama) ? this.grup.filter((g) => g !== nama) : [...this.grup, nama];
            this.simpan('menu-grup', JSON.stringify(this.grup));
        },
        {{-- Panel melayang saat terlipat: tampil lewat CSS pada hover atau fokus keyboard, Escape menutupnya. --}}
        tip: {
            ['x-on:mouseenter']() { this.letak(this.$el) },
            ['x-on:focusin']() { this.letak(this.$el) },
            ['x-on:keydown.escape']() { this.$el.setAttribute('data-senyap', '') },
        },
        letak(li) {
            const panel = li.querySelector('.menu-melayang');
            li.removeAttribute('data-senyap');
            panel.style.top = Math.min(li.getBoundingClientRect().top, innerHeight - panel.offsetHeight - 8) + 'px';
        },
     }" x-on:keydown.escape.window="open = false">
    <div class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-slate-200 bg-white px-2 text-navy-950 xl:hidden">
        <button type="button" x-on:click="open = true" :aria-expanded="open" aria-controls="menu" aria-label="{{ __('Buka menu') }}" class="flex h-11 w-11 items-center justify-center rounded-lg transition-colors duration-200 hover:bg-slate-100">
            <x-icon name="menu" class="h-6 w-6" />
        </button>
        <a href="{{ route('dashboard') }}" wire:navigate class="flex min-h-[44px] items-center gap-2 font-bold">
            <x-application-logo class="h-7 w-7" />JelantahSync
        </a>
    </div>

    <div x-show="open" x-cloak x-transition.opacity.duration.200ms x-on:click="open = false" class="fixed inset-0 z-40 bg-navy-950/50 xl:hidden"></div>

    <aside id="menu" x-trap.noscroll="open" :class="open && 'menu-buka'">
        <div class="menu-tip shrink-0" x-bind="tip">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex h-[72px] items-center gap-3 overflow-hidden px-5 font-bold tracking-tight text-navy-950 focus-visible:-outline-offset-2">
                <x-application-logo class="h-8 w-8 shrink-0" /><span class="menu-label">JelantahSync</span>
            </a>
            <div class="menu-melayang" aria-hidden="true"><div class="panel ml-3 whitespace-nowrap px-3 py-2 text-sm font-medium text-navy-950">JelantahSync</div></div>
        </div>
        <div class="menu-tip" x-bind="tip">
            <button type="button" x-on:click="lipat()" :aria-expanded="! terlipat" aria-controls="menu" :aria-label="terlipat ? @js(__('Bentangkan menu')) : @js(__('Lipat menu'))"
                    class="menu-lipat absolute -right-3 top-6 hidden h-6 w-6 items-center justify-center rounded-full border border-slate-300 bg-white text-navy-800 shadow-panel transition-colors duration-200 hover:bg-navy-50 xl:flex">
                <x-icon name="next" class="menu-panah h-4 w-4" />
            </button>
            <div class="menu-melayang" aria-hidden="true"><div class="panel ml-3 whitespace-nowrap px-3 py-2 text-sm font-medium text-navy-950">{{ __('Bentangkan menu') }}</div></div>
        </div>

        <nav aria-label="{{ __('Menu utama') }}" class="flex-1 overflow-y-auto overflow-x-hidden px-3 pb-4">
            <ul class="space-y-1">
                @foreach ($menu as $m)
                    @php([$label, $icon] = $m)
                    <li x-bind="tip">
                        @isset($m['isi'])
                            @php($aktif = request()->routeIs(...array_column($m['isi'], 2)))
                            <button type="button" data-grup="{{ $label }}" x-on:click="tekanGrup(@js($label), $el.parentElement)" aria-expanded="{{ $aktif ? 'true' : 'false' }}" :aria-expanded="grup.includes(@js($label))"
                                    aria-controls="grup-{{ Str::slug($label) }}" class="menu-baris {{ $aktif ? 'menu-grup-aktif' : '' }}">
                                <x-icon :name="$icon" /><span class="menu-label flex-1 text-left">{{ $label }}</span><x-icon name="next" class="menu-label menu-panah-grup h-4 w-4" />
                            </button>
                            <div id="grup-{{ Str::slug($label) }}" class="menu-isi">
                                <ul>
                                    @foreach ($m['isi'] as [$teks, $to, $pattern])
                                        <li><a href="{{ route($to) }}" wire:navigate @if (request()->routeIs($pattern)) aria-current="page" @endif class="menu-baris menu-anak"><span class="menu-label">{{ $teks }}</span></a></li>
                                    @endforeach
                                </ul>
                            </div>
                            <div class="menu-melayang">
                                <div class="panel w-56 p-1">
                                    <p class="px-3 py-2 text-xs font-medium text-slate-600">{{ $label }}</p>
                                    @foreach ($m['isi'] as [$teks, $to, $pattern])
                                        <a href="{{ route($to) }}" wire:navigate @if (request()->routeIs($pattern)) aria-current="page" @endif class="menu-item">{{ $teks }}</a>
                                    @endforeach
                                </div>
                            </div>
                        @else
                            @php($jumlah = $label === 'Anomali' ? $anomali : 0)
                            <a href="{{ route($m[2]) }}" wire:navigate @if (request()->routeIs($m[3])) aria-current="page" @endif class="menu-baris">
                                <x-icon :name="$icon" /><span class="menu-label flex-1">{{ $label }}</span>
                                @if ($jumlah)
                                    <span class="menu-titik" aria-hidden="true"></span>
                                    <span class="menu-label rounded-full bg-status-red px-2 text-xs font-semibold leading-6 text-white">{{ Format::angka($jumlah) }}<span class="sr-only"> {{ __('anomali terbuka') }}</span></span>
                                @endif
                            </a>
                            <div class="menu-melayang" aria-hidden="true"><div class="panel whitespace-nowrap px-3 py-2 text-sm font-medium text-navy-950">{{ $label }}{{ $jumlah ? ', '.Format::angka($jumlah).' '.__('terbuka') : '' }}</div></div>
                        @endisset
                    </li>
                @endforeach
            </ul>
        </nav>

        <ul class="shrink-0 space-y-1 border-t border-slate-200 px-3 py-2">
            <li x-bind="tip">
                <a href="{{ route('profile') }}" wire:navigate @if (request()->routeIs('profile')) aria-current="page" @endif class="menu-baris py-1">
                    <x-icon name="user" />
                    <span class="menu-label">
                        <span class="block text-sm font-semibold text-slate-900" x-data="{{ json_encode(['name' => auth()->user()->name]) }}" x-text="name" x-on:profile-updated.window="name = $event.detail.name">{{ auth()->user()->name }}</span>
                        <span class="block text-xs font-normal text-slate-600">{{ __('label.role.'.auth()->user()->role) }}</span>
                    </span>
                </a>
                <div class="menu-melayang" aria-hidden="true"><div class="panel whitespace-nowrap px-3 py-2 text-sm font-medium text-navy-950">{{ __('Profil') }} {{ auth()->user()->name }}</div></div>
            </li>
            <li x-bind="tip">
                <button type="button" wire:click="logout" class="menu-baris"><x-icon name="logout" /><span class="menu-label">{{ __('Keluar') }}</span></button>
                <div class="menu-melayang" aria-hidden="true"><div class="panel whitespace-nowrap px-3 py-2 text-sm font-medium text-navy-950">{{ __('Keluar') }}</div></div>
            </li>
        </ul>
    </aside>

    @if (auth()->user()->role === 'collector')
        <nav aria-label="{{ __('Menu cepat') }}" class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-2 border-t border-slate-300 bg-white pb-[env(safe-area-inset-bottom)] xl:hidden">
            @foreach ($menu as [$label, $icon, $to, $pattern])
                @php($active = request()->routeIs($pattern))
                <a href="{{ route($to) }}" wire:navigate @if ($active) aria-current="page" @endif
                   class="flex min-h-[60px] flex-col items-center justify-center gap-1 border-t-4 text-xs {{ $active ? 'border-navy-800 font-semibold text-navy-900' : 'border-transparent text-slate-600' }}">
                    <x-icon :name="$icon" />{{ $label }}
                </a>
            @endforeach
        </nav>
    @endif
</div>

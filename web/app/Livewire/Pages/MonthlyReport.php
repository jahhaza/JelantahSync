<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Deposit;
use App\Models\Device;
use Livewire\Attributes\Url;
use App\Services\MonthlyReportService;
use App\Support\Format;
use Livewire\Attributes\Layout;
use Illuminate\Support\Carbon;
use Livewire\Component;

/** FR-90: laporan bulanan per SWK dan per pedagang. */
#[Layout('layouts.app')]
class MonthlyReport extends Component
{
    use SortsAndPaginates;

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(as: 'rincian', except: '')]
    public string $tab = '';

    public string $month = '';
    public array $report = [];

    public array $summary = [];

    public function mount(): void
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'operator'], true), 403);
        $this->month = now()->timezone(config('jelantahsync.timezone.display'))->format('Y-m');
        $this->load();
    }

    public function load(): void
    {
        $filter = [Carbon::parse($this->month.'-01'), auth()->user()->visibleSwkIds()];
        $this->report = app(MonthlyReportService::class)->build(...$filter);
        $this->summary = app(MonthlyReportService::class)->summary(...$filter);
    }

    public function updatedMonth(): void
    {
        $this->validate(['month' => ['required', 'date_format:Y-m']]);
        $this->load();
    }

    /** Kolom tiap rincian berbeda, jadi urutannya tidak dibawa. */
    public function updatedTab(): void
    {
        $this->reset('sort', 'dir');
    }

    public function resetFilters(): void
    {
        $this->reset('search');
        $this->resetPage();
    }

    /** Bulan yang bisa dipilih: dari setoran pertama sampai bulan ini, terbaru dulu. */
    private function months(): array
    {
        $tz = config('jelantahsync.timezone.display');
        $kini = now($tz)->startOfMonth();
        $awal = Carbon::parse(Deposit::min('device_ts') ?? $kini)->timezone($tz)->startOfMonth();
        $bulan = [];
        for ($b = $kini->copy(); $b->gte($awal); $b->subMonth()) {
            $bulan[$b->format('Y-m')] = $b->translatedFormat('F Y');
        }

        return $bulan + [$this->month => rescue(fn () => Carbon::parse($this->month.'-01')->translatedFormat('F Y'), $this->month, false)];
    }

    public function render()
    {
        $num = fn (string $label) => ['label' => $label, 'num' => true];
        if ($this->tab === '') {
            $columns = ['nama' => ['label' => __('SWK')], 'kode' => ['label' => __('Kode SWK')], 'liter' => $num(__('Terkumpul')), 'pedagang' => $num(__('Pedagang aktif')), 'ditolak' => $num(__('Setoran ditolak')), 'terjual' => $num(__('Terjual')), 'nilai' => $num(__('Estimasi nilai'))];
            $rows = collect($this->report['swk'])->map(fn (array $r) => [
                'kode' => $r['swk_code'], 'nama' => $r['swk_name'], 'swk' => $r['swk_code'],
                'urut' => ['nama' => $r['swk_name'], 'kode' => $r['swk_code'], 'liter' => $r['volume_l'], 'pedagang' => $r['active_vendors'], 'ditolak' => $r['rejected_deposits'], 'terjual' => $r['sold_l'], 'nilai' => $r['estimated_value']],
            ]);
        } else {
            $columns = ['kode' => ['label' => __('Pedagang')], 'swk' => ['label' => __('Kode SWK')], 'liter' => $num(__('Terkumpul')), 'poin' => $num(__('Poin')), 'ditolak' => $num(__('Setoran ditolak'))];
            $rows = collect($this->report['vendors'])->map(fn (array $r) => [
                'kode' => $r['vendor_code'], 'nama' => $r['vendor_name'], 'swk' => $r['swk_code'],
                'urut' => ['kode' => $r['vendor_code'], 'swk' => $r['swk_code'], 'liter' => $r['volume_l'], 'poin' => $r['points'], 'ditolak' => $r['rejected_deposits']],
            ]);
        }

        return view('livewire.pages.reports.monthly', [
            'columns' => $columns,
            'months' => $this->months(),
            'rincian' => collect(['' => [__('Per SWK'), 'swk'], 'pedagang' => [__('Per pedagang'), 'vendors']])->map(fn (array $r) => $r[0].' ('.Format::angka(count($this->report[$r[1]])).')')->all(),
            'rows' => $this->table($rows->filter(fn (array $r) => $this->matches($r['kode'], $r['nama'], $r['swk'])), $columns),
            'simulasi' => Device::query()->visibleTo(auth()->user())->whereIn('source', ['simulator', 'wokwi'])->exists(),
        ])->title('Laporan Bulanan');
    }
}

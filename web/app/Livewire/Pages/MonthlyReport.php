<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Device;
use Livewire\Attributes\Url;
use App\Services\MonthlyReportService;
use Livewire\Attributes\Layout;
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

    public function mount(): void
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'operator'], true), 403);
        $this->month = now()->timezone(config('jelantahsync.timezone.display'))->format('Y-m');
        $this->load();
    }

    public function load(): void
    {
        $this->report = app(MonthlyReportService::class)->build(
            \Illuminate\Support\Carbon::parse($this->month.'-01'),
            auth()->user()->visibleSwkIds(),
        );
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

    public function render()
    {
        $num = fn (string $label) => ['label' => $label, 'num' => true];
        if ($this->tab === '') {
            $columns = ['kode' => ['label' => __('SWK')], 'liter' => $num(__('Terkumpul')), 'pedagang' => $num(__('Pedagang aktif')), 'ditolak' => $num(__('Setoran ditolak')), 'terjual' => $num(__('Terjual')), 'nilai' => $num(__('Estimasi nilai'))];
            $rows = collect($this->report['swk'])->map(fn (array $r) => [
                'kode' => $r['swk_code'], 'nama' => $r['swk_name'], 'swk' => $r['swk_code'],
                'urut' => ['kode' => $r['swk_code'], 'liter' => $r['volume_l'], 'pedagang' => $r['active_vendors'], 'ditolak' => $r['rejected_deposits'], 'terjual' => $r['sold_l'], 'nilai' => $r['estimated_value']],
            ]);
        } else {
            $columns = ['kode' => ['label' => __('Pedagang')], 'liter' => $num(__('Terkumpul')), 'poin' => $num(__('Poin')), 'ditolak' => $num(__('Setoran ditolak'))];
            $rows = collect($this->report['vendors'])->map(fn (array $r) => [
                'kode' => $r['vendor_code'], 'nama' => null, 'swk' => trim($r['swk_code'].' '.$r['vendor_name']),
                'urut' => ['kode' => $r['vendor_code'], 'liter' => $r['volume_l'], 'poin' => $r['points'], 'ditolak' => $r['rejected_deposits']],
            ]);
        }

        return view('livewire.pages.reports.monthly', [
            'columns' => $columns,
            'rows' => $this->table($rows->filter(fn (array $r) => $this->matches($r['kode'], $r['nama'], $r['swk'])), $columns),
            'simulasi' => Device::query()->visibleTo(auth()->user())->whereIn('source', ['simulator', 'wokwi'])->exists(),
        ])->title('Laporan Bulanan');
    }
}

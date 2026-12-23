<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\Device;
use App\Services\DashboardSummaryService;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

/** FR-116: isi view swk_metrics_weekly (tabel per SWK per minggu). */
#[Layout('layouts.app')]
class SwkMetrics extends Component
{
    use SortsAndPaginates;

    #[Url(as: 'cari', except: '')]
    public string $search = '';

    #[Url(as: 'minggu', except: '')]
    public string $week = '';

    public function mount(): void
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'operator'], true), 403);
    }

    public function resetFilters(): void
    {
        $this->reset('search', 'week');
        $this->resetPage();
    }

    public function render()
    {
        $allowed = auth()->user()->isAdmin() ? null : auth()->user()->swks->pluck('code')->all();

        $all = app(DashboardSummaryService::class)->swkMetricsWeekly()
            ->when($allowed !== null, fn ($rows) => $rows->whereIn('swk_code', $allowed));

        $filtered = $all
            ->when($this->week !== '', fn ($rows) => $rows->where('week', $this->week))
            ->when(trim($this->search) !== '', fn ($rows) => $rows->filter(
                fn ($row) => str_contains(mb_strtolower("$row->swk_code $row->swk_name"), mb_strtolower(trim($this->search)))
            ))
            ->map(fn ($row) => [
                'swk_code' => $row->swk_code,
                'swk_name' => $row->swk_name,
                'week' => (string) $row->week,
                'urut' => [
                    'swk' => $row->swk_code,
                    'minggu' => (string) $row->week,
                    'liter' => (float) $row->volume_l,
                    'pedagang' => (int) $row->active_vendors,
                    'ditolak' => (float) $row->reject_rate * 100,
                    'anomali' => (int) $row->anomaly_count,
                ],
            ]);

        $columns = [
            'swk' => ['label' => __('SWK')],
            'minggu' => ['label' => __('Minggu'), 'num' => true],
            'liter' => ['label' => __('Terkumpul'), 'num' => true],
            'pedagang' => ['label' => __('Pedagang aktif'), 'num' => true],
            'ditolak' => ['label' => __('Setoran ditolak'), 'num' => true],
            'anomali' => ['label' => __('Anomali'), 'num' => true],
        ];

        return view('livewire.pages.metrics.index', [
            'total' => $all->count(),
            'columns' => $columns,
            'rows' => $this->table($filtered, $columns),
            'weeks' => $all->pluck('week')->unique()->mapWithKeys(fn ($w) => [(string) $w => Format::minggu(Carbon::parse($w))]),
            'simulasi' => Device::query()->visibleTo(auth()->user())->whereIn('source', ['simulator', 'wokwi'])->exists(),
        ])->title('Metrik SWK');
    }
}

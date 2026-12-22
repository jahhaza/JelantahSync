<?php

namespace App\Livewire\Pages;

use App\Services\DashboardSummaryService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-116: isi view swk_metrics_weekly (tabel per SWK per minggu). */
#[Layout('layouts.app')]
class SwkMetrics extends Component
{
    public array $rows = [];

    public function mount(): void
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'operator'], true), 403);
        $this->load();
    }

    public function load(): void
    {
        $allowed = auth()->user()->isAdmin() ? null : auth()->user()->swks->pluck('code')->all();

        $this->rows = app(DashboardSummaryService::class)->swkMetricsWeekly()
            ->when($allowed !== null, fn ($rows) => $rows->whereIn('swk_code', $allowed))
            ->map(fn ($row) => [
                'swk_code' => $row->swk_code,
                'swk_name' => $row->swk_name,
                'week' => (string) $row->week,
                'volume_l' => round((float) $row->volume_l, 2),
                'active_vendors' => (int) $row->active_vendors,
                'reject_rate' => round((float) $row->reject_rate * 100, 1),
                'anomaly_count' => (int) $row->anomaly_count,
            ])
            ->values()
            ->toArray();
    }

    public function render()
    {
        return view('livewire.pages.metrics.index', ['rows' => $this->rows]);
    }
}

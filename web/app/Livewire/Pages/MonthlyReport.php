<?php

namespace App\Livewire\Pages;

use App\Services\MonthlyReportService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-90: laporan bulanan per SWK dan per pedagang. */
#[Layout('layouts.app')]
class MonthlyReport extends Component
{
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

    public function render()
    {
        return view('livewire.pages.reports.monthly', ['report' => $this->report]);
    }
}

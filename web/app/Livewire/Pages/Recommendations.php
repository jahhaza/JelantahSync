<?php

namespace App\Livewire\Pages;

use App\Services\RecommendationService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-111..115: DSS kebijakan masih stub → tampil label "belum tersedia". */
#[Layout('layouts.app')]
class Recommendations extends Component
{
    public array $policy = [];

    public function mount(RecommendationService $service): void
    {
        abort_unless(in_array(auth()->user()->role, ['admin', 'operator'], true), 403);
        $this->policy = $service->policy();
    }

    public function render()
    {
        return view('livewire.pages.recommendations.index', ['policy' => $this->policy]);
    }
}

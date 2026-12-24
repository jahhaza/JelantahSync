<?php

namespace App\Livewire\Pages;

use Livewire\WithPagination;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-03: halaman Audit Log (admin). Filter pengguna/aksi/teks/tanggal WIB. */
#[Layout('layouts.app')]
class AuditLogIndex extends Component
{
    use WithPagination;

    public string $userId = '';
    public string $action = '';
    public string $search = '';
    public string $from = '';
    public string $to = '';

    public array $users = [];
    public array $actions = [];

    public function mount(AuditLogService $service): void
    {
        $this->authorize('viewAny', AuditLog::class);
        $this->users = User::query()->orderBy('name')->get()->mapWithKeys(fn (User $u) => [$u->id => $u->name.' ('.__('label.role.'.$u->role).')'])->all();
        $this->actions = $service->actions()->mapWithKeys(fn ($a) => [$a => $a])->all();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['userId', 'action', 'search', 'from', 'to']);
        $this->resetPage();
    }

    public function render(AuditLogService $service)
    {
        return view('livewire.pages.audit-logs.index', [
            'rows' => $service->search(['user_id' => $this->userId, 'action' => $this->action, 'q' => $this->search, 'from' => $this->from, 'to' => $this->to], 20),
            'columns' => collect(['aksi_log' => __('Aksi'), 'pengguna' => __('Pengguna'), 'detail' => __('Detail'), 'ip' => __('IP'), 'waktu' => __('Waktu')])
                ->map(fn ($label, $key) => ['label' => $label, 'sort' => false, 'num' => $key === 'waktu'])->all(),
        ])->title('Audit Log');
    }
}

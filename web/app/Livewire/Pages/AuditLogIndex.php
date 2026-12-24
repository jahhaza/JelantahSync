<?php

namespace App\Livewire\Pages;

use App\Livewire\Concerns\SortsAndPaginates;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use App\Support\Format;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-03: halaman Audit Log (admin). Filter pengguna/aksi/teks/tanggal WIB. */
#[Layout('layouts.app')]
class AuditLogIndex extends Component
{
    use SortsAndPaginates;

    public string $userId = '';
    public string $action = '';
    public string $search = '';
    public string $from = '';
    public string $to = '';

    public function mount(): void
    {
        $this->authorize('viewAny', AuditLog::class);
    }

    public function resetFilters(): void
    {
        $this->reset(['userId', 'action', 'search', 'from', 'to']);
        $this->resetPage();
    }

    public function render(AuditLogService $service)
    {
        $filters = ['user_id' => $this->userId, 'action' => $this->action, 'q' => $this->search, 'from' => $this->from, 'to' => $this->to];
        $aksi = $service->actions()->mapWithKeys(fn (string $a) => [$a => Format::aksi($a)])->sort();
        $pengguna = User::query()->whereIn('id', AuditLog::query()->select('user_id'))->orderBy('name')->get()
            ->mapWithKeys(fn (User $u) => [$u->id => $u->name]);

        return view('livewire.pages.audit-logs.index', [
            'rows' => $service->search($filters, $this->perPage()),
            'filters' => [
                'userId' => $this->pilihan('userId', $service->counts(['user_id' => ''] + $filters, 'user_id'), $pengguna),
                'action' => $this->pilihan('action', $service->counts(['action' => ''] + $filters, 'action'), $aksi),
            ],
            'columns' => collect(['kejadian' => __('Kejadian'), 'nomor' => __('Nomor data'), 'detail' => __('Rincian'), 'pengguna' => __('Pengguna'), 'peran' => __('Peran'), 'ip' => __('IP'), 'waktu' => __('Waktu')])
                ->map(fn ($label, $key) => ['label' => $label, 'sort' => false, 'num' => $key === 'waktu'])->all(),
        ])->title('Audit Log');
    }
}

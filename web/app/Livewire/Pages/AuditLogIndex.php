<?php

namespace App\Livewire\Pages;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogService;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** FR-03: halaman Audit Log (admin). Filter pengguna/aksi/teks/tanggal WIB. */
#[Layout('layouts.app')]
class AuditLogIndex extends Component
{
    public string $userId = '';
    public string $action = '';
    public string $q = '';
    public string $from = '';
    public string $to = '';

    public int $page = 1;
    public array $rows = [];
    public int $total = 0;
    public int $lastPage = 1;
    public array $users = [];
    public array $actions = [];

    public function mount(AuditLogService $service): void
    {
        $this->authorize('viewAny', AuditLog::class);
        $this->users = User::query()->orderBy('name')->get(['id', 'name', 'role'])->toArray();
        $this->actions = $service->actions()->all();
        $this->load($service);
    }

    public function updated(string $name): void
    {
        if (in_array($name, ['userId', 'action', 'q', 'from', 'to'], true)) {
            $this->page = 1;
            $this->load(app(AuditLogService::class));
        }
    }

    public function setPage(int $page): void
    {
        $this->page = max(1, $page);
        $this->load(app(AuditLogService::class));
    }

    public function resetFilters(): void
    {
        $this->reset(['userId', 'action', 'q', 'from', 'to']);
        $this->page = 1;
        $this->load(app(AuditLogService::class));
    }

    protected function load(AuditLogService $service): void
    {
        \Illuminate\Pagination\Paginator::currentPageResolver(fn () => $this->page);
        $paginator = $service->search([
            'user_id' => $this->userId,
            'action' => $this->action,
            'q' => $this->q,
            'from' => $this->from,
            'to' => $this->to,
        ], 25);
        \Illuminate\Pagination\Paginator::currentPageResolver(fn () => \Illuminate\Pagination\Paginator::resolveCurrentPage('page'));

        $this->total = $paginator->total();
        $this->lastPage = max(1, $paginator->lastPage());
        $tz = config('jelantahsync.timezone.display');
        $this->rows = collect($paginator->items())->map(fn (AuditLog $log) => [
            'id' => $log->id,
            'created_at' => $log->created_at?->copy()->timezone($tz)->format('d M Y H:i:s'),
            'user' => $log->user ? ($log->user->name.' ('.$log->user->role.')') : '-',
            'action' => $log->action,
            'subject' => $log->subject_type ? class_basename($log->subject_type).'#'.$log->subject_id : '-',
            'detail' => json_encode($log->detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip' => $log->ip,
        ])->all();
    }

    public function render()
    {
        return view('livewire.pages.audit-logs.index', [
            'rows' => $this->rows,
            'total' => $this->total,
            'page' => $this->page,
            'lastPage' => $this->lastPage,
            'users' => $this->users,
            'actions' => $this->actions,
        ]);
    }
}

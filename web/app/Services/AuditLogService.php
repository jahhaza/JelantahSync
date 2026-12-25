<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * FR-03: pencatatan dan pembacaan audit_logs. Halaman daftar memakai
 * `search()` dengan filter pengguna, aksi, subjek, teks, dan tanggal (WIB).
 */
class AuditLogService
{
    /** @param array<string, mixed> $detail */
    public function record(User|int|null $actor, string $action, ?Model $subject = null, array $detail = [], ?string $ip = null): AuditLog
    {
        $userId = $actor instanceof User ? $actor->id : $actor;

        return AuditLog::create([
            'user_id' => $userId,
            'action' => Str::limit($action, 64, ''),
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'detail' => $detail === [] ? null : $detail,
            'ip' => $ip ?? request()->ip(),
        ]);
    }

    /**
     * @param  array{user_id?: int|string|null, action?: string|null, subject_type?: string|null, subject_id?: int|string|null, q?: string|null, from?: string|null, to?: string|null}  $filters
     */
    public function search(array $filters = [], int $perPage = 25): LengthAwarePaginator
    {
        return $this->query($filters)->with('user:id,name,email,role')->orderByDesc('id')->paginate($perPage)->withQueryString();
    }

    /** @return Collection<array-key, int> jumlah log per nilai $column (user_id atau action), untuk dropdown filter */
    public function counts(array $filters, string $column): Collection
    {
        return $this->query($filters)->toBase()->groupBy($column)->selectRaw("$column as nilai, count(*) as jumlah")->pluck('jumlah', 'nilai');
    }

    /** @return Builder<AuditLog> */
    private function query(array $filters): Builder
    {
        $tz = config('jelantahsync.timezone.display');

        return AuditLog::query()
            ->when(! empty($filters['user_id']), fn ($query) => $query->where('user_id', (int) $filters['user_id']))
            ->when(! empty($filters['action']), fn ($query) => $query->where('action', (string) $filters['action']))
            ->when(! empty($filters['subject_type']), fn ($query) => $query->where('subject_type', (string) $filters['subject_type']))
            ->when(isset($filters['subject_id']) && $filters['subject_id'] !== '', fn ($query) => $query->where('subject_id', (int) $filters['subject_id']))
            ->when(! empty($filters['q']), function ($query) use ($filters) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $filters['q']).'%';

                $query->where(function ($inner) use ($term) {
                    $inner->where('action', 'ilike', $term)
                        ->orWhereRaw('detail::text ILIKE ?', [$term])
                        ->orWhereHas('user', fn ($user) => $user->where('name', 'ilike', $term)->orWhere('email', 'ilike', $term));
                });
            })
            ->when(Carbon::canBeCreatedFromFormat($filters['from'] ?? null, 'Y-m-d'), fn ($query) => $query->where('created_at', '>=', Carbon::parse($filters['from'], $tz)->startOfDay()->utc()))
            ->when(Carbon::canBeCreatedFromFormat($filters['to'] ?? null, 'Y-m-d'), fn ($query) => $query->where('created_at', '<=', Carbon::parse($filters['to'], $tz)->endOfDay()->utc()));
    }

    /** @return Collection<int, string> aksi unik untuk dropdown filter halaman audit */
    public function actions(): Collection
    {
        return AuditLog::query()->distinct()->orderBy('action')->pluck('action');
    }
}

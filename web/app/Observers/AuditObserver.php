<?php

namespace App\Observers;

use App\Services\AuditLogService;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * FR-03: aksi penting pada master data (SWK, mesin, pedagang, kartu, aturan
 * poin, offtaker) dicatat otomatis saat ada pengguna login, termasuk yang
 * ditulis langsung oleh komponen Livewire. Field sensitif tidak pernah masuk
 * detail.
 */
class AuditObserver
{
    private const HIDDEN = ['secret_encrypted', 'password', 'remember_token', 'uid', 'uid_hash'];

    private const IGNORED = ['created_at', 'updated_at', 'remember_token'];

    public function created(Model $model): void
    {
        $this->log('created', $model, [
            'attributes' => $this->safe($model->getAttributes()),
        ]);
    }

    public function updated(Model $model): void
    {
        $changes = [];

        foreach ($model->getChanges() as $key => $value) {
            if (in_array($key, self::HIDDEN, true) || in_array($key, self::IGNORED, true)) {
                continue;
            }

            $changes[$key] = [
                'from' => $this->scalar($model->getOriginal($key)),
                'to' => $this->scalar($value),
            ];
        }

        if ($changes === []) {
            return;
        }

        $this->log('updated', $model, ['changes' => $changes]);
    }

    public function deleted(Model $model): void
    {
        $this->log('deleted', $model, [
            'attributes' => $this->safe($model->getAttributes()),
        ]);
    }

    /** @param array<string, mixed> $detail */
    private function log(string $event, Model $model, array $detail): void
    {
        $actor = auth()->user();

        if (! $actor) {
            return;
        }

        $base = Str::snake(class_basename($model));

        app(AuditLogService::class)->record($actor, $base.'.'.$event, $model, $detail);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function safe(array $attributes): array
    {
        return collect(Arr::except($attributes, array_merge(self::HIDDEN, self::IGNORED)))
            ->map(fn ($value) => $this->scalar($value))
            ->all();
    }

    private function scalar(mixed $value): mixed
    {
        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if (is_array($value) || is_bool($value) || is_int($value) || is_float($value) || $value === null) {
            return $value;
        }

        return is_string($value) ? $value : (string) $value;
    }
}

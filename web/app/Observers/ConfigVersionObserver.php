<?php

namespace App\Observers;

use App\Models\Device;
use Illuminate\Database\Eloquent\Model;

/**
 * Perubahan kartu / aturan poin mengubah isi endpoint config, jadi
 * `config_version` semua device aktif harus naik (FR-25, HW-06).
 */
class ConfigVersionObserver
{
    public function saved(Model $model): void
    {
        $this->bump();
    }

    public function deleted(Model $model): void
    {
        $this->bump();
    }

    private function bump(): void
    {
        // shortcut: naikkan semua device, sampai daftar kartu besar (HW-06)
        Device::query()->where('status', 'active')->increment('config_version');
    }
}

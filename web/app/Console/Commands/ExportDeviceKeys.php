<?php

namespace App\Console\Commands;

use App\Models\Device;
use Illuminate\Console\Command;

/**
 * FR-13/FR-100: menulis kunci HMAC device aktif untuk simulator (CSV).
 * Path default sengaja wajib eksplisit agar secret tidak tertinggal di repo.
 */
class ExportDeviceKeys extends Command
{
    protected $signature = 'devices:export-keys
        {--output= : Path CSV tujuan (wajib)}
        {--force : Izinkan menulis kunci di production}';

    protected $description = 'Ekspor device_code,secret untuk semua device aktif (CSV)';

    public function handle(): int
    {
        if (app()->isProduction() && ! $this->option('force')) {
            $this->error('Ditolak: jangan ekspor kunci di production tanpa --force.');

            return self::FAILURE;
        }

        $path = (string) $this->option('output');

        if ($path === '') {
            $this->error('Opsi --output wajib diisi.');

            return self::FAILURE;
        }

        $directory = dirname($path);
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            $this->error("Direktori tidak bisa dibuat: {$directory}");

            return self::FAILURE;
        }

        $handle = fopen($path, 'w');
        if ($handle === false) {
            $this->error("Tidak bisa menulis: {$path}");

            return self::FAILURE;
        }

        chmod($path, 0600);
        fputcsv($handle, ['device_code', 'secret']);

        $count = 0;
        Device::query()->where('status', 'active')->orderBy('code')
            ->each(function (Device $device) use ($handle, &$count): void {
                fputcsv($handle, [$device->code, $device->secret_encrypted]);
                $count++;
            });

        fclose($handle);

        $this->info("{$count} kunci ditulis ke {$path} (mode 0600).");

        return self::SUCCESS;
    }
}

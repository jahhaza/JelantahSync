<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/** Satu format untuk semua halaman: desimal koma, waktu WIB "24 Des 01.49". */
class Format
{
    public static function angka(int|float $nilai, int $desimal = 0): string
    {
        return number_format($nilai, $desimal, ',', '.');
    }

    public static function persen(int|float|null $nilai, int $desimal = 0): string
    {
        return $nilai === null ? '-' : self::angka($nilai, $desimal).'%';
    }

    public static function liter(int|float|null $nilai, int $desimal = 1): string
    {
        return $nilai === null ? '-' : self::angka($nilai, $desimal).' L';
    }

    /** Warna status isi tangki menurut ambang di config/jelantahsync.php. */
    public static function warnaIsi(int|float|null $pct): string
    {
        return match (true) {
            $pct < (int) config('jelantahsync.thresholds.green_max', 50) => 'green',
            $pct < (int) config('jelantahsync.thresholds.yellow_max', 80) => 'yellow',
            default => 'red',
        };
    }

    public static function rupiah(int|float|null $nilai): string
    {
        return $nilai === null ? '-' : 'Rp '.self::angka($nilai);
    }

    public static function waktu(?CarbonInterface $waktu): ?string
    {
        return $waktu?->copy()->timezone(config('jelantahsync.timezone.display'))->translatedFormat('j M H.i');
    }

    /** Isi anomalies.detail dalam satu kalimat, atau null bila datanya tidak lengkap. */
    public static function bukti(string $kode, ?array $d): ?string
    {
        $ada = fn (string ...$kunci) => ! array_diff($kunci, array_keys(array_filter($d ?? [], fn ($v) => $v !== null)));

        return match (true) {
            $kode === 'AUTH_FAIL' && $ada('count', 'window_minutes') => "{$d['count']} kali gagal dalam {$d['window_minutes']} menit",
            $kode === 'WATER_REJECT_REPEAT' && $ada('count', 'days') => "{$d['count']} setoran ditolak dalam {$d['days']} hari",
            $kode === 'DEPOSIT_OUTLIER' && $ada('volume_ml', 'mean_ml') => 'Setoran '.self::liter($d['volume_ml'] / 1000).', rata-rata '.self::liter($d['mean_ml'] / 1000),
            $kode === 'DEVICE_OFFLINE' && $ada('last_seen_at') => 'Sync terakhir '.self::waktu(Carbon::parse($d['last_seen_at'])),
            $kode === 'MANUAL_DRAIN' && $ada('volume_l') => 'Dicatat '.self::liter((float) $d['volume_l']),
            $kode === 'SEQ_GAP' && $ada('from', 'to') => "Data nomor {$d['from']} sampai {$d['to']} belum diterima",
            $ada('level_before_pct', 'level_after_pct') => 'Isi '.self::persen($d['level_before_pct']).' menjadi '.self::persen($d['level_after_pct']),
            default => null,
        };
    }

    /** Isi anomalies.detail satu per satu: label => nilai, urut seperti di label.php. Kunci tanpa label tetap tampil dengan namanya. */
    public static function rincian(?array $d): array
    {
        $urutan = array_flip(array_keys(__('label.detail')));

        return collect($d)->sortBy(fn ($v, $kunci) => $urutan[$kunci] ?? 99)->mapWithKeys(fn ($v, $kunci) => [__('label.detail')[$kunci] ?? $kunci => match (true) {
            $v === null => 'Tidak tercatat',
            is_bool($v) => $v ? 'Ya' : 'Tidak',
            is_array($v) => json_encode($v),
            $kunci === 'last_seen_at' => self::waktu(Carbon::parse($v)),
            $kunci === 'card_role' => ['vendor' => 'Pedagang', 'collector' => 'Collector'][$v] ?? $v,
            $kunci === 'window_minutes' => "$v menit",
            $kunci === 'hours' => "$v jam",
            $kunci === 'days' => "$v hari",
            $kunci === 'z' => self::angka((float) $v, 1).' kali simpangan baku',
            $kunci === 'volume_l' => self::liter((float) $v),
            str_ends_with($kunci, '_ml') => self::liter($v / 1000),
            str_ends_with($kunci, '_pct') => self::persen((float) $v, 1),
            default => (string) $v,
        }])->all();
    }

    /** Nama kejadian audit, mis. "swk.updated" menjadi "SWK diubah". Yang belum punya label tetap tampil dengan kodenya. */
    public static function aksi(string $aksi): string
    {
        [$data, $kerja] = explode('.', $aksi, 2) + [1 => ''];

        return __('label.audit.action')[$aksi]
            ?? (isset(__('label.audit.subject')[$data], __('label.audit.verb')[$kerja]) ? __('label.audit.subject')[$data].' '.__('label.audit.verb')[$kerja] : $aksi);
    }

    /** Isi audit_logs.detail satu per satu: label => nilai. Perubahan ditulis "lama menjadi baru"; kolom tanpa label tetap tampil dengan namanya. */
    public static function rincianAudit(?array $d): array
    {
        $teks = fn (mixed $v) => match (true) {
            $v === null || $v === '' => 'kosong',
            is_bool($v) => $v ? 'Ya' : 'Tidak',
            is_array($v) => array_is_list($v) ? self::angka(count($v)).' data' : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            is_float($v) => rtrim(rtrim(number_format($v, 6, ',', '.'), '0'), ','),
            default => (string) $v,
        };

        return collect($d['changes'] ?? $d['attributes'] ?? $d)->mapWithKeys(fn ($v, $kunci) => [
            __('label.audit.field')[$kunci] ?? $kunci => isset($d['changes']) ? $teks($v['from'] ?? null).' menjadi '.$teks($v['to'] ?? null) : $teks($v),
        ])->all();
    }

    /** Rentang minggu dari hari Seninnya: "21–27 Des" atau "28 Des–3 Jan". */
    public static function minggu(CarbonInterface $senin): string
    {
        $minggu = $senin->copy()->addDays(6);

        return $senin->translatedFormat($senin->isSameMonth($minggu) ? 'j' : 'j M').'–'.$minggu->translatedFormat('j M');
    }
}

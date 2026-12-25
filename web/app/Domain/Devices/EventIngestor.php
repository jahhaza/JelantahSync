<?php

namespace App\Domain\Devices;

use App\Domain\Devices\Contracts\DeviceAdapter;
use App\Domain\Devices\Data\IngestResult;
use App\Models\Anomaly;
use App\Models\Device;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pipeline ingestion (FR-24): validasi skema -> simpan event mentah (idempoten)
 * -> deteksi/tutup SEQ_GAP -> update status device. Handler domain (deposit/
 * drain/telemetry) menyusul di W1.3.
 */
class EventIngestor
{
    public function __construct(
        private readonly EventSchemaValidator $validator,
        private readonly EventRecorder $recorder,
    ) {}

    public function ingest(
        Device $device,
        DeviceAdapter $adapter,
        array $payload,
        string $ip,
        ?string $firmware = null,
        ?int $queueLen = null,
    ): IngestResult {
        $result = new IngestResult;
        $source = $adapter->source($device);
        $isSimulated = in_array($source, ['simulator', 'wokwi'], true);
        $receivedAt = Carbon::now();

        $maxBefore = DB::table('device_events')->where('device_id', $device->id)->max('seq');
        $maxBefore = $maxBefore === null ? null : (int) $maxBefore;

        $rssiLast = null;

        foreach ($adapter->toEvents($device, $payload) as $event) {
            if ($event->seq === null || $event->seq < 1) {
                // Tidak ada seq: tidak bisa disimpan idempoten.
                $result->addRejected(null);
                continue;
            }

            $valid = $this->validator->passes($event);
            // shortcut: event rejected tanpa ts valid memakai received_at,
            // cukup untuk audit; perbaiki bila firmware mulai kirim ts rusak.
            $deviceTs = $event->deviceTs ?? $receivedAt->copy();
            $json = json_encode($event->raw, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
            // jsonb menolak \u0000; dibuang supaya event yang ditolak tetap tersimpan.
            $json = preg_replace('/(?<!\\\\)((?:\\\\\\\\)*)\\\\u0000/', '$1', $json);

            // Event mentah + tabel domain dalam satu transaksi: bila handler gagal,
            // event ikut batal sehingga kiriman ulang diproses lagi, bukan dianggap duplikat.
            $eventId = DB::transaction(function () use ($device, $event, $deviceTs, $receivedAt, $json, $source, $isSimulated, $valid) {
                $id = $this->insertEvent(
                    $device,
                    $event->seq,
                    mb_substr(str_replace("\0", '', $event->type ?? 'unknown'), 0, 16),
                    $deviceTs,
                    $receivedAt,
                    $json,
                    $source,
                    $isSimulated,
                    $valid ? 'accepted' : 'rejected',
                );

                if ($valid && $id !== null) {
                    $this->recorder->record($device, $id, $event);
                }

                return $id;
            });

            if (! $valid) {
                $result->addRejected($event->seq);
                continue;
            }

            if ($eventId === null) {
                $result->addDuplicate($event->seq);
                continue;
            }

            $result->addAck($event->seq);

            if ($event->type === 'telemetry' && isset($event->raw['rssi'])) {
                $rssiLast = (int) $event->raw['rssi'];
            }
        }

        $this->detectGap($device, $maxBefore);
        $this->closeFilledGaps($device);

        $device->forceFill([
            'last_seen_at' => $receivedAt,
            'last_ip' => $ip,
            'last_queue_len' => $queueLen === null ? null : max(0, min($queueLen, 2147483647)),
            'firmware_version' => $firmware === null ? $device->firmware_version : mb_substr(str_replace("\0", '', $firmware), 0, 32),
            'rssi_last' => $rssiLast ?? $device->rssi_last,
        ])->save();

        // FR-27: duplikat tidak disimpan sebagai device_events (unique seq),
        // jadi jumlahnya diakumulasi per device untuk halaman Log Sync.
        if ($result->duplicate !== []) {
            DB::table('devices')
                ->where('id', $device->id)
                ->increment('duplicate_events', count($result->duplicate));
        }

        return $result;
    }

    private function insertEvent(
        Device $device,
        int $seq,
        string $type,
        CarbonInterface $deviceTs,
        CarbonInterface $receivedAt,
        string $json,
        string $source,
        bool $isSimulated,
        string $status,
    ): ?int {
        $rows = DB::select(
            'INSERT INTO device_events
                (device_id, seq, type, device_ts, received_at, payload, source, is_simulated, ingest_status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?::jsonb, ?, ?, ?, ?, ?)
             ON CONFLICT (device_id, seq) DO NOTHING
             RETURNING id',
            [$device->id, $seq, $type, $deviceTs, $receivedAt, $json, $source, $isSimulated, $status, $receivedAt, $receivedAt],
        );

        return $rows === [] ? null : (int) $rows[0]->id;
    }

    /**
     * Bandingkan seq yang benar-benar ada, bukan selisih max, supaya batch
     * kontigu multi-event tidak dianggap celah (review W1.1).
     */
    private function detectGap(Device $device, ?int $maxBefore): void
    {
        // Batch pertama tidak boleh membuat celah 1..seq.
        if ($maxBefore === null) {
            return;
        }

        $maxAfter = DB::table('device_events')->where('device_id', $device->id)->max('seq');

        if ($maxAfter === null || (int) $maxAfter <= $maxBefore + 1) {
            return;
        }

        $open = $this->openGaps($device);

        foreach ($this->missingIntervals($device, $maxBefore + 1, (int) $maxAfter) as [$from, $to]) {
            // Dedupe: interval baru beririsan dengan anomali terbuka -> lewati.
            $overlaps = $open->contains(function (Anomaly $anomaly) use ($from, $to) {
                $oldFrom = $anomaly->detail['from'] ?? null;
                $oldTo = $anomaly->detail['to'] ?? null;

                return is_int($oldFrom) && is_int($oldTo)
                    && $from <= $oldTo && $to >= $oldFrom;
            });

            if ($overlaps) {
                continue;
            }

            Anomaly::create([
                'code' => 'SEQ_GAP',
                'severity' => 'low',
                'device_id' => $device->id,
                'detail' => ['from' => $from, 'to' => $to],
                'status' => 'terbuka',
            ]);
        }
    }

    /**
     * Interval seq hilang di rentang [$from, $to]. Hanya membaca seq yang ada,
     * jadi loncatan seq besar tidak membuat query meledak.
     *
     * @return list<array{0: int, 1: int}>
     */
    private function missingIntervals(Device $device, int $from, int $to): array
    {
        $present = DB::table('device_events')
            ->where('device_id', $device->id)
            ->whereBetween('seq', [$from, $to])
            ->orderBy('seq')
            ->pluck('seq')
            ->map(fn ($seq) => (int) $seq);

        $intervals = [];
        $cursor = $from;

        foreach ($present as $seq) {
            if ($seq > $cursor) {
                $intervals[] = [$cursor, $seq - 1];
            }
            $cursor = $seq + 1;
        }

        if ($cursor <= $to) {
            $intervals[] = [$cursor, $to];
        }

        return $intervals;
    }

    private function closeFilledGaps(Device $device): void
    {
        foreach ($this->openGaps($device) as $anomaly) {
            $from = $anomaly->detail['from'] ?? null;
            $to = $anomaly->detail['to'] ?? null;

            if (! is_int($from) || ! is_int($to)) {
                continue;
            }

            $present = DB::table('device_events')
                ->where('device_id', $device->id)
                ->whereBetween('seq', [$from, $to])
                ->count();

            if ($present >= ($to - $from + 1)) {
                $anomaly->update([
                    'status' => 'selesai',
                    'notes' => 'Otomatis: semua seq pada celah sudah terisi.',
                ]);
            }
        }
    }

    /** @return \Illuminate\Support\Collection<int, Anomaly> */
    private function openGaps(Device $device)
    {
        return Anomaly::query()
            ->where('device_id', $device->id)
            ->where('code', 'SEQ_GAP')
            ->where('status', 'terbuka')
            ->get();
    }
}

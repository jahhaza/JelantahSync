<?php

namespace App\Domain\Devices\Data;

use Carbon\CarbonInterface;

/**
 * Satu event setelah normalisasi adapter. Field yang tidak bisa diparse
 * dibiarkan null; validator yang memutuskan accepted/rejected.
 */
final readonly class DeviceEventData
{
    public function __construct(
        public ?int $seq,
        public ?string $type,
        public ?CarbonInterface $deviceTs,
        public array $raw,
    ) {}
}

<?php

namespace App\Domain\Devices\Data;

final class IngestResult
{
    /** @param int[] $ack @param int[] $duplicate @param array<int, array{seq: int|null, code: string}> $rejected */
    public function __construct(
        public array $ack = [],
        public array $duplicate = [],
        public array $rejected = [],
    ) {}

    public function addAck(int $seq): void
    {
        $this->ack[] = $seq;
    }

    public function addDuplicate(int $seq): void
    {
        $this->duplicate[] = $seq;
    }

    public function addRejected(?int $seq, string $code = 'INVALID_EVENT'): void
    {
        $this->rejected[] = ['seq' => $seq, 'code' => $code];
    }
}

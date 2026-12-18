<?php

namespace App\Domain\Devices\Exceptions;

use RuntimeException;

class DeviceAuthException extends RuntimeException
{
    public function __construct(public readonly string $reason, string $message = 'INVALID_SIGNATURE')
    {
        parent::__construct($message);
    }
}

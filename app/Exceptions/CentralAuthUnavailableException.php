<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class CentralAuthUnavailableException extends RuntimeException
{
    public function __construct(?Throwable $previous = null)
    {
        parent::__construct(
            'The Central Auth service is unavailable.',
            previous: $previous,
        );
    }
}

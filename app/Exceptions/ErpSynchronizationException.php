<?php

namespace App\Exceptions;

use RuntimeException;

class ErpSynchronizationException extends RuntimeException
{
    public function __construct(string $message = 'Failed to synchronize rate to ERP.')
    {
        parent::__construct($message);
    }
}

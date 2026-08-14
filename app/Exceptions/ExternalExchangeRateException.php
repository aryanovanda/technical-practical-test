<?php

namespace App\Exceptions;

use RuntimeException;

class ExternalExchangeRateException extends RuntimeException
{
    public function __construct(string $message = 'Failed to retrieve exchange rate.')
    {
        parent::__construct($message);
    }
}

<?php

namespace App\Exceptions;

use Exception;

class MultipleFacesException extends Exception
{
    public function __construct(string $message = 'Multiple faces detected in the provided image.')
    {
        parent::__construct($message);
    }
}

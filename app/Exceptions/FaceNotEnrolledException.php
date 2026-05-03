<?php

namespace App\Exceptions;

use Exception;

class FaceNotEnrolledException extends Exception
{
    public function __construct(string $message = 'No face enrolled for this user.')
    {
        parent::__construct($message);
    }
}

<?php

namespace App\Exceptions;

use Exception;

class NoFaceDetectedException extends Exception
{
    public function __construct(string $message = 'No face detected in the provided image.')
    {
        parent::__construct($message);
    }
}

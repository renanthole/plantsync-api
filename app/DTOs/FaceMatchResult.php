<?php

namespace App\DTOs;

use App\Models\User;

readonly class FaceMatchResult
{
    public function __construct(
        public User $employee,
        public string $frameUrl,
    ) {}
}

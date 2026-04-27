<?php

namespace App\Enums;

enum ShiftPeriod: string
{
    case Morning   = 'manha';
    case Afternoon = 'tarde';
    case Night     = 'noite';

    public function code(): string
    {
        return match ($this) {
            self::Morning   => 'M',
            self::Afternoon => 'T',
            self::Night     => 'N',
        };
    }

    public function hours(): int
    {
        return 6;
    }

    public static function fromCode(string $code): self
    {
        return match ($code) {
            'M' => self::Morning,
            'T' => self::Afternoon,
            'N' => self::Night,
            default => throw new \ValueError("Invalid period code: {$code}"),
        };
    }
}

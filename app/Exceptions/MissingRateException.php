<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Enums\RateBand;
use RuntimeException;

class MissingRateException extends RuntimeException
{
    /**
     * @param  array<int, RateBand>  $bands
     */
    public function __construct(public readonly array $bands)
    {
        $labels = implode(', ', array_map(fn (RateBand $band) => $band->label(), $bands));

        parent::__construct("O profissional não possui valor cadastrado para a(s) faixa(s): {$labels}.");
    }
}

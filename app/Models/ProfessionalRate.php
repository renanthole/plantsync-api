<?php

namespace App\Models;

use App\Enums\RateBand;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class ProfessionalRate extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'band',
        'value',
        'valid_from',
    ];

    protected function casts(): array
    {
        return [
            'band'  => RateBand::class,
            'value' => 'decimal:2',
        ];
    }

    /**
     * Gravado sempre como 'Y-m-d'. O cast `date` padrão persistiria
     * '2000-01-01 00:00:00', o que faria o updateOrCreate por vigência nunca casar
     * e duplicar a faixa.
     */
    protected function validFrom(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value === null ? null : Carbon::parse($value)->startOfDay(),
            set: fn ($value) => Carbon::parse($value)->toDateString(),
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

<?php

namespace App\Traits;

use App\Enums\UnavailabilityStatus;
use App\Models\UnavailabilityEntry;
use App\Models\UnavailabilityGrid;
use App\Support\UnavailabilityIntervals;
use Illuminate\Validation\Validator;

trait ValidatesUnavailabilityDuplicates
{
    protected function unavailabilityDuplicateValidator(?string $excludeGridId = null): \Closure
    {
        return function (Validator $validator) use ($excludeGridId) {
            $collaboratorId = $excludeGridId
                ? (UnavailabilityGrid::find($excludeGridId)?->collaborator_id ?? $this->user()->id)
                : ($this->user()->isAdmin() && $this->filled('collaborator_id')
                    ? $this->input('collaborator_id')
                    : $this->user()->id);

            foreach ($this->input('entries', []) as $index => $entry) {
                if (empty($entry['date']) || empty($entry['period'])) {
                    continue;
                }

                $exists = UnavailabilityEntry::whereHas('grid', function ($q) use ($collaboratorId, $excludeGridId) {
                    $q->where('collaborator_id', $collaboratorId)
                      ->where('status', '!=', UnavailabilityStatus::Rejected->value);

                    if ($excludeGridId) {
                        $q->where('id', '!=', $excludeGridId);
                    }
                })
                ->whereDate('date', $entry['date'])
                ->where('period', $entry['period'])
                ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        "entries.{$index}.date",
                        'Já existe um registro de indisponibilidade ativo para esta data e período.'
                    );
                }
            }

            $active = [
                UnavailabilityStatus::Draft,
                UnavailabilityStatus::Submitted,
                UnavailabilityStatus::Approved,
            ];

            foreach ($this->input('time_ranges', []) as $index => $range) {
                if (empty($range['date']) || ! isset($range['start_hour']) || ! isset($range['end_hour'])) {
                    continue;
                }

                [$start, $end] = UnavailabilityIntervals::fromRange(
                    $range['date'],
                    (int) $range['start_hour'],
                    (int) ($range['start_minute'] ?? 0),
                    (int) $range['end_hour'],
                    (int) ($range['end_minute'] ?? 0),
                );

                if (UnavailabilityIntervals::overlaps($collaboratorId, $start, $end, $active, $excludeGridId)) {
                    $validator->errors()->add(
                        "time_ranges.{$index}.start_hour",
                        'Já existe um registro de indisponibilidade ativo com horário conflitante para esta data.'
                    );
                }
            }
        };
    }
}

<?php

namespace App\Traits;

use App\Enums\UnavailabilityStatus;
use App\Models\UnavailabilityEntry;
use App\Models\UnavailabilityTimeRange;
use Illuminate\Validation\Validator;

trait ValidatesUnavailabilityDuplicates
{
    protected function unavailabilityDuplicateValidator(?string $excludeGridId = null): \Closure
    {
        return function (Validator $validator) use ($excludeGridId) {
            $collaboratorId = $this->user()->id;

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

            foreach ($this->input('time_ranges', []) as $index => $range) {
                if (empty($range['date']) || ! isset($range['start_hour']) || ! isset($range['end_hour'])) {
                    continue;
                }

                $startMins = (int) $range['start_hour'] * 60 + (int) ($range['start_minute'] ?? 0);
                $endMins   = (int) $range['end_hour'] * 60 + (int) ($range['end_minute'] ?? 0);

                $exists = UnavailabilityTimeRange::whereHas('grid', function ($q) use ($collaboratorId, $excludeGridId) {
                    $q->where('collaborator_id', $collaboratorId)
                      ->where('status', '!=', UnavailabilityStatus::Rejected->value);

                    if ($excludeGridId) {
                        $q->where('id', '!=', $excludeGridId);
                    }
                })
                ->whereDate('date', $range['date'])
                ->where(function ($q) use ($startMins, $endMins) {
                    $q->whereRaw('(start_hour * 60 + COALESCE(start_minute, 0)) < ?', [$endMins])
                      ->whereRaw('(end_hour * 60 + COALESCE(end_minute, 0)) > ?', [$startMins]);
                })
                ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        "time_ranges.{$index}.start_hour",
                        'Já existe um registro de indisponibilidade ativo com horário conflitante para esta data.'
                    );
                }
            }
        };
    }
}

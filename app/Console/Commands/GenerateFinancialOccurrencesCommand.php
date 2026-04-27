<?php

namespace App\Console\Commands;

use App\Services\FinancialTaskService;
use Illuminate\Console\Command;

class GenerateFinancialOccurrencesCommand extends Command
{
    protected $signature = 'financial:generate-occurrences {month? : Month in Y-m format (e.g. 2025-06)}';

    protected $description = 'Generate financial task occurrences for a given month';

    public function __construct(
        private readonly FinancialTaskService $financialTaskService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $monthArg = $this->argument('month');

        if ($monthArg) {
            $date = \Carbon\Carbon::createFromFormat('Y-m', $monthArg);
            if (! $date) {
                $this->error('Invalid month format. Use Y-m (e.g. 2025-06).');
                return self::FAILURE;
            }
        } else {
            $date = now();
        }

        $count = $this->financialTaskService->generateOccurrencesForMonth($date->year, $date->month);

        $this->info("Generated {$count} occurrence(s) for {$date->format('Y-m')}.");

        return self::SUCCESS;
    }
}

<?php

use App\Enums\RateBand;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Vigência usada no backfill, para cobrir todos os plantões já existentes. */
    private const BACKFILL_VALID_FROM = '2000-01-01';

    public function up(): void
    {
        Schema::create('professional_rates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('band', 30);
            $table->decimal('value', 10, 2);
            $table->date('valid_from');
            $table->timestamps();

            $table->unique(['user_id', 'band', 'valid_from']);
            $table->index(['user_id', 'valid_from']);
        });

        $this->backfillFromHourlyRate();

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('hourly_rate');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('hourly_rate', 10, 2)->nullable();
        });

        // Restaura o valor diurno de dia útil como valor único do profissional.
        DB::table('professional_rates')
            ->where('band', RateBand::WeekdayDay->value)
            ->orderBy('valid_from')
            ->get(['user_id', 'value'])
            ->each(function ($rate) {
                DB::table('users')->where('id', $rate->user_id)->update(['hourly_rate' => $rate->value]);
            });

        Schema::dropIfExists('professional_rates');
    }

    /**
     * Todo profissional com valor fixo passa a ter as três faixas com esse mesmo valor,
     * preservando exatamente a remuneração atual até que o admin ajuste as faixas.
     */
    private function backfillFromHourlyRate(): void
    {
        $now  = now();
        $rows = [];

        DB::table('users')
            ->whereNotNull('hourly_rate')
            ->orderBy('id')
            ->select(['id', 'hourly_rate'])
            ->chunk(500, function ($users) use (&$rows, $now) {
                foreach ($users as $user) {
                    foreach (RateBand::values() as $band) {
                        $rows[] = [
                            'id'         => (string) Str::uuid(),
                            'user_id'    => $user->id,
                            'band'       => $band,
                            'value'      => $user->hourly_rate,
                            'valid_from' => self::BACKFILL_VALID_FROM,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            });

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('professional_rates')->insert($chunk);
        }
    }
};

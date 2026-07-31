<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_assignments', function (Blueprint $table) {
            // Valor total apurado pelo rateio entre as faixas, congelado no plantão.
            $table->decimal('total_value', 12, 2)->nullable()->after('value_per_hour');
            // Detalhamento dos trechos: faixa, horas e valor de cada um.
            $table->json('rate_breakdown')->nullable()->after('total_value');
            // Passa a ser opcional: só preenchido quando o admin sobrescreve as faixas.
            $table->decimal('value_per_hour', 10, 2)->nullable()->change();
        });

        $this->backfillTotalValue();
    }

    public function down(): void
    {
        // Plantões criados após a mudança podem não ter value_per_hour; usa a média do rateio
        // para manter a coluna preenchida antes de voltar a ser NOT NULL.
        DB::table('shift_assignments')
            ->whereNull('value_per_hour')
            ->orderBy('id')
            ->select(['id', 'start_time', 'end_time', 'total_value'])
            ->chunk(500, function ($shifts) {
                foreach ($shifts as $shift) {
                    $hours = $this->hoursBetween($shift->start_time, $shift->end_time);

                    DB::table('shift_assignments')->where('id', $shift->id)->update([
                        'value_per_hour' => $hours > 0 ? round(((float) $shift->total_value) / $hours, 2) : 0,
                    ]);
                }
            });

        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->decimal('value_per_hour', 10, 2)->nullable(false)->change();
            $table->dropColumn(['total_value', 'rate_breakdown']);
        });
    }

    /**
     * Preserva o valor já apurado (horas x valor fixo) dos plantões existentes,
     * que não devem ser reprecificados retroativamente pelas novas faixas.
     */
    private function backfillTotalValue(): void
    {
        DB::table('shift_assignments')
            ->whereNotNull('value_per_hour')
            ->orderBy('id')
            ->select(['id', 'start_time', 'end_time', 'value_per_hour'])
            ->chunk(500, function ($shifts) {
                foreach ($shifts as $shift) {
                    $hours = $this->hoursBetween($shift->start_time, $shift->end_time);

                    DB::table('shift_assignments')->where('id', $shift->id)->update([
                        'total_value' => round($hours * (float) $shift->value_per_hour, 2),
                    ]);
                }
            });
    }

    /**
     * Reproduz a regra antiga de horas (start == end resultava em 0h) de propósito:
     * o backfill não pode alterar o valor que os plantões já existentes exibiam.
     */
    private function hoursBetween(?string $startTime, ?string $endTime): float
    {
        if ($startTime === null || $endTime === null) {
            return 0.0;
        }

        $start = Carbon::parse('2000-01-01 ' . $startTime);
        $end   = Carbon::parse('2000-01-01 ' . $endTime);

        if ($end->lessThan($start)) {
            $end->addDay();
        }

        return $start->diffInMinutes($end) / 60.0;
    }
};

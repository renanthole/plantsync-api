<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Transferência de um trecho do plantão. Sem horários, a solicitação leva o
     * plantão inteiro; com eles, só o intervalo informado (dentro do plantão).
     */
    public function up(): void
    {
        Schema::table('shift_transfer_requests', function (Blueprint $table) {
            $table->time('start_time')->nullable()->after('external_professional_name');
            $table->time('end_time')->nullable()->after('start_time');
        });
    }

    public function down(): void
    {
        Schema::table('shift_transfer_requests', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time']);
        });
    }
};

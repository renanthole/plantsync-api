<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A unique (colaborador, início, fim) impedia recriar um período após a
 * grade ser recusada ou excluída (soft delete) e estourava 500 na API.
 * A regra de "uma grade ativa por período" agora fica no UnavailabilityService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unavailability_grids', function (Blueprint $table) {
            // Índice comum criado antes de remover a unique: a FK de
            // collaborator_id continua coberta por um índice (MySQL exige).
            $table->index(['collaborator_id', 'period_start', 'period_end']);
            $table->dropUnique(['collaborator_id', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::table('unavailability_grids', function (Blueprint $table) {
            $table->unique(['collaborator_id', 'period_start', 'period_end']);
            $table->dropIndex(['collaborator_id', 'period_start', 'period_end']);
        });
    }
};

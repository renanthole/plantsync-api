<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Troca de plantão para "Outros": profissional que não faz parte da equipe
     * do app. A solicitação fica sem usuário destino e guarda apenas o nome do
     * profissional externo; o plantão sai da escala do colaborador e registra
     * quem o cobriu.
     */
    public function up(): void
    {
        Schema::table('shift_transfer_requests', function (Blueprint $table) {
            $table->foreignUuid('to_collaborator_id')->nullable()->change();
            $table->string('external_professional_name', 150)->nullable()->after('to_collaborator_id');
        });

        $this->recreatePendingUniqueIndex();

        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->string('external_professional_name', 150)->nullable()->after('collaborator_name');
        });
    }

    public function down(): void
    {
        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->dropColumn('external_professional_name');
        });

        Schema::table('shift_transfer_requests', function (Blueprint $table) {
            $table->dropColumn('external_professional_name');
            $table->foreignUuid('to_collaborator_id')->nullable(false)->change();
        });

        $this->recreatePendingUniqueIndex();
    }

    /**
     * No SQLite, alterar a coluna recria a tabela e o índice único parcial
     * (um pendente por plantão) volta sem o WHERE. Recria para garantir.
     */
    private function recreatePendingUniqueIndex(): void
    {
        DB::statement('DROP INDEX IF EXISTS shift_transfer_requests_shift_id_pending_unique');
        DB::statement(
            'CREATE UNIQUE INDEX shift_transfer_requests_shift_id_pending_unique
             ON shift_transfer_requests (shift_id)
             WHERE status = \'pending\''
        );
    }
};

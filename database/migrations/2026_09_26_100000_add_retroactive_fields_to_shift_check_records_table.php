<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - is_retroactive: registro lançado depois do plantão (pelo admin ou pelo
     *   próprio colaborador), e não no check-in/check-out ao vivo.
     * - duration_justification: motivo informado quando a duração real
     *   (check-in → check-out) difere da planejada na escala além da tolerância.
     */
    public function up(): void
    {
        Schema::table('shift_check_records', function (Blueprint $table) {
            $table->boolean('is_retroactive')->default(false)->after('registered_by');
            $table->text('duration_justification')->nullable()->after('is_retroactive');
        });
    }

    public function down(): void
    {
        Schema::table('shift_check_records', function (Blueprint $table) {
            $table->dropColumn(['is_retroactive', 'duration_justification']);
        });
    }
};

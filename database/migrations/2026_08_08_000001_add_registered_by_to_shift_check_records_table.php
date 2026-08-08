<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Registra qual admin confirmou uma presença manualmente (sem biometria),
     * para plantões retroativos que não passaram pelo check-in/check-out ao vivo.
     */
    public function up(): void
    {
        Schema::table('shift_check_records', function (Blueprint $table) {
            $table->foreignUuid('registered_by')->nullable()->after('notes')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('shift_check_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('registered_by');
        });
    }
};

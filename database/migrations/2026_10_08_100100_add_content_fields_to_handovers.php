<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('handovers', function (Blueprint $table) {
            $table->text('general_notes')->nullable()->after('sector');
            // Passagem finalizada e enviada pelo profissional que sai do plantão.
            $table->timestamp('submitted_at')->nullable()->after('general_notes');
        });

        Schema::table('handover_items', function (Blueprint $table) {
            $table->string('patient_name', 150)->nullable()->after('description');
            $table->string('bed', 30)->nullable()->after('patient_name');
        });
    }

    public function down(): void
    {
        Schema::table('handover_items', function (Blueprint $table) {
            $table->dropColumn(['patient_name', 'bed']);
        });

        Schema::table('handovers', function (Blueprint $table) {
            $table->dropColumn(['general_notes', 'submitted_at']);
        });
    }
};

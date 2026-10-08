<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // LGPD art. 11: consentimento específico para o tratamento biométrico.
            $table->timestamp('biometric_consent_at')->nullable()->after('rekognition_face_id');
            // Pedido de exclusão de conta feito pelo próprio usuário no app.
            $table->timestamp('deletion_requested_at')->nullable()->after('biometric_consent_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['biometric_consent_at', 'deletion_requested_at']);
        });
    }
};

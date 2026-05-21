<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->dropUnique(['document']);
        });

        // Índices únicos parciais: ignoram registros com soft delete
        DB::statement('CREATE UNIQUE INDEX users_email_unique ON users(email) WHERE deleted_at IS NULL');
        DB::statement('CREATE UNIQUE INDEX users_document_unique ON users(document) WHERE deleted_at IS NULL');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS users_email_unique');
        DB::statement('DROP INDEX IF EXISTS users_document_unique');

        Schema::table('users', function (Blueprint $table) {
            $table->unique('email');
            $table->unique('document');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_check_records', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shift_id')->constrained('shift_assignments')->cascadeOnDelete();
            $table->foreignUuid('collaborator_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 20);
            $table->timestamp('checked_at');
            $table->string('face_status', 20)->default('verified');
            $table->string('face_image_path', 500)->nullable();
            $table->decimal('confidence_score', 4, 3)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 11, 7)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['shift_id', 'type']);
            $table->index(['collaborator_id', 'checked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_check_records');
    }
};

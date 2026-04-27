<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('collaborator_id')->constrained('users')->cascadeOnDelete();
            $table->string('collaborator_name');
            $table->date('date');
            $table->string('periods', 10);
            $table->string('sector', 100);
            $table->string('status', 20)->default('pending');
            $table->text('notes')->nullable();
            $table->decimal('value_per_hour', 10, 2);
            $table->boolean('is_extra')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['collaborator_id', 'date']);
            $table->index(['date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_assignments');
    }
};

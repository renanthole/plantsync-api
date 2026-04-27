<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unavailability_grids', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('collaborator_id')->constrained('users')->cascadeOnDelete();
            $table->string('collaborator_name');
            $table->date('period_start');
            $table->date('period_end');
            $table->string('period_label', 50);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['collaborator_id', 'period_start', 'period_end']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unavailability_grids');
    }
};

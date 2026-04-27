<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unavailability_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('grid_id')->constrained('unavailability_grids')->cascadeOnDelete();
            $table->date('date');
            $table->string('period', 10);
            $table->text('observation')->nullable();
            $table->timestamps();

            $table->unique(['grid_id', 'date', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unavailability_entries');
    }
};

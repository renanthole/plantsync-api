<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unavailability_time_ranges', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('grid_id')->constrained('unavailability_grids')->cascadeOnDelete();
            $table->date('date');
            $table->smallInteger('start_hour');
            $table->smallInteger('start_minute')->default(0);
            $table->smallInteger('end_hour');
            $table->smallInteger('end_minute')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unavailability_time_ranges');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handover_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('handover_id')->constrained('handovers')->cascadeOnDelete();
            $table->string('category', 30);
            $table->string('priority', 20);
            $table->string('title');
            $table->text('description')->nullable();
            $table->boolean('is_resolved')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handover_items');
    }
};

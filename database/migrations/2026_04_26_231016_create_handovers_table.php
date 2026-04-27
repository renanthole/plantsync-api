<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('handovers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shift_id')->constrained('shift_assignments')->cascadeOnDelete();
            $table->foreignUuid('from_collaborator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('to_collaborator_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sector', 100);
            $table->timestamp('received_at')->nullable();
            $table->text('ai_summary')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('handovers');
    }
};

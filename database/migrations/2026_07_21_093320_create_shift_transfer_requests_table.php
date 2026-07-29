<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shift_transfer_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('shift_id')->constrained('shift_assignments')->cascadeOnDelete();
            $table->foreignUuid('from_collaborator_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('to_collaborator_id')->constrained('users')->cascadeOnDelete();
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('decision_note')->nullable();
            $table->foreignUuid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();

            $table->index('shift_id');
            $table->index('from_collaborator_id');
            $table->index('to_collaborator_id');
            $table->index('status');
        });

        DB::statement(
            'CREATE UNIQUE INDEX shift_transfer_requests_shift_id_pending_unique
             ON shift_transfer_requests (shift_id)
             WHERE status = \'pending\''
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_transfer_requests');
    }
};

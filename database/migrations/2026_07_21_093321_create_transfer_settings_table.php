<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transfer_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->unsignedInteger('min_advance_minutes')->default(40);
            $table->timestamps();
        });

        DB::table('transfer_settings')->insert([
            'id'                   => (string) Illuminate\Support\Str::uuid(),
            'min_advance_minutes'  => 40,
            'created_at'           => now(),
            'updated_at'           => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('transfer_settings');
    }
};

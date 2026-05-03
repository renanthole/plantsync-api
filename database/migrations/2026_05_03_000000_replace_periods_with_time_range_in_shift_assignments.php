<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->dropColumn('periods');
            $table->time('start_time')->default('06:00')->after('date');
            $table->time('end_time')->default('18:00')->after('start_time');
        });
    }

    public function down(): void
    {
        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'end_time']);
            $table->string('periods', 10)->after('date');
        });
    }
};

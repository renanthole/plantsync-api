<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->foreignUuid('sector_id')->nullable()->after('sector')
                ->constrained('sectors')->nullOnDelete();
        });

        // Backfill: cria um Setor para cada valor distinto já usado (inclui registros com soft delete)
        // e vincula os plantões existentes via sector_id, preservando o histórico.
        $distinctSectors = DB::table('shift_assignments')
            ->whereNotNull('sector')
            ->where('sector', '!=', '')
            ->distinct()
            ->pluck('sector');

        foreach ($distinctSectors as $sectorName) {
            $sectorId = (string) Str::uuid();

            DB::table('sectors')->insert([
                'id'         => $sectorId,
                'name'       => $sectorName,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('shift_assignments')
                ->where('sector', $sectorName)
                ->update(['sector_id' => $sectorId]);
        }

        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->dropColumn('sector');
        });
    }

    public function down(): void
    {
        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->string('sector', 100)->nullable()->after('sector_id');
        });

        DB::table('shift_assignments')
            ->join('sectors', 'sectors.id', '=', 'shift_assignments.sector_id')
            ->update(['shift_assignments.sector' => DB::raw('sectors.name')]);

        Schema::table('shift_assignments', function (Blueprint $table) {
            $table->string('sector', 100)->nullable(false)->change();
            $table->dropConstrainedForeignId('sector_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lokasioohs', function (Blueprint $table) {
            if (!Schema::hasColumn('lokasioohs', 'priority_order')) {
                $table->unsignedTinyInteger('priority_order')->nullable()->after('is_priority');
            }
        });

        // Backfill priority_order (1..N per province) for already-active priority items
        $priorityRows = DB::table('lokasioohs')
            ->where('is_priority', true)
            ->orderBy('updated_at', 'asc')
            ->orderBy('id', 'asc')
            ->get(['id', 'provinsi']);

        $counters = [];
        foreach ($priorityRows as $row) {
            $provKey = strtolower(trim((string) $row->provinsi));
            $counters[$provKey] = ($counters[$provKey] ?? 0) + 1;

            DB::table('lokasioohs')
                ->where('id', $row->id)
                ->update(['priority_order' => $counters[$provKey]]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lokasioohs', function (Blueprint $table) {
            if (Schema::hasColumn('lokasioohs', 'priority_order')) {
                $table->dropColumn('priority_order');
            }
        });
    }
};

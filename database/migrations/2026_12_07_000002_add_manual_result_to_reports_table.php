<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Crayonweb restore, 2026-12-07. Manual 5-step audit wizard (old app)
// scored reports 0-97 in reports.result; v16 renamed that column to
// score, which v17 now uses for the 0-100 automated audit. The manual
// score needs its own column so the two scores never overwrite each
// other: score stays the automated 0-100 score, manual_result is the
// manual 0-97 score (0 until the wizard reaches step 5, which sets
// status to 1, published). Additive only: no column is dropped or
// changed, no data is lost.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (!Schema::hasColumn('reports', 'manual_result')) {
                $table->integer('manual_result')->nullable()->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (Schema::hasColumn('reports', 'manual_result')) {
                $table->dropColumn('manual_result');
            }
        });
    }
};

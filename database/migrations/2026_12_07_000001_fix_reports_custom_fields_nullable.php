<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Crayonweb fix, 2026-12-07. Live report generation failed with
// SQLSTATE[HY000] 1364 Field 'company' doesn't have a default value.
// Root cause: the old custom reports columns company and contact_name are
// NOT NULL with no default in the live database (they came from the seed
// dump, not from a migration), while the v17 ReportController / ReportTrait
// insert omits them and the v17 form has no fields for them. The other
// custom columns are already nullable or have a default of 0, verified
// against the live table on 2026-12-07, so only these two need changing.
// Making them nullable, not dropping them: the PDF and report views still
// read company, contact_name, web_type, web_goals and comments.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            if (Schema::hasColumn('reports', 'company')) {
                $table->string('company', 255)->nullable()->change();
            }
            if (Schema::hasColumn('reports', 'contact_name')) {
                $table->string('contact_name', 255)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        // Do not revert: existing rows may already hold nulls after this fix.
    }
};

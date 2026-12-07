<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVerifiedByAdminToUsersTable extends Migration
{
    /**
     * Add the admin-verification columns. Guarded with hasColumn because the
     * seed DB dump already contains these columns, so a re-run after the
     * dump import must not fail with "Duplicate column name".
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'verified_by_admin')) {
                $table->boolean('verified_by_admin')->default(false)->after('email');
            }
            if (!Schema::hasColumn('users', 'verification_token')) {
                $table->string('verification_token')->nullable()->after('email');
            }
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $drop = [];
            if (Schema::hasColumn('users', 'verified_by_admin')) {
                $drop[] = 'verified_by_admin';
            }
            if (Schema::hasColumn('users', 'verification_token')) {
                $drop[] = 'verification_token';
            }
            if ($drop) {
                $table->dropColumn($drop);
            }
        });
    }
}

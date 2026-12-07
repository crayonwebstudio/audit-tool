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
        DB::table('settings')->insertOrIgnore([
            ['name' => 'mollie', 'value' => '0'],
            ['name' => 'mollie_key', 'value' => ''],
        ]);

        if (!Schema::hasColumn('users', 'plan_subscription_information')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('plan_subscription_information')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};

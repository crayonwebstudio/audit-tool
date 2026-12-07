<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Crayonweb custom migration, 2026-12-07.
// The live database came from the previous install, whose users and reports
// tables were stripped of the stock plan/billing and report columns
// (the seed dump replaced those tables). Stock v17 code reads those columns,
// so add the missing stock columns here. Nothing is dropped, no data is
// changed, every add is guarded by hasColumn/hasTable.
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('cronjobs')) {
            Schema::create('cronjobs', function (Blueprint $table) {
                $table->increments('id');
                $table->string('name', 64);
                $table->timestamps();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'plan_id')) {
                $table->unsignedInteger('plan_id')->default(1)->index('plan_id')->after('role');
            }
            if (!Schema::hasColumn('users', 'plan_amount')) {
                $table->string('plan_amount', 32)->nullable();
            }
            if (!Schema::hasColumn('users', 'plan_currency')) {
                $table->string('plan_currency', 12)->nullable();
            }
            if (!Schema::hasColumn('users', 'plan_interval')) {
                $table->string('plan_interval', 16)->nullable();
            }
            if (!Schema::hasColumn('users', 'plan_payment_processor')) {
                $table->string('plan_payment_processor', 32)->nullable();
            }
            if (!Schema::hasColumn('users', 'plan_subscription_id')) {
                $table->string('plan_subscription_id', 128)->nullable();
            }
            if (!Schema::hasColumn('users', 'plan_subscription_status')) {
                $table->string('plan_subscription_status', 32)->nullable();
            }
            if (!Schema::hasColumn('users', 'plan_created_at')) {
                $table->timestamp('plan_created_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'plan_recurring_at')) {
                $table->timestamp('plan_recurring_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'plan_trial_ends_at')) {
                $table->timestamp('plan_trial_ends_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'plan_ends_at')) {
                $table->timestamp('plan_ends_at')->nullable();
            }
            if (!Schema::hasColumn('users', 'billing_information')) {
                $table->text('billing_information')->nullable();
            }
        });

        Schema::table('reports', function (Blueprint $table) {
            if (!Schema::hasColumn('reports', 'project')) {
                $table->string('project', 255)->nullable()->index('project')->after('url');
            }
            if (!Schema::hasColumn('reports', 'results')) {
                $table->mediumText('results')->nullable();
            }
            if (!Schema::hasColumn('reports', 'privacy')) {
                $table->tinyInteger('privacy')->nullable()->default(0);
            }
            if (!Schema::hasColumn('reports', 'password')) {
                $table->text('password')->nullable();
            }
        });
    }

    public function down(): void
    {
        //
    }
};

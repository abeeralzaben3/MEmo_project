<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('learning_plans', function (Blueprint $table) {
            $table->unsignedBigInteger('assessment_id')->nullable()->change();
            $table->unsignedBigInteger('learning_domain_id')->nullable()->change();
        });
        Schema::table('plan_activities', function (Blueprint $table) {
            $table->dateTime('first_opened_at')->nullable();
            $table->dateTime('last_opened_at')->nullable();
            $table->unsignedInteger('open_count')->default(0);
            $table->dateTime('child_finished_at')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('learning_plans')->whereNull('assessment_id')->orWhereNull('learning_domain_id')->exists()) {
            throw new RuntimeException('Link standalone plans to assessments and domains before rolling back.');
        }
        Schema::table('learning_plans', function (Blueprint $table) {
            $table->unsignedBigInteger('assessment_id')->nullable(false)->change();
            $table->unsignedBigInteger('learning_domain_id')->nullable(false)->change();
        });
        Schema::table('plan_activities', fn (Blueprint $table) =>
            $table->dropColumn(['first_opened_at','last_opened_at','open_count','child_finished_at']));
    }
};

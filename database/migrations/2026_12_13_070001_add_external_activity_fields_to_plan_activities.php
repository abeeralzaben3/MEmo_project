<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const VALID_ACTIVITY = '(
        (activity_id IS NOT NULL AND external_title IS NULL AND external_type IS NULL AND external_url IS NULL)
        OR
        (activity_id IS NULL AND activity_level_id IS NULL AND external_title IS NOT NULL AND external_type IS NOT NULL AND external_url IS NOT NULL)
    )';

    public function up(): void
    {
        Schema::table('plan_activities', function (Blueprint $table) {
            $table->unsignedBigInteger('activity_id')->nullable()->change();
            $table->string('external_title', 150)->nullable();
            $table->enum('external_type', ['game', 'video', 'worksheet'])->nullable();
            $table->string('external_url', 2048)->nullable();
        });

        if (DB::connection()->getDriverName() === 'sqlite') {
            $condition = preg_replace('/\b(activity_id|activity_level_id|external_title|external_type|external_url)\b/', 'NEW.$1', self::VALID_ACTIVITY);
            foreach (['INSERT', 'UPDATE'] as $event) {
                DB::unprepared("CREATE TRIGGER plan_activities_source_{$event} BEFORE {$event} ON plan_activities
                    WHEN NOT {$condition} BEGIN SELECT RAISE(ABORT, 'Invalid assignment activity source'); END");
            }
        } else {
            DB::statement('ALTER TABLE plan_activities ADD CONSTRAINT plan_activities_source_check CHECK '.self::VALID_ACTIVITY);
        }
    }

    public function down(): void
    {
        if (DB::table('plan_activities')->whereNull('activity_id')->exists()) {
            throw new RuntimeException('Resolve external assignments before rolling back.');
        }

        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER plan_activities_source_INSERT');
            DB::unprepared('DROP TRIGGER plan_activities_source_UPDATE');
        } else {
            $clause = DB::connection()->getDriverName() === 'mysql' && !DB::connection()->isMaria() ? 'DROP CHECK' : 'DROP CONSTRAINT';
            DB::statement("ALTER TABLE plan_activities {$clause} plan_activities_source_check");
        }

        Schema::table('plan_activities', function (Blueprint $table) {
            $table->unsignedBigInteger('activity_id')->nullable(false)->change();
            $table->dropColumn(['external_title', 'external_type', 'external_url']);
        });
    }
};

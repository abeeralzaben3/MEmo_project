<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('plan_activities', function (Blueprint $table) {
              $table->foreignId('activity_level_id')
                ->nullable()
                ->constrained('activity_levels');

            $table->text('instructions')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('completed_at')->nullable();

            $table->enum('status', [
                'pending_review',
                'assigned',
                'in_progress',
                'completed',
                'skipped',
            ])->default('pending_review')->change();
        });

         DB::statement(<<<'SQL'
            UPDATE plan_activities AS assignment
            JOIN activities AS activity ON activity.id = assignment.activity_id
            JOIN activity_levels AS level
                ON level.activity_id = activity.id
                AND level.difficulty = activity.difficulty
            SET assignment.activity_level_id = level.id
            WHERE assignment.activity_level_id IS NULL
            SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    { 
        if (DB::table('plan_activities')->where('status', 'pending_review')->exists()) {
            throw new \RuntimeException(
                'Resolve pending_review assignments before rolling back.'
            );
        }

        Schema::table('plan_activities', function (Blueprint $table) {
            $table->enum('status', [
                'assigned',
                'in_progress',
                'completed',
                'skipped',
            ])->default('assigned')->change();

            $table->dropConstrainedForeignId('activity_level_id');
            $table->dropConstrainedForeignId('published_by');
            $table->dropColumn(['instructions', 'published_at', 'completed_at']);
        });
    }
};

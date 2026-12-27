<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
         DB::table('activities')
            ->select('id', 'difficulty')
            ->whereNotNull('difficulty')
            ->chunkById(200, function ($activities) {
                $now = now();
                 $levels = $activities->map(fn ($activity) => [
                    'activity_id' => $activity->id,
                    'difficulty' => $activity->difficulty,
                    'settings_json' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('activity_levels')->upsert(
                    $levels,
                    ['activity_id', 'difficulty'],
                    ['activity_id'],
                );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            //
        });
    }
};

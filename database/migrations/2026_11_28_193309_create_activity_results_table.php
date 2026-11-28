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
       Schema::create('activity_results', function (Blueprint $table) {
    $table->id();
    $table->foreignId('child_id')->constrained('children');
    $table->foreignId('activity_id')->constrained('activities');
    $table->foreignId('plan_activity_id')->nullable()->constrained('plan_activities');
    $table->foreignId('session_id')->nullable()->constrained('sessions');
    $table->decimal('score', 8, 2);
    $table->decimal('max_score', 8, 2);
    $table->unsignedInteger('duration_seconds');
    $table->unsignedInteger('attempts')->default(1);
    $table->text('notes')->nullable();
    $table->dateTime('completed_at');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_results');
    }
};

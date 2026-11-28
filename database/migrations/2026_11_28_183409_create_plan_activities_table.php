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
        Schema::create('plan_activities', function (Blueprint $table) {
    $table->id();
    $table->foreignId('goal_id')->constrained('goals');
    $table->foreignId('activity_id')->constrained('activities');
    $table->enum('assigned_to', ['child', 'parent']);
    $table->date('due_date')->nullable();
    $table->enum('status', ['assigned', 'in_progress', 'completed', 'skipped'])
        ->default('assigned');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('plan_activities');
    }
};

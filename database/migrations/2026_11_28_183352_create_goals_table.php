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
        Schema::create('goals', function (Blueprint $table) {
    $table->id();
    $table->foreignId('learning_plan_id')->constrained('learning_plans');
    $table->string('title', 150);
    $table->text('description')->nullable();
    $table->decimal('target_score', 8, 2);
    $table->decimal('current_score', 8, 2)->default(0);
    $table->enum('status', ['pending', 'in_progress', 'achieved', 'cancelled'])
        ->default('pending');
    $table->date('due_date')->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('goals');
    }
};

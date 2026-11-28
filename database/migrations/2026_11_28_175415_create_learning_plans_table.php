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
        Schema::create('learning_plans', function (Blueprint $table) {
    $table->id();
    $table->foreignId('child_id')->constrained('children');
    $table->foreignId('specialist_id')->constrained('specialists');
    $table->foreignId('assessment_id')->constrained('assessments');
    $table->foreignId('learning_domain_id')->constrained('learning_domains');
    $table->string('title', 150);
    $table->text('description')->nullable();
    $table->enum('status', ['draft', 'active', 'completed', 'cancelled'])
        ->default('draft');
    $table->date('start_date');
    $table->date('end_date')->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_plans');
    }
};

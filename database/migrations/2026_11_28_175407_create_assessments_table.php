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
        Schema::create('assessments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('child_id')->constrained('children');
    $table->foreignId('specialist_id')->constrained('specialists');
    $table->foreignId('learning_domain_id')->constrained('learning_domains');
    $table->string('assessment_type', 100);
    $table->decimal('total_score', 8, 2)->nullable();
    $table->decimal('max_score', 8, 2)->nullable();
    $table->json('results_json')->nullable();
    $table->text('notes')->nullable();
    $table->dateTime('assessment_date');
    $table->enum('status', ['pending', 'completed', 'cancelled'])
        ->default('pending');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assessments');
    }
};

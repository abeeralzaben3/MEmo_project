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
       Schema::create('rewards', function (Blueprint $table) {
    $table->id();
    $table->foreignId('child_id')->constrained('children');
    $table->foreignId('assessment_id')->nullable()->constrained('assessments');
    $table->foreignId('activity_result_id')->nullable()->constrained('activity_results');
    $table->enum('type', ['badge', 'star', 'certificate']);
    $table->string('title', 100);
    $table->string('title_ar', 100);
    $table->unsignedInteger('points')->default(0);
    $table->dateTime('awarded_at');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rewards');
    }
};

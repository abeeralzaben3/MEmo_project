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
        Schema::create('activity_levels', function (Blueprint $table) {
            $table->id();
    $table->foreignId('activity_id')->constrained('activities');
    $table->enum('difficulty', ['easy', 'medium', 'hard']);
    $table->json('settings_json')->nullable();
    $table->timestamps();

    $table->unique(['activity_id', 'difficulty']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_levels');
    }
};

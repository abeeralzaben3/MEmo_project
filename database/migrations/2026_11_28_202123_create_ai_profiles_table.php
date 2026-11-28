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
        Schema::create('ai_profiles', function (Blueprint $table) {
    $table->id();
    $table->foreignId('child_id')->unique()->constrained('children');
    $table->string('name', 100);
    $table->string('character_model', 255);
    $table->string('personality', 50);
    $table->string('language', 10);
    $table->string('voice_type', 50);
    $table->json('interests_json')->nullable();
    $table->boolean('is_active')->default(false);
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_profiles');
    }
};

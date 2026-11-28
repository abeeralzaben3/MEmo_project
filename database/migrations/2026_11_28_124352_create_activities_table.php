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
        Schema::create('activities', function (Blueprint $table) {
        $table->id();
        $table->foreignId('learning_domain_id')
            ->constrained('learning_domains')
            ->restrictOnDelete();

        $table->string('title', 150);
        $table->string('title_ar', 150);
        $table->text('description')->nullable();
        $table->enum('type', [
            'game', 'exercise', 'worksheet', 'video', 'home_activity',
        ]);
        $table->enum('difficulty', ['easy', 'medium', 'hard']);
        $table->json('content_json')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};

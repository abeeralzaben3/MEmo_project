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
    Schema::create('learning_domains', function (Blueprint $table) {
        $table->id();
        $table->string('name', 100);
        $table->string('name_ar', 100);
        $table->enum('skill_type', [
            'cognitive',
            'academic',
            'social',
            'motor',
            'communication',
        ]);
        $table->text('description')->nullable();
        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('learning_domains');
    }
};

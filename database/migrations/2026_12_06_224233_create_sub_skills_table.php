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
        Schema::create('sub_skills', function (Blueprint $table) {
             $table->id();
    $table->foreignId('skill_category_id')->constrained('skill_categories');
    $table->string('code', 80);
    $table->string('name', 150);
    $table->string('name_ar', 150);
    $table->timestamps();

    $table->unique(['skill_category_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sub_skills');
    }
};

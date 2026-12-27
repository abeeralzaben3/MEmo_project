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
        Schema::create('skill_categories', function (Blueprint $table) {
           $table->id();
    $table->foreignId('learning_domain_id')->constrained('learning_domains');
    $table->string('code', 80);
    $table->string('name', 150);
    $table->string('name_ar', 150);
    $table->timestamps();

    $table->unique(['learning_domain_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('skill_categories');
    }
};

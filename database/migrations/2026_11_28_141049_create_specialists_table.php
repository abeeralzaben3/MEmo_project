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
       Schema::create('specialists', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->unique()->constrained('users');
    $table->string('specialization', 150);
    $table->string('qualification', 255);
    $table->unsignedInteger('experience_years');
    $table->text('bio')->nullable();
    $table->enum('verification_status', ['pending', 'approved', 'rejected'])
        ->default('pending');
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('specialists');
    }
};

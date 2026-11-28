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
        Schema::create('children', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->unique()->constrained('users');
    $table->date('date_of_birth');
    $table->enum('gender', ['male', 'female']);
    $table->decimal('total_score', 8, 2)->default(0);
    $table->json('skills')->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('children');
    }
};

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
       Schema::create('sessions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('child_id')->constrained('children');
    $table->foreignId('specialist_id')->constrained('specialists');
    $table->foreignId('availability_id')->constrained('availability');
    $table->foreignId('booked_by')->constrained('users');
    $table->dateTime('scheduled_at');
    $table->unsignedInteger('duration_minutes');
    $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled'])
        ->default('pending');
    $table->string('meeting_url', 255)->nullable();
    $table->text('notes')->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};

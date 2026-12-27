<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_room_states', function (Blueprint $table) {
            $table->foreignId('session_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('plan_activity_id')->nullable()->constrained();
            $table->json('board');
            $table->json('interaction');
            $table->unsignedBigInteger('revision')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_room_states');
    }
};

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
        Schema::create('conversations', function (Blueprint $table) {
    $table->id();
    $table->foreignId('ai_profile_id')->constrained('ai_profiles');
    $table->string('conversation_uuid', 36)->index();
    $table->enum('sender', ['child', 'ai']);
    $table->text('message_content');
    $table->enum('message_type', ['chat', 'hint', 'encouragement', 'celebration']);
    $table->foreignId('activity_id')->nullable()->constrained('activities');
    $table->foreignId('activity_result_id')->nullable()->constrained('activity_results');
    $table->timestamp('created_at')->useCurrent();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};

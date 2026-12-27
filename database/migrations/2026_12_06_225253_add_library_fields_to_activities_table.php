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
        Schema::table('activities', function (Blueprint $table) {
            Schema::table('activities', function (Blueprint $table) {
    $table->foreignId('learning_objective_id')
        ->nullable()
        ->constrained('learning_objectives');

    $table->string('code', 100)->nullable()->unique();
    $table->enum('template_key', ['choice', 'sort', 'sequence'])->nullable();
});
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activities', function (Blueprint $table) {
            Schema::table('activities', function (Blueprint $table) {
    $table->dropConstrainedForeignId('learning_objective_id');
    $table->dropUnique(['code']);
    $table->dropColumn(['code', 'template_key']);
});
        });
    }
};

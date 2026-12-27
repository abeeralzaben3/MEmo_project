<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('sessions', function (Blueprint $table) {
            $table->unsignedTinyInteger('child_rating')->nullable();
            $table->timestamp('rated_at')->nullable();
            $table->text('shared_feedback')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamp('attended_at')->nullable();
            $table->timestamp('ended_at')->nullable();
        });
        Schema::table('activity_results', function (Blueprint $table) {
            $table->string('assistance', 32)->nullable();
        });
        Schema::table('rewards', function (Blueprint $table) {
            $table->foreignId('session_id')->nullable()->unique()->constrained('sessions');
        });
    }

    public function down(): void
    {
        Schema::table('rewards', fn (Blueprint $table) => $table->dropConstrainedForeignId('session_id'));
        Schema::table('activity_results', fn (Blueprint $table) => $table->dropColumn('assistance'));
        Schema::table('sessions', fn (Blueprint $table) => $table->dropColumn([
            'child_rating', 'rated_at', 'shared_feedback', 'evaluated_at', 'attended_at', 'ended_at',
        ]));
    }
};

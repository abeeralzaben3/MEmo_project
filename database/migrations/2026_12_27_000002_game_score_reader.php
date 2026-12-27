<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->foreignId('score_reader_parent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('score_reader_allowed_at')->nullable();
        });
        Schema::table('activity_results', function (Blueprint $table) {
            $table->string('score_source', 32)->nullable();
            $table->unsignedInteger('attempts')->nullable()->default(1)->change();
            $table->unsignedInteger('duration_seconds')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('activity_results')->whereNotNull('score_source')->orWhereNull('attempts')->orWhereNull('duration_seconds')->exists()) {
            throw new RuntimeException('Preserve game score records before rollback.');
        }
        Schema::table('children', function (Blueprint $table) {
            $table->dropConstrainedForeignId('score_reader_parent_id');
            $table->dropColumn('score_reader_allowed_at');
        });
        Schema::table('activity_results', function (Blueprint $table) {
            $table->dropColumn('score_source');
            $table->unsignedInteger('attempts')->default(1)->change();
            $table->unsignedInteger('duration_seconds')->change();
        });
    }
};

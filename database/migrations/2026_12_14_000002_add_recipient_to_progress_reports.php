<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('progress_reports', function (Blueprint $table) {
            $table->enum('status', ['draft', 'pending_review', 'published'])->change();
            $table->foreignId('recipient_id')->nullable()->constrained('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('progress_reports')->where('status', 'draft')->orWhereNotNull('recipient_id')->exists()) {
            throw new RuntimeException('Resolve drafts and targeted reports before rolling back.');
        }

        Schema::table('progress_reports', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recipient_id');
            $table->enum('status', ['pending_review', 'published'])->change();
        });
    }
};

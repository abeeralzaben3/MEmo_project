<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('specialist_link_requests', function (Blueprint $table) {
            $table->enum('status', ['pending', 'awaiting_admin', 'approved', 'declined'])->default('pending')->change();
            $table->timestamp('specialist_reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        DB::table('specialist_link_requests')->where('status', 'awaiting_admin')->update(['status' => 'pending']);
        Schema::table('specialist_link_requests', function (Blueprint $table) {
            $table->enum('status', ['pending', 'approved', 'declined'])->default('pending')->change();
            $table->dropColumn('specialist_reviewed_at');
        });
    }
};

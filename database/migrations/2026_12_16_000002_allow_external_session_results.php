<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('activity_results', function (Blueprint $table) {
            $table->unsignedBigInteger('activity_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('activity_results')->whereNull('activity_id')->exists()) {
            throw new RuntimeException('Preserve the external activity results before rollback.');
        }
        Schema::table('activity_results', function (Blueprint $table) {
            $table->unsignedBigInteger('activity_id')->nullable(false)->change();
        });
    }
};

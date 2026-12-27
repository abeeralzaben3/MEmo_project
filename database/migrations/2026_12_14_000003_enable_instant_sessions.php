<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sessions', function (Blueprint $table) {
            $table->unsignedBigInteger('availability_id')->nullable()->change();
            $table->timestamp('ring_until')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('sessions')->whereNull('availability_id')->exists()) {
            throw new RuntimeException('Resolve instant sessions before rolling back.');
        }

        Schema::table('sessions', function (Blueprint $table) {
            $table->dropColumn('ring_until');
            $table->unsignedBigInteger('availability_id')->nullable(false)->change();
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('external_activities', fn (Blueprint $table) => $table->json('details')->nullable());
        Schema::table('plan_activities', fn (Blueprint $table) => $table->json('external_details')->nullable());
    }

    public function down(): void
    {
        Schema::table('plan_activities', fn (Blueprint $table) => $table->dropColumn('external_details'));
        Schema::table('external_activities', fn (Blueprint $table) => $table->dropColumn('details'));
    }
};

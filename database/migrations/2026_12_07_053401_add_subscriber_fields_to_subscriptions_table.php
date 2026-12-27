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
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->enum('subscriber_type', ['child', 'specialist'])->nullable();
            $table->foreignId('child_id')->nullable()->constrained('children');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
              $table->dropConstrainedForeignId('child_id');
            $table->dropColumn('subscriber_type');
        });
    }
};

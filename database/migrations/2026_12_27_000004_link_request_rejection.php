<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('specialist_link_requests', function (Blueprint $table) {
            $table->string('rejected_by_role', 16)->nullable();
            $table->text('rejection_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('specialist_link_requests', fn (Blueprint $table) =>
            $table->dropColumn(['rejected_by_role','rejection_reason']));
    }
};

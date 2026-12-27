<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('learning_domains', function (Blueprint $table) {
               $table->enum('skill_type', [
                'cognitive', 'academic', 'social', 'motor', 'communication',
            ])->nullable()->change();
        });
        
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {  
         if (DB::table('learning_domains')->whereNull('skill_type')->exists()) {
            throw new \RuntimeException(
                'Assign a skill_type to domains with a null value before rolling back.'
            );
        }

        Schema::table('learning_domains', function (Blueprint $table) {
             $table->enum('skill_type', [
                'cognitive', 'academic', 'social', 'motor', 'communication',
            ])->nullable(false)->change();
        });
    }
};

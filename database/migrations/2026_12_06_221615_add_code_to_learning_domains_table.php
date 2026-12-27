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
            $table->string('code', 80)->nullable()->unique();
        }); 

         DB::table('learning_domains')->select('id')->chunkById(200, function ($domains) {
            foreach ($domains as $domain) {
                DB::table('learning_domains')
                    ->where('id', $domain->id)
                    ->update(['code' => 'domain-' . $domain->id]);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('learning_domains', function (Blueprint $table) {
                       $table->dropUnique(['code']);
            $table->dropColumn('code');

        });
    }
};

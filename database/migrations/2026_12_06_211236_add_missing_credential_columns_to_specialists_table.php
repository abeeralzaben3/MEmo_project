<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('specialists', function (Blueprint $table) {
            $table->string('credential_document_path', 512)->nullable();
            $table->enum('credential_type', [
                'qualification',
                'professional_license',
                'identity_document',
            ])->nullable();
            $table->string('credential_issuer', 255)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->date('license_expires_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->dateTime('verified_at')->nullable();
            $table->text('verification_note')->nullable();
            $table->string('approved_scope', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('specialists', function (Blueprint $table) {
            $table->dropConstrainedForeignId('verified_by');
            $table->dropColumn([
                'credential_document_path',
                'credential_type',
                'credential_issuer',
                'license_number',
                'license_expires_at',
                'verified_at',
                'verification_note',
                'approved_scope',
            ]);
        });
    }
};
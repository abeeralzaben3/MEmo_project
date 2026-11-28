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
        Schema::create('subscriptions', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained('users');
    $table->foreignId('paid_by')->nullable()->constrained('users');
    $table->enum('plan_type', ['monthly', 'yearly']);
    $table->decimal('amount', 10, 2);
    $table->string('currency', 3);
    $table->dateTime('start_date')->nullable();
    $table->dateTime('end_date')->nullable();
    $table->enum('subscription_status', ['pending', 'active', 'expired', 'cancelled'])
        ->default('pending');
    $table->enum('payment_status', ['pending', 'paid', 'failed', 'refunded'])
        ->default('pending');
    $table->string('payment_method', 50)->nullable();
    $table->string('transaction_id', 255)->nullable();
    $table->dateTime('paid_at')->nullable();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};

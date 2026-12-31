<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('posting_plan_id')->constrained()->restrictOnDelete();
            $table->string('plan_code', 32);
            $table->string('plan_name', 80);
            $table->unsignedBigInteger('amount_vnd');
            $table->string('duration_unit', 16);
            $table->unsignedSmallInteger('duration_value');
            $table->unsignedInteger('post_limit')->nullable();
            $table->string('currency', 3)->default('VND');
            $table->string('provider', 24)->default('vietqr_manual');
            $table->string('order_id', 64)->unique();
            $table->string('request_id', 64)->unique();
            $table->string('provider_transaction_id', 100)->nullable()->unique();
            $table->string('status', 24)->default('pending');
            $table->text('checkout_url')->nullable();
            $table->json('provider_payload')->nullable();
            $table->string('failure_code', 80)->nullable();
            $table->string('idempotency_key', 80)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->foreignId('refund_actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('refund_note')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'idempotency_key'], 'payment_orders_user_idempotency_unique');
            $table->index(['user_id', 'status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_orders');
    }
};

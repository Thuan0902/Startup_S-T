<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posting_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('posting_plan_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_order_id')->unique()->constrained()->restrictOnDelete();
            $table->string('plan_code', 32);
            $table->string('plan_name', 80);
            $table->unsignedBigInteger('price_paid_vnd');
            $table->string('duration_unit', 16);
            $table->unsignedSmallInteger('duration_value');
            $table->unsignedInteger('post_limit')->nullable();
            $table->string('status', 24)->default('active');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->timestamp('revoked_at')->nullable();
            $table->text('revoked_reason')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'starts_at', 'ends_at'], 'posting_subscriptions_entitlement_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posting_subscriptions');
    }
};

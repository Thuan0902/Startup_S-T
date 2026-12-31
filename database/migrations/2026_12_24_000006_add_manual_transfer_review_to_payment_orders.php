<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_orders', function (Blueprint $table) {
            $table->string('bank_bin', 20)->nullable()->after('provider');
            $table->string('bank_account_number', 32)->nullable()->after('bank_bin');
            $table->string('bank_account_name', 100)->nullable()->after('bank_account_number');
            $table->string('qr_template', 24)->nullable()->after('bank_account_name');
            $table->string('transfer_reference', 100)->nullable()->after('checkout_url');
            $table->timestamp('transfer_submitted_at')->nullable()->after('transfer_reference');
            $table->timestamp('reviewed_at')->nullable()->after('transfer_submitted_at');
            $table->foreignId('review_actor_user_id')->nullable()->after('reviewed_at')
                ->constrained('users')->nullOnDelete();
            $table->text('review_note')->nullable()->after('review_actor_user_id');

            $table->index(['provider', 'status', 'created_at'], 'payment_orders_manual_review_index');
        });
    }

    public function down(): void
    {
        Schema::table('payment_orders', function (Blueprint $table) {
            $table->dropIndex('payment_orders_manual_review_index');
            $table->dropConstrainedForeignId('review_actor_user_id');
            $table->dropColumn([
                'bank_bin',
                'bank_account_number',
                'bank_account_name',
                'qr_template',
                'transfer_reference',
                'transfer_submitted_at',
                'reviewed_at',
                'review_note',
            ]);
        });
    }
};

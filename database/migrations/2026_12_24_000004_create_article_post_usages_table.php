<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_post_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('posting_subscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('article_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('article_title', 200);
            $table->timestamp('used_at');
            $table->timestamps();

            $table->index(['posting_subscription_id', 'used_at'], 'article_post_usages_subscription_period_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_post_usages');
    }
};

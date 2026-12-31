<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('marketplace', 40);
            $table->string('external_product_id', 120);
            $table->string('title')->nullable();
            $table->string('product_url', 2048)->nullable();
            $table->string('affiliate_url', 2048)->nullable();
            $table->decimal('price', 14, 2)->nullable();
            $table->decimal('original_price', 14, 2)->nullable();
            $table->char('currency', 3)->default('VND');
            $table->decimal('rating_average', 3, 2)->nullable();
            $table->unsignedInteger('reviews_count')->nullable();
            $table->unsignedInteger('inventory')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamp('last_failed_at')->nullable();
            $table->text('last_sync_error')->nullable();
            $table->timestamps();

            $table->unique(['marketplace', 'external_product_id']);
            $table->index(['product_id', 'marketplace']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_offers');
    }
};

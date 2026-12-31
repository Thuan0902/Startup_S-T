<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marketplace_offer_id')->constrained()->cascadeOnDelete();
            $table->string('external_review_id', 160);
            $table->string('author_name', 255)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('content')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->json('source_payload')->nullable();
            $table->timestamp('synced_at');
            $table->timestamps();

            $table->unique(['marketplace_offer_id', 'external_review_id'], 'mkt_review_offer_external_unique');
            $table->index(['marketplace_offer_id', 'rating']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_reviews');
    }
};

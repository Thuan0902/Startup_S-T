<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketplace_offers', function (Blueprint $table) {
            $table->string('sync_status', 30)->default('pending')->after('last_sync_error');
            $table->unsignedTinyInteger('sync_attempts')->default(0)->after('sync_status');
            $table->boolean('mock_data')->default(false)->after('sync_attempts');
            $table->index(['sync_status', 'marketplace']);
        });
    }

    public function down(): void
    {
        Schema::table('marketplace_offers', function (Blueprint $table) {
            $table->dropIndex(['sync_status', 'marketplace']);
            $table->dropColumn(['sync_status', 'sync_attempts', 'mock_data']);
        });
    }
};

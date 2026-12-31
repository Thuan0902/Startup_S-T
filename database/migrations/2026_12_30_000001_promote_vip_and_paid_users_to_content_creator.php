<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')
            ->where('role', 'user')
            ->where('is_vip', true)
            ->whereNotNull('vip_expires_at')
            ->where('vip_expires_at', '>', now())
            ->update(['role' => 'content_creator']);

        DB::table('users')
            ->where('role', 'user')
            ->whereExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('posting_subscriptions')
                    ->whereColumn('posting_subscriptions.user_id', 'users.id')
                    ->where('posting_subscriptions.status', 'active')
                    ->whereIn('posting_subscriptions.plan_code', ['pro', 'plus'])
                    ->where('posting_subscriptions.ends_at', '>', now());
            })
            ->update(['role' => 'content_creator']);
    }

    public function down(): void
    {
        DB::table('users')
            ->where('role', 'content_creator')
            ->update(['role' => 'user']);
    }
};

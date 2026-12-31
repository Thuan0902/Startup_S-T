<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('marketplace_offers', function (Blueprint $table) {
            $table->boolean('tracking_enabled')->default(false)->after('mock_data');
            $table->boolean('tracking_paused')->default(false)->after('tracking_enabled');
            $table->string('tracking_status', 32)->default('pending_review')->after('tracking_enabled');
            $table->unsignedInteger('approved_usage_count')->default(0)->after('tracking_status');
            $table->timestamp('next_sync_at')->nullable()->after('approved_usage_count');
            $table->index(['tracking_enabled', 'next_sync_at'], 'marketplace_offers_tracking_due_index');
        });

        Schema::table('article_product', function (Blueprint $table) {
            $table->text('submitted_url')->nullable()->after('product_id');
        });

        $usage = DB::table('marketplace_offers')
            ->leftJoin('article_product', 'marketplace_offers.product_id', '=', 'article_product.product_id')
            ->leftJoin('articles', function ($join) {
                $join->on('article_product.article_id', '=', 'articles.id')
                    ->where('articles.status', '=', 1)
                    ->where('articles.approval_status', '=', 'approved');
            })
            ->select('marketplace_offers.id')
            ->selectRaw('COUNT(DISTINCT articles.id) as approved_usage_count')
            ->groupBy('marketplace_offers.id')
            ->get();

        foreach ($usage as $row) {
            $count = (int) $row->approved_usage_count;
            DB::table('marketplace_offers')
                ->where('id', $row->id)
                ->update([
                    'approved_usage_count' => $count,
                    'tracking_status' => $count > 0 ? 'waiting_for_source' : 'pending_review',
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('article_product', function (Blueprint $table) {
            $table->dropColumn('submitted_url');
        });

        Schema::table('marketplace_offers', function (Blueprint $table) {
            $table->dropIndex('marketplace_offers_tracking_due_index');
            $table->dropColumn([
                'tracking_enabled',
                'tracking_paused',
                'tracking_status',
                'approved_usage_count',
                'next_sync_at',
            ]);
        });
    }
};

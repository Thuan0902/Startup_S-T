<?php

namespace App\Http\Controllers;

use App\Models\MarketplaceOffer;
use App\Services\ArticleProductTrackingService;
use App\Services\PriceSyncStore;
use Illuminate\Http\Request;

class PriceSyncController extends Controller
{
    public function index(Request $request, PriceSyncStore $store)
    {
        $platform = trim((string) $request->query('platform', ''));
        $status = trim((string) $request->query('status', ''));

        $mongoStats = $store->dashboardStats();
        $latestRunAt = $mongoStats['latest_run']['started_at'] ?? null;
        if ($latestRunAt instanceof \DateTimeInterface) {
            $latestRunAt = $latestRunAt->format('Y-m-d H:i:s');
        }
        $offers = MarketplaceOffer::with('product.articles')
            ->when($platform !== '', fn ($query) => $query->where('marketplace', strtolower($platform)))
            ->when($status !== '', fn ($query) => $query->where('sync_status', $status))
            ->latest('last_synced_at')
            ->paginate(20)
            ->withQueryString();

        $platformStatus = MarketplaceOffer::query()
            ->selectRaw('marketplace, COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN sync_status = 'success' THEN 1 ELSE 0 END) as success_count")
            ->selectRaw("SUM(CASE WHEN sync_status IN ('failed','auth_error') THEN 1 ELSE 0 END) as failed_count")
            ->groupBy('marketplace')
            ->get();

        $nextSyncHour = (intdiv(now()->hour, 6) + 1) * 6;
        $nextSyncAt = now()->copy()->startOfDay()->addHours($nextSyncHour);
        if ($nextSyncHour >= 24) {
            $nextSyncAt = now()->copy()->startOfDay()->addDay();
        }

        return view('Admin.price-sync', [
            'offers' => $offers,
            'platformStatus' => $platformStatus,
            'mongoStats' => $mongoStats,
            'histories' => $store->histories(array_filter([
                'platform' => $platform,
                'product_id' => $request->integer('product_id') ?: null,
            ])),
            'logs' => $store->logs(array_filter([
                'platform' => $platform,
                'status' => $status,
            ])),
            'totalProducts' => MarketplaceOffer::distinct()->count('product_id'),
            'latestRunAt' => $latestRunAt,
            'nextSyncAt' => $nextSyncAt,
            'selectedPlatform' => $platform,
            'selectedStatus' => $status,
        ]);
    }

    public function dispatchAll(Request $request)
    {
        $platform = trim((string) $request->input('platform', ''));
        $parameters = [];
        if ($platform !== '') {
            $parameters['--platform'] = strtolower($platform);
        }
        if ($request->boolean('mock')) {
            $parameters['--mock'] = true;
        }

        \Illuminate\Support\Facades\Artisan::call('price-sync:dispatch', $parameters);
        $output = trim(\Illuminate\Support\Facades\Artisan::output());

        return back()->with('success', $output ?: 'Đã bắt đầu đồng bộ giá.');
    }

    public function dispatchOffer(MarketplaceOffer $offer, Request $request)
    {
        $parameters = ['--offer' => $offer->id];
        if ($request->boolean('mock')) {
            $parameters['--mock'] = true;
        }

        \Illuminate\Support\Facades\Artisan::call('price-sync:dispatch', $parameters);
        $output = trim(\Illuminate\Support\Facades\Artisan::output());

        return back()->with('success', $output ?: 'Đã yêu cầu đồng bộ lại sản phẩm.');
    }

    public function toggleTracking(MarketplaceOffer $offer, ArticleProductTrackingService $tracking)
    {
        $offer->update(['tracking_paused' => ! $offer->tracking_paused]);
        $tracking->reconcileProduct($offer->product()->with('marketplaceOffers')->firstOrFail());

        return back()->with(
            'success',
            $offer->tracking_paused ? 'Đã tạm dừng theo dõi sản phẩm.' : 'Đã bật lại theo dõi nếu nguồn dữ liệu được cấp quyền.'
        );
    }
}

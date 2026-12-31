<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ClickAnalytic;
use App\Models\Mongo\MongoComment;
use App\Models\Product;
use App\Models\PageContent;
use App\Models\User;
use App\Models\UserSession;
use App\Services\ArticleProductTrackingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AdminController extends Controller
{
    public function index()
    {
        $latestArticles = Article::with(['images', 'categories'])
            ->latest()
            ->take(4)
            ->get();

        // Lấy thống kê hôm nay
        $today = Carbon::now()->startOfDay();
        $tomorrow = $today->clone()->addDay();

        // Tổng số lượt truy cập hôm nay
        $totalVisitors = UserSession::whereBetween('started_at', [$today, $tomorrow])->count();

        // Tổng thời gian người dùng ở lại (phút)
        $totalTimeMinutes = round(
            UserSession::whereBetween('started_at', [$today, $tomorrow])->sum('duration_seconds') / 60,
            2
        );

        // Tổng số click hôm nay
        $totalClicks = ClickAnalytic::whereBetween('clicked_at', [$today, $tomorrow])->count();

        // Thống kê click theo type (bài viết vs sản phẩm)
        $clickStats = ClickAnalytic::whereBetween('clicked_at', [$today, $tomorrow])
            ->selectRaw("item_type, COUNT(*) as count")
            ->groupBy('item_type')
            ->pluck('count', 'item_type');

        // Thống kê từng ngày trong tuần
        $weekStats = UserSession::whereBetween('started_at', [
            Carbon::now()->startOfWeek(),
            Carbon::now()->endOfWeek()
        ])
            ->selectRaw("DATE(started_at) as date")
            ->selectRaw("COUNT(*) as visitors")
            ->selectRaw("SUM(duration_seconds) as total_time")
            ->selectRaw("SUM(total_clicks) as clicks")
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Thống kê click theo ngày trong 3 ngày gần nhất
        $threeDayStats = [];
        for ($i = 2; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i)->startOfDay();
            $endDate = $date->clone()->addDay();

            $clicksByType = ClickAnalytic::whereBetween('clicked_at', [$date, $endDate])
                ->selectRaw("item_type, COUNT(*) as count")
                ->groupBy('item_type')
                ->pluck('count', 'item_type');

            $threeDayStats[] = [
                'date' => $date->format('Y-m-d'),
                'date_display' => $date->format('d/m'),
                'article_clicks' => $clicksByType->get('article', 0),
                'product_clicks' => $clicksByType->get('product', 0),
                'total_clicks' => $clicksByType->sum()
            ];
        }

        // Top 5 sản phẩm được click nhiều nhất hôm nay
        $topProducts = ClickAnalytic::where('item_type', 'product')
            ->whereBetween('clicked_at', [$today, $tomorrow])
            ->select('item_id')
            ->selectRaw('COUNT(*) as clicks')
            ->groupBy('item_id')
            ->orderByDesc('clicks')
            ->limit(5)
            ->get();

        // Lấy thông tin chi tiết sản phẩm
        $productIds = $topProducts->pluck('item_id')->toArray();
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $topProductsList = $topProducts->map(function($item) use ($products) {
            return [
                'product' => $products->get($item->item_id),
                'clicks' => $item->clicks
            ];
        })->filter(function($item) {
            return $item['product'] !== null;
        });

        // Lấy 10 bình luận bài viết gần đây nhất từ MongoDB (MongoComment)
        $recentComments = collect();
        $mongoCommentsUnavailable = false;

        try {
            $mongoPage = app(MongoComment::class)->page([], 1, 10);
            $items = $mongoPage['items'] ?? [];
            $userIds = collect($items)->pluck('user_id')->filter()->unique()->all();
            $postIds = collect($items)->pluck('post_id')->filter()->unique()->all();

            $users = $userIds === [] ? collect() : User::whereIn('id', $userIds)->get()->keyBy('id');
            $articles = $postIds === [] ? collect() : Article::whereIn('id', $postIds)->get()->keyBy('id');

            $recentComments = collect($items)->map(function (array $comment) use ($users, $articles) {
                $user = $users->get($comment['user_id'] ?? null);
                $article = $articles->get($comment['post_id'] ?? null);
                $createdAt = $comment['created_at'] ?? null;

                return [
                    'content' => (string) ($comment['content'] ?? ''),
                    'user_name' => $user ? $user->name : 'Người dùng #'.($comment['user_id'] ?? '?'),
                    'user_email' => $user ? $user->email : '',
                    'item_type' => 'article',
                    'item_name' => $article ? $article->title : 'Bài viết (Đã xóa)',
                    'created_at' => $createdAt instanceof \DateTimeInterface
                        ? Carbon::instance($createdAt)
                        : ($createdAt ? Carbon::parse($createdAt) : null),
                ];
            });
        } catch (\Throwable $e) {
            $mongoCommentsUnavailable = true;
            Log::warning('Unable to load recent MongoDB comments for admin dashboard.', [
                'error' => $e->getMessage(),
            ]);
        }

        return view('Admin.admin', compact(
            'latestArticles',
            'totalVisitors',
            'totalTimeMinutes',
            'totalClicks',
            'clickStats',
            'weekStats',
            'threeDayStats',
            'topProductsList',
            'recentComments',
            'mongoCommentsUnavailable'
        ));
    }

    public function content()
    {
        $pageKeys = ['home', 'occasions', 'site'];
        $pages = collect(config('page_content.pages'))->only($pageKeys)->toArray();
        $pageContents = [];

        foreach ($pageKeys as $pageKey) {
            $pageContents[$pageKey] = PageContent::valuesForPage($pageKey);
        }

        return view('Admin.content', compact('pages', 'pageContents'));
    }

    public function approveArticle(Article $article, ArticleProductTrackingService $tracking)
    {
        DB::transaction(function () use ($article, $tracking) {
            $article->update([
                'approval_status' => 'approved',
                'status' => 1
            ]);
            $tracking->reconcileProducts($article->products()->pluck('products.id')->all());
        });

        return redirect()->back()->with('success', 'Bài viết đã được duyệt.');
    }

    public function rejectArticle(Article $article, ArticleProductTrackingService $tracking)
    {
        DB::transaction(function () use ($article, $tracking) {
            $article->update([
                'approval_status' => 'rejected',
                'status' => 0,
            ]);
            $tracking->reconcileProducts($article->products()->pluck('products.id')->all());
        });

        return redirect()->back()->with('success', 'Bài viết đã bị từ chối.');
    }

    public function approveProduct(Product $product)
    {
        $product->update([
            'approval_status' => 'approved',
            'status' => 1
        ]);

        return redirect()->back()->with('success', 'Sản phẩm đã được duyệt.');
    }

    public function rejectProduct(Product $product)
    {
        $product->update([
            'approval_status' => 'rejected',
            'status' => 0,
        ]);

        return redirect()->back()->with('success', 'Sản phẩm đã bị từ chối.');
    }
}

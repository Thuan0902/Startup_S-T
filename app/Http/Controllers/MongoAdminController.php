<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Mongo\MongoComment;
use App\Models\Mongo\Review;
use App\Models\Mongo\UserActivity;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

class MongoAdminController extends Controller
{
    public function reviews(Review $reviews)
    {
        $page = $reviews->page([], max(1, (int) request()->query('page', 1)));
        $statistics = $reviews->overallStatistics();
        $userIds = collect($page['items'])->pluck('user_id')->unique()->all();
        $productIds = collect($page['items'])->pluck('product_id')->unique()->all();
        $users = $userIds === [] ? collect() : User::whereIn('id', $userIds)->get()->keyBy('id');
        $products = $productIds === [] ? collect() : Product::whereIn('id', $productIds)->get()->keyBy('id');

        return view('Admin.mongodb.reviews', compact('page', 'statistics', 'users', 'products'));
    }

    public function comments(MongoComment $comments, Review $reviews)
    {
        $commentItems = collect($comments->all())
            ->map(fn ($item) => array_merge($item, [
                'kind' => 'comment',
                'source_type' => 'article',
                'source_id' => (int) ($item['post_id'] ?? 0),
            ]));
        $reviewItems = collect($reviews->all())
            ->map(fn ($item) => array_merge($item, [
                'kind' => 'review',
                'source_type' => 'product',
                'source_id' => (int) ($item['product_id'] ?? 0),
            ]));
        $items = $commentItems
            ->concat($reviewItems)
            ->sortByDesc(fn ($item) => $item['created_at'] ?? null)
            ->values();

        $userIds = $items
            ->flatMap(fn ($item) => [
                (int) ($item['user_id'] ?? 0),
                (int) ($item['reply_to_user_id'] ?? 0),
            ])
            ->filter()
            ->unique()
            ->all();
        $postIds = $commentItems->pluck('source_id')->filter()->unique()->all();
        $productIds = $reviewItems->pluck('source_id')->filter()->unique()->all();
        $users = $userIds === [] ? collect() : User::whereIn('id', $userIds)->get()->keyBy('id');
        $articles = $postIds === [] ? collect() : Article::whereIn('id', $postIds)->get()->keyBy('id');
        $products = $productIds === [] ? collect() : Product::whereIn('id', $productIds)->get()->keyBy('id');

        return view('Admin.mongodb.comments', [
            'items' => $items,
            'users' => $users,
            'articles' => $articles,
            'products' => $products,
        ]);
    }

    public function activities(Request $request, UserActivity $activities)
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $filter = isset($validated['user_id']) ? ['user_id' => (int) $validated['user_id']] : [];
        $page = $activities->page($filter, max(1, (int) $request->query('page', 1)));
        $statistics = $activities->statistics($filter);
        $userIds = collect($page['items'])->pluck('user_id')->unique()->all();
        $users = $userIds === [] ? collect() : User::whereIn('id', $userIds)->get()->keyBy('id');

        return view('Admin.mongodb.activities', compact('page', 'statistics', 'users', 'validated'));
    }
}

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

    public function comments(MongoComment $comments)
    {
        $page = $comments->page([], max(1, (int) request()->query('page', 1)));
        $userIds = collect($page['items'])->pluck('user_id')->unique()->all();
        $postIds = collect($page['items'])->pluck('post_id')->unique()->all();
        $users = $userIds === [] ? collect() : User::whereIn('id', $userIds)->get()->keyBy('id');
        $articles = $postIds === [] ? collect() : Article::whereIn('id', $postIds)->get()->keyBy('id');

        return view('Admin.mongodb.comments', compact('page', 'users', 'articles'));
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

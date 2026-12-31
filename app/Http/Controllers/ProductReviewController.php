<?php

namespace App\Http\Controllers;

use App\Models\Mongo\Review;
use App\Models\Mongo\UserActivity;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function show(Product $product, Review $reviews, UserActivity $activities)
    {
        $this->ensurePublished($product);
        $product->load(['category', 'occasion', 'marketplaceOffers']);

        if (auth()->check()) {
            $activities->record((int) auth()->id(), 'product_view', (int) $product->id);
        }

        $reviewPage = $reviews->forProduct(
            (int) $product->id,
            max(1, (int) request()->query('page', 1))
        );
        $stats = $reviews->averageForProduct((int) $product->id);
        $userIds = collect($reviewPage['items'])->pluck('user_id')->unique()->all();
        $reviewAuthors = $userIds === []
            ? collect()
            : User::whereIn('id', $userIds)->get()->keyBy('id');

        return view('product.show', compact('product', 'reviewPage', 'reviewAuthors', 'stats'));
    }

    public function store(Request $request, Product $product, Review $reviews)
    {
        $this->ensurePublished($product);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $reviews->insert([
            'product_id' => (int) $product->id,
            'user_id' => (int) $request->user()->id,
            'rating' => (int) $validated['rating'],
            'content' => $validated['content'],
        ]);

        return redirect()->route('product.show', $product)->with('success', 'Đánh giá đã được gửi.');
    }

    public function update(Request $request, string $reviewId, Review $reviews)
    {
        $review = $reviews->findById($reviewId);
        abort_if($review === null, 404);
        $this->authorizeDocument($review);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        abort_unless($reviews->updateById($reviewId, [
            'rating' => (int) $validated['rating'],
            'content' => $validated['content'],
        ]), 404);

        return back()->with('success', 'Đánh giá đã được cập nhật.');
    }

    public function destroy(string $reviewId, Review $reviews)
    {
        $review = $reviews->findById($reviewId);
        abort_if($review === null, 404);
        $this->authorizeDocument($review);
        abort_unless($reviews->deleteById($reviewId), 404);

        return back()->with('success', 'Đánh giá đã được xóa.');
    }

    private function ensurePublished(Product $product): void
    {
        abort_unless($product->status && $product->approval_status === 'approved', 404);
    }

    private function authorizeDocument(array $document): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && ($user->isAdmin() || (int) $document['user_id'] === (int) $user->id),
            403
        );
    }
}

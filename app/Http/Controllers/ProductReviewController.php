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
        $userIds = collect($reviewPage['items'])
            ->flatMap(fn ($review) => [
                (int) $review['user_id'],
                (int) ($review['reply_to_user_id'] ?? 0),
            ])
            ->filter()
            ->unique()
            ->all();
        $reviewAuthors = $userIds === []
            ? collect()
            : User::whereIn('id', $userIds)->get()->keyBy('id');

        return view('product.show', compact('product', 'reviewPage', 'reviewAuthors', 'stats'));
    }

    public function store(Request $request, Product $product, Review $reviews)
    {
        $this->ensurePublished($product);

        $validated = $request->validate([
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'content' => ['required', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'string', 'size:24'],
        ]);

        $fields = [
            'product_id' => (int) $product->id,
            'user_id' => (int) $request->user()->id,
            'content' => $validated['content'],
        ];

        if (! empty($validated['parent_id'])) {
            $parent = $reviews->findById($validated['parent_id']);
            abort_if($parent === null, 404);
            abort_unless((int) $parent['product_id'] === (int) $product->id, 404);
            $fields['parent_id'] = $validated['parent_id'];
            $fields['reply_to_user_id'] = (int) $parent['user_id'];
        } else {
            abort_unless(isset($validated['rating']), 422);
            $fields['rating'] = (int) $validated['rating'];
        }

        $reviews->insert($fields);

        return redirect()->route('product.show', $product)->with('success', 'Đánh giá đã được gửi.');
    }

    public function update(Request $request, string $reviewId, Review $reviews)
    {
        $review = $reviews->findById($reviewId);
        abort_if($review === null, 404);
        $this->authorizeOwner($review);

        $validated = $request->validate([
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'content' => ['required', 'string', 'max:2000'],
        ]);

        $fields = ['content' => $validated['content']];
        if (empty($review['parent_id']) && isset($validated['rating'])) {
            $fields['rating'] = (int) $validated['rating'];
        }

        abort_unless($reviews->updateById($reviewId, $fields), 404);

        return back()->with('success', 'Đánh giá đã được cập nhật.');
    }

    public function destroy(string $reviewId, Review $reviews)
    {
        $review = $reviews->findById($reviewId);
        abort_if($review === null, 404);
        $this->authorizeDelete($review);
        abort_unless($reviews->deleteTree($reviewId), 404);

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

    private function authorizeOwner(array $document): void
    {
        $user = auth()->user();
        abort_unless(
            $user !== null && (int) $document['user_id'] === (int) $user->id,
            403
        );
    }

    private function authorizeDelete(array $document): void
    {
        $this->authorizeDocument($document);
    }
}

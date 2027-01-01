@php
    $author = $reviewAuthors->get((int) $review['user_id']);
    $replyToAuthor = $reviewAuthors->get((int) ($review['reply_to_user_id'] ?? 0));
    $replies = $repliesByReview->get((string) $review['_id'], collect());
@endphp

<article class="card border-0 shadow-sm" style="{{ ($depth ?? 0) > 0 ? 'margin-left:52px;' : '' }}">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                <span class="comment-avatar">
                    @if ($author?->avatar_url)
                        <img src="{{ $author->avatar_url }}" alt="{{ $author->name }}">
                    @else
                        {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($author?->name ?? 'N', 0, 1)) }}
                    @endif
                </span>
                <div>
                    <strong>{{ $author?->name ?? 'Người dùng #'.$review['user_id'] }}</strong>
                    @if ($replyToAuthor)
                        <div class="small text-muted">Trả lời {{ $replyToAuthor->name }}</div>
                    @endif
                </div>
            </div>
            <span class="text-muted small">{{ $review['created_at']?->format('d/m/Y H:i') }}</span>
        </div>

        @if (isset($review['rating']))
            <div class="my-2 fw-semibold">{{ $review['rating'] }}/5</div>
        @endif
        <p class="mb-3">{{ $review['content'] }}</p>

        @auth
            <details class="mb-2">
                <summary class="small text-primary">Trả lời</summary>
                <form method="POST" action="{{ route('mongo.reviews.store', request()->route('product')) }}" class="mt-2">
                    @csrf
                    <input type="hidden" name="parent_id" value="{{ $review['_id'] }}">
                    <textarea name="content" class="form-control mb-2" rows="2" maxlength="2000" required placeholder="Nhập câu trả lời..."></textarea>
                    <button type="submit" class="btn btn-sm btn-primary">Gửi trả lời</button>
                </form>
            </details>
        @else
            <a href="{{ route('login') }}" class="small text-primary">Đăng nhập để trả lời</a>
        @endauth

        @auth
            @if ((int) auth()->id() === (int) $review['user_id'])
                <details>
                    <summary class="small text-primary">Sửa đánh giá</summary>
                    <form method="POST" action="{{ route('mongo.reviews.update', $review['_id']) }}" class="mt-3">
                        @csrf
                        @method('PUT')
                        @if (isset($review['rating']))
                            <select name="rating" class="form-select mb-2" required>
                                @for ($rating = 5; $rating >= 1; $rating--)
                                    <option value="{{ $rating }}" {{ (int) $review['rating'] === $rating ? 'selected' : '' }}>
                                        {{ $rating }}/5
                                    </option>
                                @endfor
                            </select>
                        @endif
                        <textarea name="content" class="form-control mb-2" rows="2" maxlength="2000" required>{{ $review['content'] }}</textarea>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Lưu</button>
                    </form>
                </details>
            @endif
            @if (auth()->user()->isAdmin() || (int) auth()->id() === (int) $review['user_id'])
                <form method="POST" action="{{ route('mongo.reviews.destroy', $review['_id']) }}" class="mt-2" onsubmit="return confirm('Xóa đánh giá này và các câu trả lời?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                </form>
            @endif
        @endauth
    </div>

    @foreach ($replies as $reply)
        @include('partials.mongo-review-item', [
            'review' => $reply,
            'reviewAuthors' => $reviewAuthors,
            'repliesByReview' => $repliesByReview,
            'depth' => ($depth ?? 0) + 1,
        ])
    @endforeach
</article>

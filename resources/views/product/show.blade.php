@extends('welcome')

@section('content')
<style>
    .comment-avatar {
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        overflow: hidden;
        border-radius: 50%;
        background: #f7e9e9;
        color: #b4232d;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        text-transform: uppercase;
    }

    .product-detail-actions > * {
        min-width: 0 !important;
    }

    .comment-avatar img {
        width: 100% !important;
        height: 100%;
        object-fit: cover;
        display: block !important;
    }

    .product-back-button {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 16px;
        border: 1px solid #dc3545;
        border-radius: 999px;
        background: #fff;
        color: #b4232d;
        font-weight: 700;
        text-decoration: none;
        transition: background .2s ease, color .2s ease, transform .2s ease;
    }

    .product-back-button:hover {
        background: #dc3545;
        color: #fff;
        transform: translateX(-2px);
    }

    .product-comparison {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important;
        gap: 16px;
        margin: 20px 0;
    }

    .product-comparison-column {
        padding: 18px;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #fff;
    }

    .product-comparison-column.advantages {
        border-top: 4px solid #10b981;
    }

    .product-comparison-column.disadvantages {
        border-top: 4px solid #dc3545;
    }

    .product-comparison-column h2 {
        margin: 0 0 10px;
        font-size: 1.05rem;
        font-weight: 800;
    }

    .product-comparison-column p {
        margin: 0;
        color: #4b5563;
        line-height: 1.65;
        white-space: pre-line;
    }

    .product-detail-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 12px;
        margin-top: 18px;
    }

    .product-detail-actions > .btn,
    .product-detail-actions > form,
    .product-detail-actions > form .btn {
        width: 100% !important;
        min-height: 44px !important;
        height: 44px !important;
        margin: 0;
        justify-self: stretch !important;
        align-self: stretch !important;
        box-sizing: border-box !important;
    }

    .product-detail-actions > form {
        display: block !important;
    }

    .product-detail-actions > form .btn {
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
    }

    @media (max-width: 767px) {
        .product-comparison,
        .product-detail-actions {
            grid-template-columns: 1fr;
        }
    }
</style>
<section class="container py-5" style="margin-top: -2%;">
    <div class="mb-4">
        <a href="{{ route('team') }}" class="product-back-button">&larr; Quay lại danh sách sản phẩm</a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card border-0 shadow-sm mb-5">
        <div class="row g-0">
            <div class="col-md-5">
                <img
                    src="{{ $product->image ? asset('storage/'.$product->image) : asset('assets/img/img_h_2.jpg') }}"
                    alt="{{ $product->name }}"
                    class="w-100 h-100 rounded-start"
                    style="min-height: 300px; object-fit: cover;"
                >
            </div>
            <div class="col-md-7">
                <div class="card-body p-4 p-lg-5">
                    <div class="text-muted small mb-2">
                        {{ $product->category?->name ?? 'Sản phẩm' }}
                        @if ($product->occasion)
                            · {{ $product->occasion->name }}
                        @endif
                    </div>
                    <h1 class="h2">{{ $product->name }}</h1>
                    <p class="text-muted">{{ $product->description }}</p>
                    <div class="product-comparison">
                        <div class="product-comparison-column advantages">
                            <h2>Ưu điểm</h2>
                            <p>{{ $product->advantages ?: 'Chưa có thông tin ưu điểm.' }}</p>
                        </div>
                        <div class="product-comparison-column disadvantages">
                            <h2>Nhược điểm / Điểm cần lưu ý</h2>
                            <p>{{ $product->disadvantages ?: 'Chưa có thông tin nhược điểm.' }}</p>
                        </div>
                    </div>
                    <p class="h5 mb-3">
                        {{ $product->price !== null ? number_format((float) $product->price, 0, ',', '.') . ' đ' : 'Liên hệ' }}
                    </p>
                    <div class="product-detail-actions">
                        @if ($product->display_affiliate_url)
                            <a
                                href="{{ $product->display_affiliate_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn-primary"
                            >Xem giá và mua sản phẩm</a>
                        @else
                            <button type="button" class="btn btn-primary" disabled>Chưa có link mua hàng</button>
                        @endif
                        @include('partials.favorite-button', ['favoriteType' => 'product', 'favoriteItem' => $product])
                    </div>
                    <div class="mt-4">
                        <span class="fw-semibold">{{ number_format($stats['average'], 1) }}/5</span>
                        <span class="text-muted">({{ $stats['count'] }} đánh giá)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section id="reviews" class="mb-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h3 mb-0">Đánh giá sản phẩm</h2>
        </div>

        @auth
            <form method="POST" action="{{ route('mongo.reviews.store', $product) }}" class="card card-body mb-4">
                @csrf
                <label for="review-rating" class="form-label">Điểm đánh giá</label>
                <select id="review-rating" name="rating" class="form-select mb-3" required>
                    @for ($rating = 5; $rating >= 1; $rating--)
                        <option value="{{ $rating }}" {{ (string) old('rating', '5') === (string) $rating ? 'selected' : '' }}>
                            {{ $rating }}/5
                        </option>
                    @endfor
                </select>
                <label for="review-content" class="form-label">Nội dung</label>
                <textarea id="review-content" name="content" class="form-control mb-3" rows="3" maxlength="2000" required>{{ old('content') }}</textarea>
                <div><button type="submit" class="btn btn-primary">Gửi đánh giá</button></div>
            </form>
        @else
            <div class="alert alert-light border">
                <a href="{{ route('login') }}">Đăng nhập</a> để gửi đánh giá.
            </div>
        @endauth

        <div class="d-flex flex-column gap-3">
            @php
                $reviews = collect($reviewPage['items']);
                $topLevelReviews = $reviews->filter(fn ($review) => empty($review['parent_id']))->values();
                $repliesByReview = $reviews->filter(fn ($review) => ! empty($review['parent_id']))->groupBy('parent_id');
            @endphp
            @forelse ($topLevelReviews as $review)
                @include('partials.mongo-review-item', [
                    'review' => $review,
                    'reviewAuthors' => $reviewAuthors,
                    'repliesByReview' => $repliesByReview,
                    'depth' => 0,
                ])
            @empty
                <p class="text-muted">Chưa có đánh giá nào cho sản phẩm này.</p>
            @endforelse
        </div>

        @php $lastPage = (int) ceil($reviewPage['total'] / $reviewPage['per_page']); @endphp
        @if ($lastPage > 1)
            <nav class="d-flex justify-content-between mt-4" aria-label="Phân trang đánh giá">
                @if ($reviewPage['page'] > 1)
                    <a class="btn btn-outline-secondary" href="{{ route('product.show', ['product' => $product, 'page' => $reviewPage['page'] - 1]) }}">Đánh giá mới hơn</a>
                @else
                    <span></span>
                @endif
                @if ($reviewPage['page'] < $lastPage)
                    <a class="btn btn-outline-secondary" href="{{ route('product.show', ['product' => $product, 'page' => $reviewPage['page'] + 1]) }}">Đánh giá cũ hơn</a>
                @endif
            </nav>
        @endif
    </section>
</section>
@endsection

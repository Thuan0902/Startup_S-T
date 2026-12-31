@extends('welcome')

@section('content')
<section class="container py-5" style="margin-top: -2%;">
    <div class="mb-4">
        <a href="{{ route('team') }}" class="text-decoration-none">&larr; Quay lại danh sách sản phẩm</a>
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
                    @if ($product->advantages)
                        <p><strong>Ưu điểm:</strong> {{ $product->advantages }}</p>
                    @endif
                    @if ($product->disadvantages)
                        <p><strong>Điểm cần lưu ý:</strong> {{ $product->disadvantages }}</p>
                    @endif
                    <p class="h5 mb-3">
                        {{ $product->price !== null ? number_format((float) $product->price, 0, ',', '.') . ' đ' : 'Liên hệ' }}
                    </p>
                    @if ($product->display_affiliate_url)
                        <a
                            href="{{ $product->display_affiliate_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn btn-primary"
                        >Xem giá và mua sản phẩm</a>
                    @endif
                    @include('partials.favorite-button', ['favoriteType' => 'product', 'favoriteItem' => $product])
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
            @forelse ($reviewPage['items'] as $review)
                @php $author = $reviewAuthors->get((int) $review['user_id']); @endphp
                <article class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between flex-wrap gap-2">
                            <strong>{{ $author?->name ?? 'Người dùng #'.$review['user_id'] }}</strong>
                            <span class="text-muted small">
                                {{ $review['created_at']?->format('d/m/Y H:i') }}
                            </span>
                        </div>
                        <div class="my-2 fw-semibold">{{ $review['rating'] }}/5</div>
                        <p class="mb-3">{{ $review['content'] }}</p>

                        @auth
                            @if (auth()->user()->isAdmin() || (int) auth()->id() === (int) $review['user_id'])
                                <details>
                                    <summary class="small text-primary">Sửa đánh giá</summary>
                                    <form method="POST" action="{{ route('mongo.reviews.update', $review['_id']) }}" class="mt-3">
                                        @csrf
                                        @method('PUT')
                                        <select name="rating" class="form-select mb-2" required>
                                            @for ($rating = 5; $rating >= 1; $rating--)
                                                <option value="{{ $rating }}" {{ (int) $review['rating'] === $rating ? 'selected' : '' }}>
                                                    {{ $rating }}/5
                                                </option>
                                            @endfor
                                        </select>
                                        <textarea name="content" class="form-control mb-2" rows="2" maxlength="2000" required>{{ $review['content'] }}</textarea>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Lưu</button>
                                    </form>
                                    <form method="POST" action="{{ route('mongo.reviews.destroy', $review['_id']) }}" class="mt-2" onsubmit="return confirm('Xóa đánh giá này?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                    </form>
                                </details>
                            @endif
                        @endauth
                    </div>
                </article>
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

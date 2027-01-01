@extends('welcome')

@section('content')
<section class="container py-5" style="margin-top: -2%;">

    @php
    $heroImage = $article->images->first() ? asset('storage/' . $article->images->first()->image_path) : asset('assets/img/img_h_2.jpg');
    $secondaryImage = $article->images->get(1) ? asset('storage/' . $article->images->get(1)->image_path) : $heroImage;
    $guideItems = [
    'Sparkle for New Year\'s Eve',
    'Festive Christmas Party Looks',
    'Chic Cocktail Dress Edit',
    'Formal Black-Tie Gown Elegance',
    'Cozy Yet Polished Sweater Dresses',
    'Winter Whites and Metallics',
    'Flattering Fits for Every Body',
    'Little Black Dress Classics',
    ];
    $pickTags = ['BEST OVERALL', 'BEST VALUE', 'BEST BLACK-TIE GOWN', 'BEST SPARKLY MINI'];
    $pickPrices = ['$264.00', '$89.99', '$398.00', '$234.00'];
    @endphp

    <div class="position-relative rounded-4 overflow-hidden shadow-lg mb-5 article-hero" style="height:500px;">
        <img src="{{ $heroImage }}" alt="{{ $article->title }}" class="img-fluid w-100" style="height:100%; object-fit:cover; display:block;">
        <div class="position-absolute top-0 start-0 w-100 h-100 d-flex flex-column justify-content-end p-4" style="background:linear-gradient(180deg, rgba(31,41,55,0) 0%, rgba(31,41,55,0.65) 45%, rgba(31,41,55,0.96) 100%);">
            <div class="text-white-50 text-uppercase small mb-2">
                {{ $article->occasion?->name ?? 'DỊP LỄ' }} · {{ $article->category?->name ?? 'DANH MỤC' }}
            </div>
            <h1 class="display-6 fw-bold text-white mb-4">{{ $article->title }}</h1>
            @include('partials.favorite-button', ['favoriteType' => 'article', 'favoriteItem' => $article])
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                @include('partials.article-author', ['article' => $article])
                <div class="small text-white-50">Ngày đăng {{ optional($article->created_at)->format('d/m/Y') }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body">
                    <p class="lead mb-4">{{ $article->description ?? 'Đọc tiếp để khám phá những gợi ý phong cách hot nhất và cách phối trang phục phù hợp cho những dịp lễ hội sắp tới.' }}</p>

                    <div class="card border-0 shadow-sm p-4 mb-4">
                        <h2 class="h4 mb-3">Tổng quan: Những lựa chọn hàng đầu của chúng tôi</h2>
                        <div class="list-group list-group-flush">
                            @foreach($topProducts as $product)
                            @php
                            $productImage = $product->image ? asset('storage/' . $product->image) : asset('assets/img/img_h_2.jpg');
                            @endphp
                            <div class="list-group-item border-0 p-0 mb-3 bg-transparent">
                                <div class="d-flex gap-3 align-items-start">
                                    <img src="{{ $productImage }}" alt="{{ $product->name }}" class="rounded-4" style="width:96px; height:96px; object-fit:cover;">
                                    <div class="flex-grow-1">
                                        <h3 class="h6 mb-1">{{ \Illuminate\Support\Str::limit($product->name, 60) }}</h3>
                                        <p class="text-muted mb-2">{{ \Illuminate\Support\Str::limit($product->description, 80) }}</p>
                                        @include('partials.marketplace-offers', ['product' => $product])
                                        <div class="fw-semibold text-dark" style="font-size: 1rem; font-family: monospace;">
                                            @if ($product->price !== null)
                                                {{ number_format((float) $product->price, 0, ',', '.') . ' đ' }}
                                            @elseif ($product->marketplaceOffers->contains('tracking_status', 'waiting_for_source'))
                                                Đang chờ nguồn giá chính thức
                                            @else
                                                Chưa có giá
                                            @endif
                                        </div>
                                        @php
                                            $productOffer = $product->marketplaceOffers->firstWhere('marketplace', 'tiktok');
                                        @endphp
                                        @if ($productOffer?->last_synced_at)
                                            <div class="small text-muted">Cập nhật giá: {{ $productOffer->last_synced_at->format('d/m/Y H:i') }}</div>
                                        @endif
                                        @if ($productOffer?->product_url)
                                            <a href="{{ $productOffer->affiliate_url ?: $productOffer->product_url }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success mt-2">Xem trên TikTok Shop</a>
                                        @endif
                                        @if (!empty($priceHistories[$product->id]))
                                            <details class="small mt-2">
                                                <summary>Lịch sử giá</summary>
                                                <ul class="mb-0">
                                                    @foreach ($priceHistories[$product->id] as $history)
                                                        <li>
                                                            {{ number_format((float) ($history['new_price'] ?? 0), 0, ',', '.') }}đ
                                                            · {{ isset($history['recorded_at']) ? $history['recorded_at']->format('d/m/Y H:i') : '' }}
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </details>
                                        @endif
                                        @if ($product->status && $product->approval_status === 'approved')
                                            <a href="{{ route('product.show', $product) }}" class="btn btn-sm btn-outline-primary mt-2">Đọc đánh giá</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            
                            @endforeach
                        </div>
                    </div>

                    <div class="mt-4">
                        <h2 class="h4 mb-3">Ưu điểm & nhược điểm của sản phẩm trong bài viết</h2>
                        @forelse ($topProducts as $product)
                            <div class="card border-0 shadow-sm mb-3 p-3">
                                <h3 class="h6 mb-3">{{ $product->name }}</h3>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="h-100 p-3 rounded-3" style="border: 2px solid #10b981; background:#f0fdf4;">
                                            <div class="mb-2 fw-bold text-success">Ưu điểm</div>
                                            <p class="mb-0" style="white-space: pre-line;">{{ $product->advantages ?: 'Chưa có thông tin ưu điểm.' }}</p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="h-100 p-3 rounded-3" style="border: 2px solid #dc3545; background:#fff5f5;">
                                            <div class="mb-2 fw-bold text-danger">Nhược điểm / Điểm cần lưu ý</div>
                                            <p class="mb-0" style="white-space: pre-line;">{{ $product->disadvantages ?: 'Chưa có thông tin nhược điểm.' }}</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="alert alert-light border">Bài viết chưa gắn sản phẩm nào.</div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm p-4 h-100">
                <h5 class="fw-bold mb-3">{{ $pageContent['related_title'] ?? 'Bài viết liên quan' }}</h5>
                <div class="d-flex flex-column gap-3">
                    @forelse($relatedArticles as $related)
                    @php
                    $relatedThumb = $related->images->first() ? asset('storage/' . $related->images->first()->image_path) : asset('assets/img/img_h_4.jpg');
                    @endphp
                    <a href="{{ route('article.show', $related) }}" class="d-flex align-items-start text-decoration-none text-dark gap-3">
                        <img src="{{ $relatedThumb }}" alt="{{ $related->title }}" class="rounded-4" style="width:84px; height:84px; object-fit:cover;">
                        <div>
                            <div class="small text-muted mb-1">{{ $related->category?->name ?? 'Danh mục khác' }}</div>
                            <div class="fw-semibold">{{ \Illuminate\Support\Str::limit($related->title, 68) }}</div>
                            <div class="text-muted small">{{ optional($related->created_at)->format('M d, Y') }}</div>
                        </div>
                    </a>
                    @empty
                    <p class="mb-0 text-muted">Không tìm thấy bài viết cùng danh mục.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</section>

<section id="comments" class="container pb-5">
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
            <h2 class="h3 mb-3">Bình luận bài viết</h2>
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

            @auth
                <form method="POST" action="{{ route('mongo.comments.store', $article) }}" class="mb-4">
                    @csrf
                    <label for="comment-content" class="form-label">Nội dung bình luận</label>
                    <textarea id="comment-content" name="content" class="form-control mb-2" rows="3" maxlength="2000" required>{{ old('content') }}</textarea>
                    <button type="submit" class="btn btn-primary">Gửi bình luận</button>
                </form>
            @else
                <p><a href="{{ route('login') }}">Đăng nhập</a> để bình luận.</p>
            @endauth

            <div
                id="mongo-comments-list"
                data-comments-url="{{ route('mongo.comments.index', $article) }}"
                aria-live="polite"
            >
                <p class="text-muted">Đang tải bình luận...</p>
            </div>
        </div>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const comments = document.getElementById('mongo-comments-list');

        if (!comments) {
            return;
        }

        fetch(comments.dataset.commentsUrl, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Comments could not be loaded.');
                }

                return response.text();
            })
            .then(function (markup) {
                comments.innerHTML = markup;
            })
            .catch(function () {
                comments.innerHTML = '<div class="alert alert-warning mb-0">Không tải được bình luận lúc này. Vui lòng thử lại sau.</div>';
            });
    });
</script>
@endsection

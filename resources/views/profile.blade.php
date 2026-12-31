@extends('welcome')

@section('content')
<style>
    .profile-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-top: 16px;
    }

    .profile-actions > .btn,
    .profile-actions > form .btn,
    .profile-actions > details > summary {
        display: inline-flex;
        width: 100%;
        min-height: 44px;
        align-items: center;
        justify-content: center;
        margin: 0;
        text-align: center;
    }

    .profile-actions > form {
        margin: 0;
    }

    .profile-actions > details {
        grid-column: 1 / -1;
    }

    .profile-actions > .profile-plan-summary {
        grid-column: 1 / -1;
    }

    .profile-actions > details > summary {
        cursor: pointer;
        list-style: none;
    }

    .profile-actions > details > summary::-webkit-details-marker {
        display: none;
    }

    .profile-share-url {
        overflow-wrap: anywhere;
    }

    @media (max-width: 420px) {
        .profile-actions {
            grid-template-columns: 1fr;
        }

        .profile-actions > details {
            grid-column: auto;
        }
    }
</style>
<section class="container py-5">
    <h1 class="mb-4">{{ $pageContent['title'] ?? 'Danh sách mong muốn' }}</h1>
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <div class="row">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body text-center">
                    <div class="mb-3">
                        @if($user->avatar_url)
                            <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="rounded-circle" style="width: 120px; height: 120px; object-fit: cover;">
                        @else
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 120px; height: 120px; font-size: 3rem;">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                    </div>
                    <h4 class="mb-1">{{ $user->name }}</h4>
                    @if($isOwner)
                        <p class="text-muted mb-3">{{ $user->email }}</p>
                    @endif

                    @if($user->isAdmin())
                        <span class="badge bg-dark mb-3">Quản trị viên</span>
                    @elseif($user->isContentCreator())
                        <span class="badge bg-success mb-3">Sáng tạo nội dung</span>
                    @elseif($postingSummary && $postingSummary['subscription'])
                        <span class="badge bg-primary mb-3">{{ $postingSummary['plan']->name }}</span>
                    @else
                        <span class="badge bg-secondary mb-3">Free</span>
                    @endif

                    @if($user->bio)
                        <p class="text-muted small">{{ $user->bio }}</p>
                    @endif

                    @if($isOwner)
                        <div class="profile-actions">
                            @if($postingSummary && $postingSummary['is_admin'])
                                <p class="profile-plan-summary small text-muted mb-2">Quản trị viên được đăng bài không giới hạn.</p>
                            @endif
                            @if($postingSummary && $postingSummary['subscription'])
                                <p class="profile-plan-summary small text-muted mb-2">
                                    Gói {{ $postingSummary['plan']->name }}:
                                    @if($postingSummary['unlimited'])
                                        không giới hạn bài đăng
                                    @else
                                        còn {{ $postingSummary['remaining_posts'] }}/{{ $postingSummary['post_limit'] }} lượt
                                    @endif
                                </p>
                            @endif
                            @if($postingSummary && $postingSummary['can_publish'])
                                <a href="{{ route('user.create-article') }}" class="btn btn-primary">Tạo bài viết</a>
                            @else
                                <a href="{{ route('plans.index') }}" class="btn btn-warning">Chọn gói đăng bài</a>
                            @endif
                            @if($postingSummary && $postingSummary['can_create_product'])
                                <a href="{{ route('user.create-product') }}" class="btn btn-success">Tạo sản phẩm</a>
                            @endif
                            <form method="POST" action="{{ route('favorites.share') }}">
                                @csrf
                                <button type="submit" class="btn btn-outline-primary">
                                    {{ $favoriteShareUrl ? 'Lấy liên kết chia sẻ' : 'Tạo liên kết chia sẻ' }}
                                </button>
                            </form>
                            <details>
                                <summary class="btn btn-outline-secondary">Chỉnh sửa hồ sơ</summary>
                            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-3">
                                @csrf
                                @method('PUT')
                                <div class="mb-3">
                                    <label for="profile-name" class="form-label">Tên hiển thị</label>
                                    <input id="profile-name" name="name" class="form-control" value="{{ old('name', $user->name) }}" maxlength="255" required>
                                </div>
                                <div class="mb-3">
                                    <label for="profile-bio" class="form-label">Giới thiệu</label>
                                    <textarea id="profile-bio" name="bio" class="form-control" rows="3" maxlength="1000">{{ old('bio', $user->bio) }}</textarea>
                                </div>
                                <div class="mb-3">
                                    <label for="profile-avatar" class="form-label">Ảnh đại diện</label>
                                    <input id="profile-avatar" name="avatar" type="file" class="form-control" accept="image/*">
                                    <div class="form-text">Chọn ảnh mới, tối đa 2 MB. Tên này và ảnh sẽ xuất hiện cùng bài viết của bạn.</div>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Lưu hồ sơ</button>
                            </form>
                            </details>
                        </div>
                        @if($favoriteShareUrl)
                            <div class="profile-share-url small text-muted mt-2">
                                Liên kết chia sẻ danh sách yêu thích:
                                <a href="{{ $favoriteShareUrl }}">{{ $favoriteShareUrl }}</a>
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0">{{ $isOwner ? 'Bài viết của bạn' : 'Bài viết đã duyệt' }} ({{ $articles->total() }})</h2>
                </div>
                <div class="card-body">
                    @forelse($articles as $article)
                        <div class="d-flex mb-3 pb-3 border-bottom">
                            @php
                                $thumb = $article->images->first() ? asset('storage/' . $article->images->first()->image_path) : asset('assets/img/img_h_2.jpg');
                            @endphp
                            <img src="{{ $thumb }}" alt="{{ $article->title }}" class="rounded me-3" style="width: 80px; height: 80px; object-fit: cover;">
                            <div class="flex-grow-1">
                                <h6 class="mb-1">
                                    @if($article->status && $article->approval_status === 'approved')
                                        <a href="{{ route('article.show', $article) }}" class="text-decoration-none">{{ $article->title }}</a>
                                    @else
                                        {{ $article->title }}
                                    @endif
                                </h6>
                                <p class="text-muted small mb-1">{{ $article->description ? Str::limit($article->description, 100) : 'Không có mô tả' }}</p>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <small class="text-muted">{{ $article->created_at->format('d/m/Y') }}</small>
                                    @if($isOwner)
                                        <span class="badge {{ $article->approval_status === 'approved' && $article->status ? 'bg-success' : ($article->approval_status === 'rejected' ? 'bg-danger' : 'bg-secondary') }}">
                                            @if($article->approval_status === 'rejected')
                                                Bị từ chối
                                            @elseif($article->approval_status === 'approved')
                                                {{ $article->status ? 'Đang hiển thị' : 'Đã duyệt, đang ẩn' }}
                                            @else
                                                Chờ duyệt
                                            @endif
                                        </span>
                                        <a href="{{ route('user.articles.edit', $article) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                        <form method="POST" action="{{ route('user.articles.delete', $article) }}" onsubmit="return confirm('Bạn có chắc muốn xóa bài viết này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted">{{ $isOwner ? 'Bạn chưa tạo bài viết nào.' : 'Chưa có bài viết nào được duyệt.' }}</p>
                    @endforelse

                    {{ $articles->links() }}
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white">
                    <h2 class="h5 mb-0">{{ $isOwner ? 'Sản phẩm của bạn' : 'Sản phẩm đã duyệt' }} ({{ $products->total() }})</h2>
                </div>
                <div class="card-body">
                    @forelse($products as $product)
                        <div class="d-flex mb-3 pb-3 border-bottom">
                            @php
                                $thumb = $product->image ? asset('storage/' . $product->image) : asset('assets/img/img_h_2.jpg');
                            @endphp
                            <img src="{{ $thumb }}" alt="{{ $product->name }}" class="rounded me-3" style="width: 80px; height: 80px; object-fit: cover;">
                            <div class="flex-grow-1">
                                <h6 class="mb-1">{{ $product->name }}</h6>
                                <p class="text-muted small mb-1">{{ $product->description ? Str::limit($product->description, 100) : 'Không có mô tả' }}</p>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <small class="text-muted">{{ $product->created_at->format('d/m/Y') }}</small>
                                    @if($isOwner)
                                        <span class="badge {{ $product->approval_status === 'approved' && $product->status ? 'bg-success' : ($product->approval_status === 'rejected' ? 'bg-danger' : 'bg-secondary') }}">
                                            @if($product->approval_status === 'rejected')
                                                Bị từ chối
                                            @elseif($product->approval_status === 'approved')
                                                {{ $product->status ? 'Đang hiển thị' : 'Đã duyệt, đang ẩn' }}
                                            @else
                                                Chờ duyệt
                                            @endif
                                        </span>
                                        <a href="{{ route('user.products.edit', $product) }}" class="btn btn-sm btn-outline-primary">Sửa</a>
                                        <form method="POST" action="{{ route('user.products.delete', $product) }}" onsubmit="return confirm('Bạn có chắc muốn xóa sản phẩm này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                        </form>
                                    @endif
                                    @if($product->price !== null)
                                        <span class="fw-semibold text-primary">{{ number_format($product->price, 0, ',', '.') }} đ</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted">{{ $isOwner ? 'Bạn chưa tạo sản phẩm nào.' : 'Chưa có sản phẩm nào được duyệt.' }}</p>
                    @endforelse

                    {{ $products->links() }}
                </div>
            </div>
        </div>
    </div>

    @if($favorites)
        <div class="card border-0 shadow-sm mt-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">Danh sách yêu thích ({{ $favorites->total() }})</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @forelse($favorites as $favorite)
                        @php
                            $item = $favorite->favoriteable;
                            if ($item instanceof \App\Models\Product) {
                                $title = $item->name;
                                $url = route('product.show', $item);
                                $typeLabel = 'Sản phẩm';
                            } elseif ($item instanceof \App\Models\Article) {
                                $title = $item->title;
                                $url = route('article.show', $item);
                                $typeLabel = 'Bài viết';
                            } else {
                                $title = $item->name;
                                $url = route('occasions', ['occasion' => $item->id]);
                                $typeLabel = 'Dịp';
                            }
                        @endphp
                        <div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center gap-3 border rounded p-3 h-100">
                                <div>
                                    <span class="badge bg-light text-secondary">{{ $typeLabel }}</span>
                                    <a href="{{ $url }}" class="d-block fw-semibold text-decoration-none mt-1">{{ $title }}</a>
                                </div>
                                <form method="POST" action="{{ route('favorites.destroy', $favorite) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="col-12"><p class="text-muted mb-0">Bạn chưa lưu mục yêu thích nào.</p></div>
                    @endforelse
                </div>
                <div class="mt-3">{{ $favorites->links() }}</div>
            </div>
        </div>
    @endif
</section>
@endsection

@extends('Admin.layoutAdmin')

@section('Admin_content')
<style>
    .mongo-comments-admin-card,
    .mongo-comments-admin-card .card-body {
        width: 100% !important;
        max-width: none !important;
    }

    @media (min-width: 1200px) {
        .mongo-comments-admin-card {
            margin-left: 24px !important;
            width: calc(100% - 24px) !important;
        }
    }
    .mongo-comment-date {
        margin: 24px 0 12px;
        padding-bottom: 8px;
        border-bottom: 2px solid #e5e7eb;
        font-size: 1.1rem;
        font-weight: 800;
    }
    .mongo-comment-card {
        width: 100%;
        padding: 18px;
        border: 1px solid #e5e7eb;
        border-radius: 14px;
        background: #fff;
    }
    .mongo-comment-source {
        display: inline-flex;
        align-items: center;
        padding: 4px 9px;
        border-radius: 999px;
        background: #fff1f2;
        color: #b4232d;
        font-size: .78rem;
        font-weight: 700;
    }
    .mongo-comment-avatar {
        width: 42px;
        height: 42px;
        flex: 0 0 42px;
        overflow: hidden;
        border-radius: 50%;
        background: #f7e9e9;
        color: #b4232d;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        text-transform: uppercase;
    }
    .mongo-comment-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .mongo-comment-content {
        white-space: pre-line;
        overflow-wrap: anywhere;
    }
</style>
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="card mongo-comments-admin-card">
            <div class="card-body">
                <h4 class="card-title">Bình luận MongoDB</h4>
                <p class="text-muted">Tổng cộng {{ $items->count() }} bình luận/đánh giá. Danh sách được phân theo ngày và nguồn bài viết/sản phẩm.</p>

                @php
                    $grouped = $items->groupBy(function ($item) {
                        return $item['created_at'] ? $item['created_at']->format('Y-m-d') : 'unknown';
                    });
                @endphp

                @forelse ($grouped as $dateKey => $dayItems)
                    <h5 class="mongo-comment-date">
                        {{ $dateKey === 'unknown' ? 'Không rõ ngày' : \Carbon\Carbon::createFromFormat('Y-m-d', $dateKey)->format('d/m/Y') }}
                    </h5>
                    <div class="d-flex flex-column gap-3">
                        @foreach ($dayItems as $comment)
                            @php
                                $user = $users->get((int) $comment['user_id']);
                                $replyUser = $users->get((int) ($comment['reply_to_user_id'] ?? 0));
                                $sourceArticle = $comment['source_type'] === 'article' ? $articles->get((int) $comment['source_id']) : null;
                                $sourceProduct = $comment['source_type'] === 'product' ? $products->get((int) $comment['source_id']) : null;
                            @endphp
                            <article class="mongo-comment-card">
                                <div class="d-flex justify-content-between align-items-start flex-wrap gap-3">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="mongo-comment-avatar">
                                            @if ($user?->avatar_url)
                                                <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}">
                                            @else
                                                {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user?->name ?? 'N', 0, 1)) }}
                                            @endif
                                        </span>
                                        <div>
                                            <strong>{{ $user?->name ?? 'Người dùng #'.$comment['user_id'] }}</strong>
                                            @if ($replyUser)
                                                <div class="small text-muted">Trả lời {{ $replyUser->name }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <span class="text-muted small">{{ $comment['created_at']?->format('d/m/Y H:i') }}</span>
                                </div>

                                <div class="d-flex flex-wrap gap-2 align-items-center mt-3">
                                    <span class="mongo-comment-source">
                                        {{ $comment['source_type'] === 'article' ? 'Bài viết' : 'Sản phẩm' }}
                                    </span>
                                    @if ($sourceArticle)
                                        <a href="{{ route('article.show', $sourceArticle) }}" class="fw-semibold">{{ $sourceArticle->title }}</a>
                                    @elseif ($sourceProduct)
                                        <a href="{{ route('product.show', $sourceProduct) }}" class="fw-semibold">{{ $sourceProduct->name }}</a>
                                    @else
                                        <span class="text-muted">{{ $comment['source_type'] === 'article' ? 'Bài viết' : 'Sản phẩm' }} #{{ $comment['source_id'] }} không còn trong MySQL</span>
                                    @endif
                                    @if (! empty($comment['parent_id']))
                                        <span class="badge bg-light text-secondary">Câu trả lời</span>
                                    @endif
                                    @if ($comment['kind'] === 'review' && isset($comment['rating']))
                                        <span class="badge bg-warning text-dark">{{ $comment['rating'] }}/5</span>
                                    @endif
                                </div>

                                <p class="mongo-comment-content mt-3 mb-3">{{ $comment['content'] }}</p>

                                @if ($comment['kind'] === 'comment')
                                    <form method="POST" action="{{ route('mongo.comments.destroy', $comment['_id']) }}" onsubmit="return confirm('Xóa bình luận này và các câu trả lời?')">
                                @else
                                    <form method="POST" action="{{ route('mongo.reviews.destroy', $comment['_id']) }}" onsubmit="return confirm('Xóa đánh giá/bình luận này và các câu trả lời?')">
                                @endif
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                </form>
                            </article>
                        @endforeach
                    </div>
                @empty
                    <div class="alert alert-light border">Chưa có bình luận hoặc đánh giá.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

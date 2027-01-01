@php
    $author = $commentAuthors->get((int) $comment['user_id']);
    $replyToAuthor = $commentAuthors->get((int) ($comment['reply_to_user_id'] ?? 0));
    $replies = $repliesByParent->get((string) $comment['_id'], collect());
@endphp

<article class="border-bottom py-3" style="{{ ($depth ?? 0) > 0 ? 'margin-left:52px;' : '' }}">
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
                <strong>{{ $author?->name ?? 'Người dùng #'.$comment['user_id'] }}</strong>
                @if ($replyToAuthor)
                    <div class="small text-muted">Trả lời {{ $replyToAuthor->name }}</div>
                @endif
            </div>
        </div>
        <span class="text-muted small">{{ $comment['created_at']?->format('d/m/Y H:i') }}</span>
    </div>

    <p class="my-2">{{ $comment['content'] }}</p>

    @auth
        <details class="mb-2">
            <summary class="small text-primary">Trả lời</summary>
            <form method="POST" action="{{ route('mongo.comments.store', request()->route('article')) }}" class="mt-2">
                @csrf
                <input type="hidden" name="parent_id" value="{{ $comment['_id'] }}">
                <textarea name="content" class="form-control mb-2" rows="2" maxlength="2000" required placeholder="Nhập câu trả lời..."></textarea>
                <button type="submit" class="btn btn-sm btn-primary">Gửi trả lời</button>
            </form>
        </details>
    @else
        <a href="{{ route('login') }}" class="small text-primary">Đăng nhập để trả lời</a>
    @endauth

    @auth
        @if ((int) auth()->id() === (int) $comment['user_id'])
            <details>
                <summary class="small text-primary">Sửa bình luận</summary>
                <form method="POST" action="{{ route('mongo.comments.update', $comment['_id']) }}" class="mt-2">
                    @csrf
                    @method('PUT')
                    <textarea name="content" class="form-control mb-2" rows="2" maxlength="2000" required>{{ $comment['content'] }}</textarea>
                    <button type="submit" class="btn btn-sm btn-outline-primary">Lưu</button>
                </form>
            </details>
        @endif
        @if (auth()->user()->isAdmin() || (int) auth()->id() === (int) $comment['user_id'])
            <form method="POST" action="{{ route('mongo.comments.destroy', $comment['_id']) }}" class="mt-2" onsubmit="return confirm('Xóa bình luận này và các câu trả lời?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
            </form>
        @endif
    @endauth

    @foreach ($replies as $reply)
        @include('partials.mongo-comment-item', [
            'comment' => $reply,
            'commentAuthors' => $commentAuthors,
            'repliesByParent' => $repliesByParent,
            'depth' => ($depth ?? 0) + 1,
        ])
    @endforeach
</article>

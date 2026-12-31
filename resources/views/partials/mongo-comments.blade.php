@forelse ($commentPage['items'] as $comment)
    @php $author = $commentAuthors->get((int) $comment['user_id']); @endphp
    <article class="border-bottom py-3">
        <div class="d-flex justify-content-between flex-wrap gap-2">
            <strong>{{ $author?->name ?? 'Người dùng #'.$comment['user_id'] }}</strong>
            <span class="text-muted small">{{ $comment['created_at']?->format('d/m/Y H:i') }}</span>
        </div>
        <p class="my-2">{{ $comment['content'] }}</p>
        @auth
            @if (auth()->user()->isAdmin() || (int) auth()->id() === (int) $comment['user_id'])
                <details>
                    <summary class="small text-primary">Sửa bình luận</summary>
                    <form method="POST" action="{{ route('mongo.comments.update', $comment['_id']) }}" class="mt-2">
                        @csrf
                        @method('PUT')
                        <textarea name="content" class="form-control mb-2" rows="2" maxlength="2000" required>{{ $comment['content'] }}</textarea>
                        <button type="submit" class="btn btn-sm btn-outline-primary">Lưu</button>
                    </form>
                    <form method="POST" action="{{ route('mongo.comments.destroy', $comment['_id']) }}" class="mt-2" onsubmit="return confirm('Xóa bình luận này?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                    </form>
                </details>
            @endif
        @endauth
    </article>
@empty
    <p class="text-muted mb-0">Chưa có bình luận nào.</p>
@endforelse

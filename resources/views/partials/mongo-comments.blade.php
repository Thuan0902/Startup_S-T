@php
    $comments = collect($commentPage['items']);
    $topLevelComments = $comments->filter(fn ($comment) => empty($comment['parent_id']))->values();
    $repliesByParent = $comments->filter(fn ($comment) => ! empty($comment['parent_id']))->groupBy('parent_id');
@endphp

@forelse ($topLevelComments as $comment)
    @include('partials.mongo-comment-item', [
        'comment' => $comment,
        'commentAuthors' => $commentAuthors,
        'repliesByParent' => $repliesByParent,
        'depth' => 0,
    ])
@empty
    <p class="text-muted mb-0">Chưa có bình luận nào.</p>
@endforelse

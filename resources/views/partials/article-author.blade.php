@php
    $author = $article->user;
@endphp

<div class="article-author {{ ($compact ?? false) ? 'article-author--compact' : '' }}">
    <span class="article-author__avatar">
        @if ($author?->avatar_url)
            <img src="{{ $author->avatar_url }}" alt="{{ $author->name }}">
        @else
            {{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($author?->name ?? 'B', 0, 1)) }}
        @endif
    </span>
    <span class="article-author__details">
        <strong>{{ $author?->name ?? 'Ban biên tập' }}</strong>
        <small>{{ $author ? 'Tác giả' : 'Nội dung biên tập' }}</small>
    </span>
</div>

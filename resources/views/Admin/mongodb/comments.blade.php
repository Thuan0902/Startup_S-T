@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Bình luận bài viết (MongoDB)</h4>
                <p class="text-muted">Tổng cộng {{ $page['total'] }} bình luận.</p>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Bài viết</th>
                                <th>Người dùng</th>
                                <th>Nội dung</th>
                                <th>Thời gian</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($page['items'] as $comment)
                                @php
                                    $article = $articles->get((int) $comment['post_id']);
                                    $user = $users->get((int) $comment['user_id']);
                                @endphp
                                <tr>
                                    <td>
                                        @if ($article)
                                            <a href="{{ route('article.show', $article) }}">{{ $article->title }}</a>
                                        @else
                                            Bài viết #{{ $comment['post_id'] }} (không còn trong MySQL)
                                        @endif
                                    </td>
                                    <td>{{ $user?->name ?? 'Người dùng #'.$comment['user_id'] }}</td>
                                    <td class="text-break" style="min-width: 220px;">{{ $comment['content'] }}</td>
                                    <td>{{ $comment['created_at']?->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('mongo.comments.destroy', $comment['_id']) }}" onsubmit="return confirm('Xóa bình luận này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Chưa có bình luận.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @include('Admin.mongodb.pagination', ['page' => $page])
            </div>
        </div>
    </div>
</div>
@endsection

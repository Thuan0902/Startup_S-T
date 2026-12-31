@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Đánh giá sản phẩm (MongoDB)</h4>
                <p class="text-muted">Tổng cộng {{ $page['total'] }} đánh giá.</p>
                <div class="row g-3 mb-4">
                    <div class="col-sm-6 col-lg-3">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted">Số đánh giá</div>
                            <div class="h4 mb-0">{{ $statistics['count'] }}</div>
                        </div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted">Điểm trung bình</div>
                            <div class="h4 mb-0">{{ number_format($statistics['average'], 1) }}/5</div>
                        </div>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Sản phẩm</th>
                                <th>Người dùng</th>
                                <th>Điểm</th>
                                <th>Nội dung</th>
                                <th>Thời gian</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($page['items'] as $review)
                                @php
                                    $product = $products->get((int) $review['product_id']);
                                    $user = $users->get((int) $review['user_id']);
                                @endphp
                                <tr>
                                    <td>
                                        @if ($product)
                                            <a href="{{ route('product.show', $product) }}">{{ $product->name }}</a>
                                        @else
                                            Sản phẩm #{{ $review['product_id'] }} (không còn trong MySQL)
                                        @endif
                                    </td>
                                    <td>{{ $user?->name ?? 'Người dùng #'.$review['user_id'] }}</td>
                                    <td>{{ $review['rating'] }}/5</td>
                                    <td class="text-break" style="min-width: 220px;">{{ $review['content'] }}</td>
                                    <td>{{ $review['created_at']?->format('d/m/Y H:i') }}</td>
                                    <td>
                                        <form method="POST" action="{{ route('mongo.reviews.destroy', $review['_id']) }}" onsubmit="return confirm('Xóa đánh giá này?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Xóa</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted">Chưa có đánh giá.</td></tr>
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

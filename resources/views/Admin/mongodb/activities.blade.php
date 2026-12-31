@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="card mb-4">
            <div class="card-body">
                <h4 class="card-title">Lịch sử hoạt động (MongoDB)</h4>
                <form method="GET" action="{{ route('admin.mongodb.activities') }}" class="row g-2 align-items-end mb-4">
                    <div class="col-sm-4">
                        <label for="activity-user-id" class="form-label">Lọc theo mã người dùng trong MySQL</label>
                        <input id="activity-user-id" type="number" min="1" name="user_id" class="form-control" value="{{ $validated['user_id'] ?? '' }}">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">Lọc</button>
                        <a href="{{ route('admin.mongodb.activities') }}" class="btn btn-outline-secondary">Xóa lọc</a>
                    </div>
                </form>

                <h5>Thống kê theo loại hoạt động</h5>
                <div class="row g-3 mb-4">
                    @forelse ($statistics as $statistic)
                        <div class="col-sm-6 col-lg-3">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted">{{ $statistic['_id'] }}</div>
                                <div class="h4 mb-0">{{ $statistic['total'] }}</div>
                            </div>
                        </div>
                    @empty
                        <p class="text-muted">Chưa có hoạt động được ghi nhận.</p>
                    @endforelse
                </div>

                <p class="text-muted">Tổng hoạt động trong danh sách lọc: {{ collect($statistics)->sum('total') }}.</p>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Người dùng</th>
                                <th>Hoạt động</th>
                                <th>Mã sản phẩm</th>
                                <th>Mã bài viết</th>
                                <th>Thời gian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($page['items'] as $activity)
                                @php $user = $users->get((int) $activity['user_id']); @endphp
                                <tr>
                                    <td>{{ $user?->name ?? 'Người dùng #'.$activity['user_id'] }}</td>
                                    <td>{{ ['product_view' => 'Xem sản phẩm', 'post_view' => 'Xem bài viết'][$activity['activity']] ?? $activity['activity'] }}</td>
                                    <td>{{ $activity['product_id'] ?? '—' }}</td>
                                    <td>{{ $activity['post_id'] ?? '—' }}</td>
                                    <td>{{ $activity['created_at']?->format('d/m/Y H:i') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">Chưa có hoạt động.</td></tr>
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

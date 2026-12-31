@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="card-title mb-1">Đồng bộ giá sản phẩm</h4>
                <p class="text-muted mb-0">Chỉ sản phẩm có bài viết được duyệt mới đủ điều kiện theo dõi. Nguồn giá TikTok Shop chính thức hiện chưa được cấu hình.</p>
            </div>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="row">
            <div class="col-md-3 mb-3">
                <div class="card"><div class="card-body"><h6>Sản phẩm có liên kết sàn</h6><h3>{{ $totalProducts }}</h3></div></div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card"><div class="card-body"><h6>Đồng bộ thành công</h6><h3>{{ $mongoStats['successful'] }}</h3></div></div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card"><div class="card-body"><h6>Đồng bộ thất bại</h6><h3>{{ $mongoStats['failed'] }}</h3></div></div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card"><div class="card-body"><h6>Thay đổi giá</h6><h3>{{ $mongoStats['price_changes'] }}</h3></div></div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body d-flex flex-wrap gap-2 align-items-end">
                <form method="POST" action="{{ route('admin.price-sync.dispatch') }}" class="d-flex gap-2">
                    @csrf
                    <select name="platform" class="form-select">
                        <option value="">Tất cả nền tảng</option>
                        @foreach (['shopee','lazada','tiktok','mock'] as $platform)
                            <option value="{{ $platform }}" {{ $selectedPlatform === $platform ? 'selected' : '' }}>
                                {{ $platform === 'mock' ? 'Dữ liệu mô phỏng' : strtoupper($platform) }}
                            </option>
                        @endforeach
                    </select>
                    <button class="btn btn-primary" type="submit">Đồng bộ tất cả</button>
                </form>
                <div class="ms-auto text-end">
                    <div><strong>Lần gần nhất:</strong> {{ $latestRunAt ?: 'Chưa có' }}</div>
                    <div><strong>Lần tiếp theo:</strong> {{ $nextSyncAt->format('d/m/Y H:i') }}</div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h5>Trạng thái theo nền tảng</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Sàn</th><th>Tổng</th><th>Thành công</th><th>Thất bại</th></tr></thead>
                        <tbody>
                        @foreach ($platformStatus as $row)
                            <tr>
                                <td>{{ $row->marketplace === 'mock' ? 'Dữ liệu mô phỏng' : strtoupper($row->marketplace) }}</td>
                                <td>{{ $row->total }}</td>
                                <td>{{ $row->success_count }}</td>
                                <td>{{ $row->failed_count }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <h5>Sản phẩm đang theo dõi</h5>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr><th>Sản phẩm</th><th>Nền tảng</th><th>Giá hiện tại</th><th>Bài duyệt dùng</th><th>Trạng thái</th><th>Đồng bộ gần nhất</th><th>Thao tác</th></tr>
                        </thead>
                        <tbody>
                        @forelse ($offers as $offer)
                            <tr>
                                <td>#{{ $offer->product_id }} {{ $offer->product?->name }}</td>
                                <td>{{ $offer->marketplace === 'mock' ? 'Dữ liệu mô phỏng' : strtoupper($offer->marketplace) }}{{ $offer->mock_data ? ' (ẩn giá công khai)' : '' }}</td>
                                <td>{{ $offer->price !== null ? number_format((float) $offer->price, 0, ',', '.') . ' đồng' : '-' }}</td>
                                <td>
                                    {{ $offer->approved_usage_count }}
                                    @if ($offer->product?->articles?->isNotEmpty())
                                        <details class="small">
                                            <summary>Xem bài viết</summary>
                                            @foreach ($offer->product->articles->where('approval_status', 'approved')->where('status', 1) as $linkedArticle)
                                                <div><a href="{{ route('article.show', $linkedArticle) }}" target="_blank" rel="noopener">{{ $linkedArticle->title }}</a></div>
                                            @endforeach
                                        </details>
                                    @endif
                                </td>
                                <td>
                                    @if ($offer->sync_status === 'success')
                                        <span class="badge bg-success">Thành công</span>
                                    @elseif ($offer->sync_status === 'auth_error')
                                        <span class="badge bg-warning text-dark">Lỗi xác thực</span>
                                    @elseif ($offer->tracking_status === 'waiting_for_source' || $offer->sync_status === 'waiting_for_source')
                                        <span class="badge bg-secondary">Chờ nguồn API được cấp quyền</span>
                                    @elseif ($offer->tracking_status === 'pending_review')
                                        <span class="badge bg-warning text-dark">Chờ bài viết được duyệt</span>
                                    @else
                                        <span class="badge bg-danger">{{ ['failed' => 'Thất bại', 'pending' => 'Đang chờ', 'disabled' => 'Đã tắt'][$offer->sync_status] ?? ($offer->sync_status ?: 'Chưa xác định') }}</span>
                                    @endif
                                </td>
                                <td>{{ $offer->last_synced_at?->format('Y-m-d H:i') ?: '-' }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.price-sync.offer', $offer) }}" class="d-flex gap-1">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-primary" type="submit" {{ ! $offer->tracking_enabled ? 'disabled' : '' }}>Đồng bộ lại</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.price-sync.toggle', $offer) }}" class="mt-1">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-secondary" type="submit">
                                            {{ $offer->tracking_paused ? 'Bật theo dõi' : 'Tạm dừng' }}
                                        </button>
                                    </form>
                                    @if ($offer->last_sync_error)
                                        <div class="small text-danger mt-1">{{ $offer->last_sync_error }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center">Chưa có dữ liệu giá marketplace.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $offers->links() }}
            </div>
        </div>

        <div class="row">
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <h5>Lịch sử thay đổi giá</h5>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Sản phẩm</th><th>Nền tảng</th><th>Cũ</th><th>Mới</th><th>Chênh lệch</th></tr></thead>
                            <tbody>
                            @forelse ($histories as $history)
                                <tr>
                                    <td>#{{ $history['product_id'] ?? '-' }}</td>
                                    <td>{{ ($history['platform'] ?? '') === 'mock' ? 'Dữ liệu mô phỏng' : strtoupper($history['platform'] ?? '-') }}</td>
                                    <td>{{ number_format((float) ($history['old_price'] ?? 0), 0, ',', '.') }}</td>
                                    <td>{{ number_format((float) ($history['new_price'] ?? 0), 0, ',', '.') }}</td>
                                    <td>{{ number_format((float) ($history['change_amount'] ?? 0), 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center">Chưa có thay đổi giá.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div></div>
            </div>
            <div class="col-lg-6">
                <div class="card"><div class="card-body">
                    <h5>Log đồng bộ gần đây</h5>
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead><tr><th>Nền tảng</th><th>Trạng thái</th><th>Lỗi</th></tr></thead>
                            <tbody>
                            @forelse ($logs as $log)
                                <tr>
                                    <td>{{ ($log['platform'] ?? '') === 'mock' ? 'Dữ liệu mô phỏng' : strtoupper($log['platform'] ?? '-') }}{{ !empty($log['sample_data']) ? ' (dữ liệu mẫu)' : '' }}</td>
                                    <td><span class="badge {{ ($log['status'] ?? '') === 'success' ? 'bg-success' : 'bg-danger' }}">{{ ['success' => 'Thành công', 'failed' => 'Thất bại', 'pending' => 'Đang chờ'][$log['status'] ?? ''] ?? ($log['status'] ?? '-') }}</span></td>
                                    <td class="text-danger">{{ $log['error_message'] ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-center">Chưa có log.</td></tr>
                            @endforelse
                            </tbody>
                        </table>
                    </div>
                </div></div>
            </div>
        </div>
    </div>
</div>
@endsection

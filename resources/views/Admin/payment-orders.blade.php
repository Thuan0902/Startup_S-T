@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="mb-3">
            <h4 class="card-title mb-1">Duyệt chuyển khoản gói đăng bài</h4>
            <p class="text-muted mb-0">Luôn kiểm tra giao dịch đã thực sự vào tài khoản ngân hàng trước khi duyệt; mã tham chiếu do người dùng nhập không phải bằng chứng thanh toán.</p>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Thời gian</th>
                                <th>Tài khoản</th>
                                <th>Gói / số tiền</th>
                                <th>Tài khoản nhận lúc tạo đơn</th>
                                <th>Nội dung chuyển khoản</th>
                                <th>Mã giao dịch người dùng</th>
                                <th>Trạng thái</th>
                                <th>Duyệt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($orders as $order)
                                <tr>
                                    <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                    <td>{{ $order->user ? $order->user->email : 'Tài khoản đã xóa' }}</td>
                                    <td>{{ $order->plan_name === 'Free' ? 'Miễn phí' : $order->plan_name }}<br>{{ number_format($order->amount_vnd, 0, ',', '.') }} đồng</td>
                                    <td>{{ $order->bank_bin }}<br>{{ $order->bank_account_number }}<br>{{ $order->bank_account_name }}</td>
                                    <td class="text-break">{{ $order->order_id }}</td>
                                    <td class="text-break">{{ $order->transfer_reference ?: 'Chưa gửi' }}</td>
                                    <td>
                                        @switch($order->status)
                                            @case('pending') Chờ người dùng chuyển khoản @break
                                            @case('awaiting_review') Chờ admin đối chiếu @break
                                            @case('paid') Đã xác nhận @break
                                            @case('rejected') Đã từ chối @break
                                            @case('refunded') Đã hoàn tiền @break
                                            @default {{ $order->status }}
                                        @endswitch
                                        @if ($order->review_note)
                                            <div class="small text-muted">{{ $order->review_note }}</div>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($order->status === 'awaiting_review')
                                            <form method="POST" action="{{ route('admin.payment-orders.approve', $order) }}" class="d-grid gap-2 mb-3">
                                                @csrf
                                                <input type="text" name="bank_transaction_id" class="form-control form-control-sm" placeholder="Mã giao dịch từ sao kê (nếu có)">
                                                <input type="text" name="review_note" class="form-control form-control-sm" placeholder="Ghi chú đối chiếu" required>
                                                <label class="small">
                                                    <input type="checkbox" name="confirmed" value="1" required>
                                                    Tôi đã xác nhận tiền vào đúng tài khoản và đúng số tiền
                                                </label>
                                                <button type="submit" class="btn btn-sm btn-success">Xác nhận thanh toán</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.payment-orders.reject', $order) }}" class="d-grid gap-2">
                                                @csrf
                                                <input type="text" name="review_note" class="form-control form-control-sm" placeholder="Lý do từ chối" required>
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Từ chối</button>
                                            </form>
                                        @elseif ($order->status === 'paid')
                                            <form method="POST" action="{{ route('admin.payment-orders.refund', $order) }}" class="d-grid gap-2">
                                                @csrf
                                                <input type="text" name="refund_note" class="form-control form-control-sm" placeholder="Mã/ghi chú hoàn tiền" required>
                                                <label class="small">
                                                    <input type="checkbox" name="confirmed" value="1" required>
                                                    Tôi đã hoàn tiền bên ngoài và xác nhận giao dịch
                                                </label>
                                                <button type="submit" class="btn btn-sm btn-outline-warning">Ghi nhận hoàn tiền</button>
                                            </form>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-muted">Chưa có đơn chuyển khoản.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $orders->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

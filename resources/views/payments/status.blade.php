@extends('welcome')

@section('content')
<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-md-5">
                    <h1 class="h3 mb-3">Chuyển khoản VietQR</h1>

                    @if (session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif

                    @if ($order->status === 'paid')
                        <div class="alert alert-success">Quản trị viên đã xác nhận tiền vào tài khoản. Gói {{ $order->plan_name }} đã được kích hoạt.</div>
                    @elseif ($order->status === 'awaiting_review')
                        <div class="alert alert-info">Đã nhận thông tin chuyển khoản. Quản trị viên sẽ đối chiếu sao kê ngân hàng trước khi kích hoạt gói.</div>
                    @elseif ($order->status === 'rejected')
                        <div class="alert alert-danger">
                            Yêu cầu thanh toán bị từ chối: {{ $order->review_note }}
                            <div class="mt-2">Nếu bạn đã chuyển tiền, vui lòng liên hệ quản trị viên trước khi tạo đơn mới.</div>
                        </div>
                    @elseif ($order->status === 'refunded')
                        <div class="alert alert-warning">Khoản thanh toán đã được hoàn tiền; quyền đăng bài của gói này đã bị thu hồi.</div>
                    @elseif ($order->bank_bin && $qrImageUrl)
                        <div class="alert alert-warning">Chỉ chuyển đúng số tiền và nội dung bên dưới. Gói chưa được kích hoạt cho tới khi admin xác nhận tiền đã vào tài khoản.</div>
                    @else
                        <div class="alert alert-danger">Tài khoản nhận VietQR hiện chưa được cấu hình hoặc đã tạm ngưng. Vui lòng liên hệ quản trị viên.</div>
                    @endif

                    <dl class="row mb-4">
                        <dt class="col-sm-4">Gói</dt>
                        <dd class="col-sm-8">{{ $order->plan_name }}</dd>
                        <dt class="col-sm-4">Số tiền cần chuyển</dt>
                        <dd class="col-sm-8 fw-bold">{{ number_format($order->amount_vnd, 0, ',', '.') }} VND</dd>
                        <dt class="col-sm-4">Mã đơn / nội dung</dt>
                        <dd class="col-sm-8 text-break">{{ $order->order_id }}</dd>
                        @if ($order->transfer_reference)
                            <dt class="col-sm-4">Mã giao dịch bạn gửi</dt>
                            <dd class="col-sm-8">{{ $order->transfer_reference }}</dd>
                        @endif
                    </dl>

                    @if ($order->status === 'pending' && $order->bank_bin && $qrImageUrl)
                        <div class="row align-items-center g-4 mb-4">
                            <div class="col-md-5 text-center">
                                <img src="{{ $qrImageUrl }}" alt="Mã QR VietQR chuyển khoản" class="img-fluid border rounded p-2" style="max-width: 280px;">
                                <div class="small text-muted mt-2">Quét mã bằng ứng dụng ngân hàng</div>
                            </div>
                            <div class="col-md-7">
                                <dl class="row mb-0">
                                    <dt class="col-5">Ngân hàng / BIN</dt>
                                    <dd class="col-7">{{ $order->bank_bin }}</dd>
                                    <dt class="col-5">Số tài khoản</dt>
                                    <dd class="col-7">{{ $order->bank_account_number }}</dd>
                                    <dt class="col-5">Chủ tài khoản</dt>
                                    <dd class="col-7">{{ $order->bank_account_name }}</dd>
                                    <dt class="col-5">Số tiền</dt>
                                    <dd class="col-7">{{ number_format($order->amount_vnd, 0, ',', '.') }} VND</dd>
                                    <dt class="col-5">Nội dung</dt>
                                    <dd class="col-7 text-break">{{ $order->order_id }}</dd>
                                </dl>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('payments.vietqr.submit', ['orderId' => $order->order_id]) }}" class="border-top pt-4">
                            @csrf
                            <div class="mb-3">
                                <label for="transfer_reference" class="form-label">Mã giao dịch ngân hàng</label>
                                <input type="text" name="transfer_reference" id="transfer_reference" value="{{ old('transfer_reference') }}" class="form-control" maxlength="100" required>
                                <div class="form-text">Nhập mã giao dịch trên biên lai hoặc ứng dụng ngân hàng. Admin sẽ xác minh trực tiếp trên tài khoản nhận.</div>
                            </div>
                            <div class="form-check mb-3">
                                <input type="checkbox" class="form-check-input" id="transfer_confirmed" name="transfer_confirmed" value="1" required>
                                <label class="form-check-label" for="transfer_confirmed">Tôi đã chuyển đúng số tiền và nội dung đơn hàng ở trên.</label>
                            </div>
                            <button type="submit" class="btn btn-primary">Gửi yêu cầu xác nhận</button>
                        </form>
                    @endif

                    <p class="small text-muted mt-4 mb-3">Tạo mã VietQR không thu phí qua cổng thanh toán. Phí chuyển khoản (nếu có) phụ thuộc ngân hàng của bạn.</p>
                    <a href="{{ route('plans.index') }}" class="btn btn-outline-primary">Quay lại trang gói</a>
                    <a href="{{ route('profile') }}" class="btn btn-outline-secondary">Hồ sơ của tôi</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

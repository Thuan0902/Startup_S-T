@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="mb-3">
            <h4 class="card-title mb-1">Cấu hình tài khoản VietQR</h4>
            <p class="text-muted mb-0">Thông tin này xuất hiện trên trang thanh toán. Chỉ nhập tài khoản do bạn sở hữu và có thể kiểm tra sao kê.</p>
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
                <form method="POST" action="{{ route('admin.payment-settings.update') }}" class="row g-3">
                    @csrf
                    @method('PUT')
                    <div class="col-md-6">
                        <label for="bank_bin" class="form-label">Mã ngân hàng / BIN VietQR</label>
                        <input id="bank_bin" name="bank_bin" class="form-control" value="{{ old('bank_bin', $bankAccount->bank_bin ?? '') }}" maxlength="20" required>
                        <div class="form-text">Nhập mã VietQR/BIN do ngân hàng cung cấp; không đoán mã.</div>
                    </div>
                    <div class="col-md-6">
                        <label for="account_number" class="form-label">Số tài khoản nhận tiền</label>
                        <input id="account_number" name="account_number" class="form-control" value="{{ old('account_number', $bankAccount->account_number ?? '') }}" inputmode="numeric" maxlength="32" required>
                    </div>
                    <div class="col-md-6">
                        <label for="account_name" class="form-label">Tên chủ tài khoản</label>
                        <input id="account_name" name="account_name" class="form-control" value="{{ old('account_name', $bankAccount->account_name ?? '') }}" maxlength="100" required>
                    </div>
                    <div class="col-md-6">
                        <label for="qr_template" class="form-label">Kiểu ảnh QR</label>
                        <select id="qr_template" name="qr_template" class="form-select" required>
                            @foreach (['compact2' => 'Có thông tin tài khoản', 'compact' => 'Gọn', 'qr_only' => 'Chỉ mã QR', 'print' => 'Bản in'] as $value => $label)
                                <option value="{{ $value }}" {{ old('qr_template', $bankAccount->qr_template ?? 'compact2') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $bankAccount->is_active ?? true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">Cho phép khách tạo đơn VietQR</label>
                        </div>
                    </div>
                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">Lưu tài khoản nhận tiền</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

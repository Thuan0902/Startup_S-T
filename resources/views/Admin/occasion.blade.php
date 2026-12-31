@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Quản lý dịp</h4>
                        <p class="card-subtitle">Danh sách các dịp bán hàng</p>

                        @if (session('success'))
                            <div class="alert alert-success mt-3">{{ session('success') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger mt-3">{{ session('error') }}</div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger mt-3">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="GET" action="{{ route('occasion') }}" class="row g-2 mt-2 mb-3">
                            <div class="col-md-6">
                                <input type="text" name="q" class="form-control" placeholder="Tìm theo tên hoặc mô tả" value="{{ $search ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <select name="status" class="form-select">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="1" {{ ($status ?? '') === '1' ? 'selected' : '' }}>Đang hiển thị</option>
                                    <option value="0" {{ ($status ?? '') === '0' ? 'selected' : '' }}>Đang ẩn</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Lọc</button>
                                <a href="{{ route('occasion') }}" class="btn btn-light">Đặt lại</a>
                            </div>
                        </form>

                        <div class="table-responsive mt-4">
                            <table class="table mb-0 align-middle fs-3">
                                <thead>
                                    <tr>
                                        <th>Mã</th>
                                        <th>Tên dịp</th>
                                        <th>Mô tả</th>
                                        <th>Hiển thị</th>
                                        <th>Ngày tạo</th>
                                        <th>Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($occasions as $occasion)
                                        <tr>
                                            <td>{{ $occasion->id }}</td>
                                            <td>{{ $occasion->name }}</td>
                                            <td>{{ $occasion->description ?: '-' }}</td>
                                            <td>
                                                @if ($occasion->status)
                                                    <span class="badge bg-success">Bật</span>
                                                @else
                                                    <span class="badge bg-secondary">Tắt</span>
                                                @endif
                                            </td>
                                            <td>{{ $occasion->created_at?->format('d/m/Y H:i') }}</td>
                                            <td>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary mb-2"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editOccasionModal"
                                                    data-update-url="{{ route('occasion.update', $occasion) }}"
                                                    data-name="{{ $occasion->name }}"
                                                    data-description="{{ $occasion->description }}"
                                                    data-status="{{ (int) $occasion->status }}"
                                                >
                                                    Sửa
                                                </button>
                                                <form method="POST" action="{{ route('occasion.destroy', $occasion) }}" onsubmit="return confirm('Xóa dịp này?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center">Chưa có dịp nào.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            {{ $occasions->links() }}
                        </div>

                        <div class="modal fade" id="editOccasionModal" tabindex="-1" aria-labelledby="editOccasionModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="editOccasionModalLabel">Sửa thông tin dịp</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <form id="editOccasionForm" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-3">
                                                <div class="col-md-8">
                                                    <label for="edit_occasion_name" class="form-label">Tên dịp</label>
                                                    <input type="text" id="edit_occasion_name" name="name" class="form-control" maxlength="200" required>
                                                </div>
                                                <div class="col-md-4 d-flex align-items-end">
                                                    <div class="form-check mb-2">
                                                        <input type="checkbox" class="form-check-input" id="edit_occasion_status" name="status" value="1">
                                                        <label class="form-check-label" for="edit_occasion_status">Hiển thị</label>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <label for="edit_occasion_description" class="form-label">Mô tả</label>
                                                    <textarea id="edit_occasion_description" name="description" class="form-control" rows="4" maxlength="200"></textarea>
                                                </div>
                                                <div class="col-12 d-flex justify-content-end">
                                                    <button type="submit" class="btn btn-primary">Lưu thông tin</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-semibold mb-4">Thêm dịp mới</h5>
                        <form method="POST" action="{{ route('occasion.store') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="name" class="form-label">Tên dịp</label>
                                <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="200" required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Mô tả</label>
                                <textarea name="description" id="description" class="form-control" rows="4" maxlength="200">{{ old('description') }}</textarea>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="status" name="status" value="1" {{ old('status') ? 'checked' : '' }}>
                                <label class="form-check-label" for="status">Hiển thị</label>
                            </div>

                            <button type="submit" class="btn btn-primary">Lưu dịp</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('editOccasionModal');
        const form = document.getElementById('editOccasionForm');

        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            form.action = button.dataset.updateUrl;
            form.elements.name.value = button.dataset.name || '';
            form.elements.description.value = button.dataset.description || '';
            form.elements.status.checked = button.dataset.status === '1';
        });
    });
</script>
@endsection

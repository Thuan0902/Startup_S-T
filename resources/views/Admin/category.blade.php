@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Quản lý danh mục</h4>
                        <p class="card-subtitle">Danh sách danh mục đã tạo</p>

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

                        <form method="GET" action="{{ route('category') }}" class="row g-2 mt-2 mb-3">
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
                                <a href="{{ route('category') }}" class="btn btn-light">Đặt lại</a>
                            </div>
                        </form>

                        <div class="table-responsive mt-4">
                            <table class="table mb-0 align-middle fs-3">
                                <thead>
                                    <tr>
                                        <th>Mã</th>
                                        <th>Tên danh mục</th>
                                        <th>Mô tả</th>
                                        <th>Hiển thị</th>
                                        <th>Ngày tạo</th>
                                        <th>Thao tac</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($categories as $category)
                                        <tr>
                                            <td>{{ $category->id }}</td>
                                            <td>{{ $category->name }}</td>
                                            <td>{{ $category->description ?: '-' }}</td>
                                            <td>
                                                @if ($category->status)
                                                    <span class="badge bg-success">Bật</span>
                                                @else
                                                    <span class="badge bg-secondary">Tắt</span>
                                                @endif
                                            </td>
                                            <td>{{ $category->created_at?->format('d/m/Y H:i') }}</td>
                                            <td>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary mb-2"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editCategoryModal"
                                                    data-update-url="{{ route('category.update', $category) }}"
                                                    data-name="{{ $category->name }}"
                                                    data-description="{{ $category->description }}"
                                                    data-status="{{ (int) $category->status }}"
                                                >
                                                    Sửa
                                                </button>
                                                <form method="POST" action="{{ route('category.destroy', $category) }}" onsubmit="return confirm('Xóa danh mục này?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center">Chưa có dữ liệu.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            {{ $categories->links() }}
                        </div>

                        <div class="modal fade" id="editCategoryModal" tabindex="-1" aria-labelledby="editCategoryModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="editCategoryModalLabel">Sửa danh mục</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <form id="editCategoryForm" method="POST">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-3">
                                                <div class="col-md-8">
                                                    <label for="edit_category_name" class="form-label">Tên danh mục</label>
                                                    <input type="text" id="edit_category_name" name="name" class="form-control" maxlength="200" required>
                                                </div>
                                                <div class="col-md-4 d-flex align-items-end">
                                                    <div class="form-check mb-2">
                                                        <input type="checkbox" class="form-check-input" id="edit_category_status" name="status" value="1">
                                                        <label class="form-check-label" for="edit_category_status">Hiển thị</label>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <label for="edit_category_description" class="form-label">Mô tả</label>
                                                    <textarea id="edit_category_description" name="description" class="form-control" rows="4" maxlength="200"></textarea>
                                                </div>
                                                <div class="col-12 d-flex justify-content-end">
                                                    <button type="submit" class="btn btn-primary">Lưu danh mục</button>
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
                        <h5 class="card-title fw-semibold mb-4">Thêm danh mục mới</h5>
                        <form method="POST" action="{{ route('category.store') }}">
                            @csrf

                            <div class="mb-3">
                                <label for="name" class="form-label">Tên danh mục</label>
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

                            <button type="submit" class="btn btn-primary">Lưu danh mục</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('editCategoryModal');
        const form = document.getElementById('editCategoryForm');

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

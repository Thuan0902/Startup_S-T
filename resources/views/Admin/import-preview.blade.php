@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Xem trước dữ liệu nhập:
                    {{ ['categories'=>'Danh mục','occasions'=>'Dịp','products'=>'Sản phẩm','articles'=>'Bài viết'][$entity] }}
                </h4>

                <form method="POST" action="{{ route('admin.import.commit') }}" class="mb-3">
                    @csrf
                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <label class="form-label">Hành động với mục trùng</label>
                            <select name="duplicate_action" class="form-select">
                                <option value="skip">Bỏ qua mục trùng</option>
                                <option value="update">Cập nhật mục trùng</option>
                            </select>
                        </div>
                        <div class="col-md-8 d-flex gap-2">
                            <button type="submit" class="btn btn-success">Xác nhận nhập dữ liệu</button>
                            <a href="{{ route('admin.import') }}" class="btn btn-light">Hủy và chọn file khác</a>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Dòng</th>
                                <th>Hành động</th>
                                <th>Tên/Tiêu đề</th>
                                <th>Mục trùng</th>
                                <th>Lỗi</th>
                            </tr>
                        </thead>
                        <tbody>
                        @foreach ($preview as $item)
                            <tr>
                                <td>{{ $item['row'] }}</td>
                                <td>
                                    @if ($item['errors'])
                                        <span class="badge bg-danger">Bỏ qua do lỗi</span>
                                    @elseif ($item['duplicate'])
                                        <span class="badge bg-warning text-dark">Mục trùng</span>
                                    @else
                                        <span class="badge bg-success">Tạo mới</span>
                                    @endif
                                </td>
                                <td>{{ $item['data']['name'] ?? $item['data']['title'] ?? '-' }}</td>
                                <td>{{ $item['duplicate'] ? '#' . $item['duplicate']->id : '-' }}</td>
                                <td class="text-danger">{{ $item['errors'] ? implode('; ', $item['errors']) : '-' }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

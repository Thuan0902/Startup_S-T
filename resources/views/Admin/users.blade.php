@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Quản lý người dùng</h4>
                        <p class="card-subtitle">Danh sách tài khoản và phân quyền</p>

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

                        <form method="GET" action="{{ route('users') }}" class="row g-2 mt-2 mb-3">
                            <div class="col-md-5">
                                <input type="text" name="q" class="form-control" placeholder="Tìm theo tên hoặc email" value="{{ $search }}">
                            </div>
                            <div class="col-md-3">
                                <select name="role" class="form-select">
                                    <option value="">Tất cả vai trò</option>
                                    <option value="admin" {{ $role === 'admin' ? 'selected' : '' }}>Quản trị viên</option>
                                    <option value="content_creator" {{ $role === 'content_creator' ? 'selected' : '' }}>Sáng tạo nội dung</option>
                                    <option value="user" {{ $role === 'user' ? 'selected' : '' }}>Người dùng</option>
                                </select>
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Lọc</button>
                                <a href="{{ route('users') }}" class="btn btn-light">Đặt lại</a>
                            </div>
                        </form>

                        <div class="table-responsive mt-4">
                            <table class="table mb-0 align-middle fs-3">
                                <thead>
                                    <tr>
                                        <th>Mã</th>
                                        <th>Họ tên</th>
                                        <th>Địa chỉ email</th>
                                        <th>Vai trò</th>
                                        <th>Trạng thái VIP</th>
                                        <th>Ngày tạo</th>
                                        <th>Thao tac</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($users as $user)
                                        <tr>
                                            <td>{{ $user->id }}</td>
                                            <td>{{ $user->name }}{{ $user->id === auth()->id() ? ' (Ban)' : '' }}</td>
                                            <td>{{ $user->email }}</td>
                                            <td>
                                                @if ($user->role === 'admin')
                                                    <span class="badge bg-primary">Quản trị viên</span>
                                                @elseif ($user->role === 'content_creator')
                                                    <span class="badge bg-success">Sáng tạo nội dung</span>
                                                @else
                                                    <span class="badge bg-secondary">Người dùng</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($user->isVip())
                                                    <span class="badge bg-warning text-dark">VIP đến {{ $user->vip_expires_at->format('d/m/Y') }}</span>
                                                @else
                                                    <span class="badge bg-secondary">Thường</span>
                                                @endif
                                            </td>
                                            <td>{{ $user->created_at?->format('d/m/Y H:i') }}</td>
                                            <td>
                                                <details>
                                                    <summary class="btn btn-sm btn-outline-primary mb-2">Sửa</summary>
                                                    <form method="POST" action="{{ route('users.update', $user) }}" class="mb-2">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="text" name="name" class="form-control mb-2" value="{{ $user->name }}" placeholder="Họ tên" required>
                                                        <input type="email" name="email" class="form-control mb-2" value="{{ $user->email }}" placeholder="Địa chỉ email" required>
                                                        <select name="role" class="form-select mb-2" required>
                                                            <option value="user" {{ $user->role === 'user' ? 'selected' : '' }}>Người dùng</option>
                                                            <option value="content_creator" {{ $user->role === 'content_creator' ? 'selected' : '' }}>Sáng tạo nội dung</option>
                                                            <option value="admin" {{ $user->role === 'admin' ? 'selected' : '' }}>Quản trị viên</option>
                                                        </select>
                                                        <input type="password" name="password" class="form-control mb-2" placeholder="Mật khẩu mới (để trống nếu không đổi)">
                                                        <input type="password" name="password_confirmation" class="form-control mb-2" placeholder="Xác nhận mật khẩu mới">
                                                        <button type="submit" class="btn btn-sm btn-primary">Lưu</button>
                                                    </form>
                                                </details>

                                                @if($user->role !== 'admin')
                                                    <form method="POST" action="{{ route('users.toggle-vip', $user) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm {{ $user->isVip() ? 'btn-warning' : 'btn-success' }}">
                                                            {{ $user->isVip() ? 'Hủy VIP' : 'Cấp VIP' }}
                                                        </button>
                                                    </form>
                                                @endif

                                                <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Xóa tài khoản này?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center">Chưa có dữ liệu.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3">
                            {{ $users->links() }}
                        </div>
                    </div>
                </div>

                <div class="card mt-4">
                    <div class="card-body">
                        <h5 class="card-title">Lịch sử phân quyền gần đây</h5>
                        <div class="table-responsive mt-3">
                            <table class="table mb-0 align-middle fs-3">
                                <thead>
                                    <tr>
                                        <th>Thời gian</th>
                                        <th>Người thực hiện</th>
                                        <th>Hành động</th>
                                        <th>Đối tượng</th>
                                        <th>Từ vai trò</th>
                                        <th>Sang vai trò</th>
                                        <th>Ghi chu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($logs as $log)
                                        <tr>
                                            <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                                            <td>{{ $log->actor?->email ?: '-' }}</td>
                                            <td>{{ ['role_changed' => 'Thay đổi vai trò', 'user_deleted' => 'Xóa người dùng'][$log->action] ?? $log->action }}</td>
                                            <td>{{ $log->target?->email ?: '-' }}</td>
                                            <td>{{ ['admin' => 'Quản trị viên', 'content_creator' => 'Sáng tạo nội dung', 'user' => 'Người dùng'][$log->old_role] ?? ($log->old_role ?: '-') }}</td>
                                            <td>{{ ['admin' => 'Quản trị viên', 'content_creator' => 'Sáng tạo nội dung', 'user' => 'Người dùng'][$log->new_role] ?? ($log->new_role ?: '-') }}</td>
                                            <td>
                                                @php
                                                    $note = $log->note;
                                                    if ($note === 'Role updated in admin users page.') {
                                                        $note = 'Vai trò được cập nhật trong trang quản lý người dùng.';
                                                    } elseif (str_starts_with((string) $note, 'Deleted user id ')) {
                                                        $note = 'Đã xóa người dùng có mã ' . substr($note, strlen('Deleted user id ')) . '.';
                                                    }
                                                @endphp
                                                {{ $note ?: '-' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center">Chưa có lịch sử phân quyền.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

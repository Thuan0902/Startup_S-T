@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Quản lý bài viết</h4>
                        <p class="card-subtitle">Danh sách bài viết</p>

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

                        <form method="GET" action="{{ route('article') }}" class="row g-2 mt-2 mb-3">
                            <div class="col-md-3">
                                <input type="text" name="q" class="form-control" placeholder="Tìm theo tiêu đề hoặc mô tả" value="{{ $search ?? '' }}">
                            </div>
                            <div class="col-md-3">
                                <select name="category_id" class="form-select">
                                    <option value="">Tất cả danh mục</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" {{ (string) ($categoryFilter ?? '') === (string) $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="product_id" class="form-select">
                                    <option value="">Tất cả sản phẩm</option>
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" {{ (string) ($productFilter ?? '') === (string) $product->id ? 'selected' : '' }}>
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <select name="occasion_id" class="form-select">
                                    <option value="">Tất cả dịp</option>
                                    @foreach ($occasions as $occasion)
                                        <option value="{{ $occasion->id }}" {{ (string) ($occasionFilter ?? '') === (string) $occasion->id ? 'selected' : '' }}>
                                            {{ $occasion->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-1">
                                <select name="status" class="form-select">
                                    <option value="">Trạng thái</option>
                                    <option value="1" {{ ($status ?? '') === '1' ? 'selected' : '' }}>Đang bật</option>
                                    <option value="0" {{ ($status ?? '') === '0' ? 'selected' : '' }}>Đang tắt</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Lọc</button>
                                <a href="{{ route('article') }}" class="btn btn-light">Đặt lại</a>
                            </div>
                        </form>

                        <div class="table-responsive mt-4">
                            <table class="table mb-0 align-middle fs-3">
                                <thead>
                                    <tr>
                                        <th>Mã</th>
                                        <th>Tiêu đề</th>
                                        <th>Mô tả</th>
                                        <th>Danh mục</th>
                                        <th>Sản phẩm</th>
                                        <th>Dịp</th>
                                        <th>Trạng thái duyệt</th>
                                        <th>Ảnh bài viết</th>
                                        <th>Hiển thị</th>
                                        <th>Thao tac</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($articles as $article)
                                        <tr>
                                            <td>{{ $article->id }}</td>
                                            <td>{{ $article->title }}</td>
                                            <td>{{ $article->description ?: '-' }}</td>
                                            <td>
                                                @php
                                                    $categoryNames = $article->categories->pluck('name')->implode(', ');
                                                @endphp
                                                {{ $categoryNames !== '' ? $categoryNames : '-' }}
                                            </td>
                                            <td>
                                                @php
                                                    $productNames = $article->products->pluck('name')->implode(', ');
                                                @endphp
                                                {{ $productNames !== '' ? $productNames : '-' }}
                                            </td>
                                            <td>{{ $article->occasion ? $article->occasion->name : '-' }}</td>
                                            <td>
                                                @if($article->approval_status === 'pending')
                                                    <span class="badge bg-warning">Chờ duyệt</span>
                                                @elseif($article->approval_status === 'approved')
                                                    <span class="badge bg-success">Đã duyệt</span>
                                                @else
                                                    <span class="badge bg-danger">Từ chối</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($article->images->count() > 0)
                                                    <div class="d-flex gap-1 flex-wrap">
                                                        @foreach ($article->images->take(3) as $image)
                                                            <img src="{{ asset('storage/' . $image->image_path) }}" alt="article image" width="50" class="rounded">
                                                        @endforeach
                                                    </div>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                @if ($article->status)
                                                    <span class="badge bg-success">Bật</span>
                                                @else
                                                    <span class="badge bg-secondary">Tắt</span>
                                                @endif
                                            </td>
                                            <td>
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary mb-2"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editArticleModal"
                                                    data-update-url="{{ route('article.update', $article) }}"
                                                    data-title="{{ $article->title }}"
                                                    data-description="{{ $article->description }}"
                                                    data-category-ids="{{ $article->categories->pluck('id')->implode(',') }}"
                                                    data-product-ids="{{ $article->products->pluck('id')->implode(',') }}"
                                                    data-occasion-id="{{ $article->occasion_id }}"
                                                    data-status="{{ (int) $article->status }}"
                                                >
                                                    Sửa
                                                </button>
                                                @if($article->approval_status === 'pending')
                                                    <form method="POST" action="{{ route('article.approve', $article) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success">Duyệt</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('article.reject', $article) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Từ chối bài viết này?')">Từ chối</button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('article.destroy', $article) }}" onsubmit="return confirm('Xóa bài viết này?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="10" class="text-center">Chưa có dữ liệu.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            {{ $articles->links() }}
                        </div>

                        <div class="modal fade" id="editArticleModal" tabindex="-1" aria-labelledby="editArticleModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="editArticleModalLabel">Sửa thông tin bài viết</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <form id="editArticleForm" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-3">
                                                <div class="col-md-8">
                                                    <label for="edit_article_title" class="form-label">Tiêu đề</label>
                                                    <input type="text" id="edit_article_title" name="title" class="form-control" maxlength="200" required>
                                                </div>
                                                <div class="col-md-4">
                                                    <label for="edit_article_occasion" class="form-label">Dịp</label>
                                                    <select id="edit_article_occasion" name="occasion_id" class="form-select">
                                                        <option value="">Chọn dịp</option>
                                                        @foreach ($occasions as $occasion)
                                                            <option value="{{ $occasion->id }}">{{ $occasion->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-12">
                                                    <label for="edit_article_description" class="form-label">Mô tả</label>
                                                    <textarea id="edit_article_description" name="description" class="form-control" rows="4"></textarea>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="edit_article_categories" class="form-label">Danh mục liên quan</label>
                                                    <select id="edit_article_categories" name="category_ids[]" class="form-select" multiple size="7">
                                                        @foreach ($categories as $category)
                                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <div class="form-text">Giữ phím Ctrl để chọn nhiều danh mục.</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="edit_article_products" class="form-label">Sản phẩm liên quan</label>
                                                    <select id="edit_article_products" name="product_ids[]" class="form-select" multiple size="7">
                                                        @foreach ($products as $product)
                                                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <div class="form-text">Giữ phím Ctrl để chọn nhiều sản phẩm.</div>
                                                </div>
                                                <div class="col-md-7">
                                                    <label for="edit_article_images" class="form-label">Ảnh bài viết (tối đa 3 ảnh)</label>
                                                    <input type="file" id="edit_article_images" name="images[]" class="form-control" multiple accept="image/*">
                                                    <div class="form-text">Để trống để giữ ảnh hiện tại; tải ảnh mới sẽ thay ảnh cũ.</div>
                                                </div>
                                                <div class="col-md-5 d-flex align-items-end">
                                                    <div class="form-check mb-2">
                                                        <input type="checkbox" class="form-check-input" id="edit_article_status" name="status" value="1">
                                                        <label class="form-check-label" for="edit_article_status">Hiển thị</label>
                                                    </div>
                                                </div>
                                                <div class="col-12 d-flex justify-content-end">
                                                    <button type="submit" class="btn btn-primary">Lưu bài viết</button>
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
                        <h5 class="card-title fw-semibold mb-4">Thêm bài viết mới</h5>
                        <form method="POST" action="{{ route('article.store') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="mb-3">
                                <label for="title" class="form-label">Tiêu đề</label>
                                <input type="text" class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="200" required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Mô tả</label>
                                <textarea name="description" id="description" class="form-control" rows="4">{{ old('description') }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label for="category_ids" class="form-label">Danh mục liên quan (có thể chọn nhiều)</label>
                                <select name="category_ids[]" id="category_ids" class="form-select" multiple size="5">
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" {{ in_array((string) $category->id, old('category_ids', []), true) ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="product_ids" class="form-label">Sản phẩm liên quan (có thể chọn nhiều)</label>
                                <select name="product_ids[]" id="product_ids" class="form-select" multiple size="5">
                                    @foreach ($products as $product)
                                        <option value="{{ $product->id }}" {{ in_array((string) $product->id, old('product_ids', []), true) ? 'selected' : '' }}>
                                            {{ $product->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="occasion_id" class="form-label">Dịp</label>
                                <select name="occasion_id" id="occasion_id" class="form-select">
                                    <option value="">Chọn dịp</option>
                                    @foreach ($occasions as $occasion)
                                        <option value="{{ $occasion->id }}" {{ old('occasion_id') == $occasion->id ? 'selected' : '' }}>
                                            {{ $occasion->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="images" class="form-label">Ảnh bài viết (tối đa 3 ảnh)</label>
                                <input type="file" class="form-control" id="images" name="images[]" multiple accept="image/*">
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="status" name="status" value="1" {{ old('status') ? 'checked' : '' }}>
                                <label class="form-check-label" for="status">Hiển thị</label>
                            </div>

                            <button type="submit" class="btn btn-primary">Lưu bài viết</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('editArticleModal');
        const form = document.getElementById('editArticleForm');

        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            form.action = button.dataset.updateUrl;
            form.elements.title.value = button.dataset.title || '';
            form.elements.description.value = button.dataset.description || '';
            form.elements.occasion_id.value = button.dataset.occasionId || '';
            form.elements.status.checked = button.dataset.status === '1';

            const selectedCategoryIds = (button.dataset.categoryIds || '').split(',').filter(Boolean);
            const selectedProductIds = (button.dataset.productIds || '').split(',').filter(Boolean);

            Array.from(form.elements['category_ids[]'].options).forEach(function (option) {
                option.selected = selectedCategoryIds.includes(option.value);
            });
            Array.from(form.elements['product_ids[]'].options).forEach(function (option) {
                option.selected = selectedProductIds.includes(option.value);
            });
        });
    });
</script>
@endsection

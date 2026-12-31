@extends('welcome')

@section('content')
<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h1 class="h4 mb-0">Chỉnh sửa bài viết</h1></div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('user.articles.update', $article) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="title" class="form-label">Tiêu đề</label>
                            <input id="title" name="title" class="form-control" maxlength="200" value="{{ old('title', $article->title) }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Mô tả</label>
                            <textarea id="description" name="description" class="form-control" rows="5">{{ old('description', $article->description) }}</textarea>
                        </div>
                        <div class="mb-3">
                            <label for="category_ids" class="form-label">Danh mục liên quan</label>
                            <select id="category_ids" name="category_ids[]" class="form-select" multiple size="5">
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected(in_array($category->id, old('category_ids', $article->categories->modelKeys())))>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="product_ids" class="form-label">Sản phẩm liên quan của bạn</label>
                            <select id="product_ids" name="product_ids[]" class="form-select" multiple size="5">
                                @foreach ($userProducts as $product)
                                    <option value="{{ $product->id }}" @selected(in_array($product->id, old('product_ids', $article->products->modelKeys())))>{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="occasion_id" class="form-label">Dịp</label>
                            <select id="occasion_id" name="occasion_id" class="form-select">
                                <option value="">Không chọn dịp</option>
                                @foreach ($occasions as $occasion)
                                    <option value="{{ $occasion->id }}" @selected(old('occasion_id', $article->occasion_id) == $occasion->id)>{{ $occasion->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($article->images->isNotEmpty())
                            <div class="mb-3">
                                <span class="form-label d-block">Ảnh hiện tại</span>
                                <div class="d-flex flex-wrap gap-2">
                                    @foreach ($article->images as $image)
                                        <img src="{{ asset('storage/'.$image->image_path) }}" alt="" class="rounded" style="width: 100px; height: 100px; object-fit: cover;">
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <div class="mb-3">
                            <label for="images" class="form-label">Thay ảnh bài viết</label>
                            <input id="images" name="images[]" type="file" class="form-control" accept="image/*" multiple>
                            <div class="form-text">Tải ảnh mới sẽ thay toàn bộ ảnh hiện tại. Tối đa 3 ảnh, mỗi ảnh không quá 2 MB.</div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
                            <a href="{{ route('profile') }}" class="btn btn-outline-secondary">Quay lại hồ sơ</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

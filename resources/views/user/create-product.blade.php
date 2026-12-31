@extends('welcome')

@section('content')
<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm product-create-card">
                <div class="card-header bg-white"><h4 class="mb-0">Tạo sản phẩm mới</h4></div>
                <div class="card-body">
                    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
                    @if ($errors->any()) <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
                    <form method="POST" action="{{ route('user.store-product') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3"><label for="name" class="form-label">Tên sản phẩm <span class="text-danger">*</span></label><input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="200" required></div>
                        <div class="mb-3"><label for="description" class="form-label">Mô tả</label><textarea class="form-control" id="description" name="description" rows="3">{{ old('description') }}</textarea></div>
                        <div class="row"><div class="col-md-6"><div class="mb-3"><label for="advantages" class="form-label">Ưu điểm</label><textarea class="form-control" id="advantages" name="advantages" rows="3">{{ old('advantages') }}</textarea></div></div><div class="col-md-6"><div class="mb-3"><label for="disadvantages" class="form-label">Nhược điểm</label><textarea class="form-control" id="disadvantages" name="disadvantages" rows="3">{{ old('disadvantages') }}</textarea></div></div></div>
                        <div class="marketplace-links mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-2"><label class="form-label mb-0">Link tiếp thị liên kết và giá so sánh <span class="text-danger">*</span></label><span class="form-text m-0">Sàn có giá thấp nhất sẽ được hiển thị.</span></div>
                            <div class="marketplace-link-row"><div><span class="marketplace-badge marketplace-tiktok">TikTok Shop</span></div><input type="url" class="form-control" name="tiktok_link" value="{{ old('tiktok_link') }}" placeholder="https://shop.tiktok.com/..."><input type="number" class="form-control" name="tiktok_price" value="{{ old('tiktok_price') }}" min="0" step="1" placeholder="Giá VNĐ"></div>
                            <div class="marketplace-link-row"><div><span class="marketplace-badge marketplace-shopee">Shopee</span></div><input type="url" class="form-control" name="shopee_link" value="{{ old('shopee_link') }}" placeholder="https://shopee.vn/..."><input type="number" class="form-control" name="shopee_price" value="{{ old('shopee_price') }}" min="0" step="1" placeholder="Giá VNĐ"></div>
                            <div class="marketplace-link-row"><input type="text" class="form-control marketplace-name" name="other_marketplace_name" value="{{ old('other_marketplace_name') }}" maxlength="40" placeholder="Tên sàn khác"><input type="url" class="form-control" name="other_link" value="{{ old('other_link') }}" placeholder="https://..."><input type="number" class="form-control" name="other_price" value="{{ old('other_price') }}" min="0" step="1" placeholder="Giá VNĐ"></div>
                        </div>
                        <div class="row"><div class="col-md-6"><div class="mb-3"><label for="category_id" class="form-label">Danh mục</label><select name="category_id" id="category_id" class="form-select" required><option value="">Chọn danh mục</option>@foreach ($categories as $category)<option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>@endforeach</select></div></div><div class="col-md-6"><div class="mb-3"><label for="occasion_id" class="form-label">Dịp</label><select name="occasion_id" id="occasion_id" class="form-select"><option value="">Chọn dịp</option>@foreach ($occasions as $occasion)<option value="{{ $occasion->id }}" {{ old('occasion_id') == $occasion->id ? 'selected' : '' }}>{{ $occasion->name }}</option>@endforeach</select></div></div></div>
                        <div class="mb-3"><label for="image" class="form-label">Ảnh sản phẩm</label><input type="file" class="form-control" id="image" name="image" accept="image/*"><div class="form-text">Chọn ảnh sản phẩm, không quá 2 MB.</div></div>
                        <div class="d-flex gap-2"><button type="submit" class="btn btn-primary">Đăng sản phẩm</button><a href="{{ route('profile') }}" class="btn btn-outline-secondary">Hủy</a></div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

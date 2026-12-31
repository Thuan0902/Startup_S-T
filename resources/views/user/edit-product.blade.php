@extends('welcome')

@section('content')
<section class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm product-create-card">
                <div class="card-header bg-white"><h1 class="h4 mb-0">Chỉnh sửa sản phẩm</h1></div>
                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                        </div>
                    @endif
                    <form method="POST" action="{{ route('user.products.update', $product) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label for="name" class="form-label">Tên sản phẩm</label>
                            <input id="name" name="name" class="form-control" maxlength="200" value="{{ old('name', $product->name) }}" required>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">Mô tả</label>
                            <textarea id="description" name="description" class="form-control" rows="4">{{ old('description', $product->description) }}</textarea>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="advantages" class="form-label">Ưu điểm</label>
                                <textarea id="advantages" name="advantages" class="form-control" rows="4">{{ old('advantages', $product->advantages) }}</textarea>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="disadvantages" class="form-label">Nhược điểm</label>
                                <textarea id="disadvantages" name="disadvantages" class="form-control" rows="4">{{ old('disadvantages', $product->disadvantages) }}</textarea>
                            </div>
                        </div>
                        @if ($product->image)
                            <div class="mb-3">
                                <span class="form-label d-block">Ảnh hiện tại</span>
                                <img src="{{ asset('storage/'.$product->image) }}" alt="{{ $product->name }}" class="rounded" style="width: 150px; height: 150px; object-fit: cover;">
                            </div>
                        @endif
                        <div class="mb-3">
                            <label for="image" class="form-label">Ảnh sản phẩm mới</label>
                            <input id="image" name="image" type="file" class="form-control" accept="image/*">
                            <div class="form-text">Để trống nếu muốn giữ ảnh hiện tại. Tối đa 2 MB.</div>
                        </div>
                        @php
                            $offers = $product->marketplaceOffers->keyBy('marketplace');
                            $tiktokOffer = $offers->get('tiktok');
                            $shopeeOffer = $offers->get('shopee');
                            $otherOffer = $offers->get('other');
                        @endphp
                        <div class="marketplace-links mb-4">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <label class="form-label mb-0">Link tiếp thị liên kết và giá</label>
                                <span class="form-text m-0">Giá thấp nhất sẽ được hiển thị.</span>
                            </div>
                            <div class="marketplace-link-row">
                                <div><span class="marketplace-badge marketplace-tiktok">TikTok Shop</span></div>
                                <input type="url" class="form-control" name="tiktok_link" value="{{ old('tiktok_link', $tiktokOffer?->affiliate_url ?: $tiktokOffer?->product_url) }}" placeholder="https://shop.tiktok.com/...">
                                <input type="number" class="form-control" name="tiktok_price" value="{{ old('tiktok_price', $tiktokOffer?->price) }}" min="0" step="1" placeholder="Giá VNĐ">
                            </div>
                            <div class="marketplace-link-row">
                                <div><span class="marketplace-badge marketplace-shopee">Shopee</span></div>
                                <input type="url" class="form-control" name="shopee_link" value="{{ old('shopee_link', $shopeeOffer?->affiliate_url ?: $shopeeOffer?->product_url) }}" placeholder="https://shopee.vn/...">
                                <input type="number" class="form-control" name="shopee_price" value="{{ old('shopee_price', $shopeeOffer?->price) }}" min="0" step="1" placeholder="Giá VNĐ">
                            </div>
                            <div class="marketplace-link-row">
                                <input type="text" class="form-control marketplace-name" name="other_marketplace_name" value="{{ old('other_marketplace_name', $otherOffer?->title) }}" maxlength="40" placeholder="Tên sàn khác">
                                <input type="url" class="form-control" name="other_link" value="{{ old('other_link', $otherOffer?->affiliate_url ?: $otherOffer?->product_url) }}" placeholder="https://...">
                                <input type="number" class="form-control" name="other_price" value="{{ old('other_price', $otherOffer?->price) }}" min="0" step="1" placeholder="Giá VNĐ">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="category_id" class="form-label">Danh mục</label>
                                <select id="category_id" name="category_id" class="form-select" required>
                                    <option value="">Chọn danh mục</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="occasion_id" class="form-label">Dịp</label>
                                <select id="occasion_id" name="occasion_id" class="form-select">
                                    <option value="">Không chọn dịp</option>
                                    @foreach ($occasions as $occasion)
                                        <option value="{{ $occasion->id }}" @selected(old('occasion_id', $product->occasion_id) == $occasion->id)>{{ $occasion->name }}</option>
                                    @endforeach
                                </select>
                            </div>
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

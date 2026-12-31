@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h4 class="card-title">Quản lý sản phẩm</h4>
                        <p class="card-subtitle">Danh sách sản phẩm</p>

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

                        <form method="GET" action="{{ route('products') }}" class="row g-2 mt-2 mb-3">
                            <div class="col-md-4">
                                <input type="text" name="q" class="form-control" placeholder="Tìm theo tên hoặc mô tả" value="{{ $search ?? '' }}">
                            </div>
                            <div class="col-md-2">
                                <select name="category_id" class="form-select">
                                    <option value="">Tất cả danh mục</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" {{ (string) ($categoryFilter ?? '') === (string) $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="occasion_id" class="form-select">
                                    <option value="">Tất cả dịp</option>
                                    @foreach ($occasions as $occasion)
                                        <option value="{{ $occasion->id }}" {{ (string) ($occasionFilter ?? '') === (string) $occasion->id ? 'selected' : '' }}>
                                            {{ $occasion->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select name="status" class="form-select">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="1" {{ ($status ?? '') === '1' ? 'selected' : '' }}>Đang hiển thị</option>
                                    <option value="0" {{ ($status ?? '') === '0' ? 'selected' : '' }}>Đang ẩn</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">Lọc</button>
                                <a href="{{ route('products') }}" class="btn btn-light">Đặt lại</a>
                            </div>
                        </form>

                        <div class="table-responsive mt-4">
                            <table class="table mb-0 align-middle fs-3">
                                <thead>
                                    <tr>
                                        <th>Mã</th>
                                        <th>Ảnh</th>
                                        <th>Tên sản phẩm</th>
                                        <th>Mô tả</th>
                                        <th>Ưu điểm</th>
                                        <th>Nhược điểm</th>
                                        <th>Giá</th>
                                        <th>Dữ liệu sàn</th>
                                        <th>Đường dẫn liên kết</th>
                                        <th>Danh mục</th>
                                        <th>Dịp</th>
                                        <th>Trạng thái duyệt</th>
                                        <th>Hiển thị</th>
                                        <th>Thao tac</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($products as $product)
                                        <tr>
                                            <td>{{ $product->id }}</td>
                                            <td>
                                                @if ($product->image)
                                                    <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" width="56" class="rounded">
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $product->name }}</td>
                                            <td>{{ $product->description ?: '-' }}</td>
                                            <td>{{ \Illuminate\Support\Str::limit($product->advantages, 80, '...') ?: '-' }}</td>
                                            <td>{{ \Illuminate\Support\Str::limit($product->disadvantages, 80, '...') ?: '-' }}</td>
                                            <td>{{ $product->price !== null ? number_format((float) $product->price, 0, ',', '.') : '-' }}</td>
                                            <td>
                                                @forelse($product->marketplaceOffers as $offer)
                                                    <div class="mb-1">
                                                        <strong>{{ strtoupper($offer->marketplace) }}</strong>:
                                                        {{ $offer->price !== null ? number_format((float) $offer->price, 0, ',', '.') . ' ' . $offer->currency : '-' }}
                                                        · ★ {{ $offer->rating_average ?? '-' }} ({{ $offer->reviews_count ?? 0 }})
                                                    </div>
                                                @empty
                                                    <span class="text-muted">Chưa đồng bộ</span>
                                                @endforelse
                                            </td>
                                            <td>
                                                @if ($product->affiliate_link)
                                                    <a href="{{ $product->affiliate_link }}" target="_blank" rel="noopener noreferrer">Mở liên kết</a>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>{{ $product->category?->name ?: '-' }}</td>
                                            <td>{{ $product->occasion?->name ?: '-' }}</td>
                                            <td>
                                                @if($product->approval_status === 'pending')
                                                    <span class="badge bg-warning">Chờ duyệt</span>
                                                @elseif($product->approval_status === 'approved')
                                                    <span class="badge bg-success">Đã duyệt</span>
                                                @else
                                                    <span class="badge bg-danger">Từ chối</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($product->status)
                                                    <span class="badge bg-success">Bật</span>
                                                @else
                                                    <span class="badge bg-secondary">Tắt</span>
                                                @endif
                                            </td>
                                            <td>
                                                @php
                                                    $offerMap = $product->marketplaceOffers->keyBy('marketplace');
                                                    $fallbackHost = strtolower((string) parse_url($product->affiliate_link, PHP_URL_HOST));
                                                    $fallbackMarketplace = str_contains($fallbackHost, 'tiktok') ? 'tiktok'
                                                        : (str_contains($fallbackHost, 'shopee') ? 'shopee'
                                                        : (str_contains($fallbackHost, 'lazada') ? 'lazada'
                                                        : (str_contains($fallbackHost, 'tiki') ? 'tiki' : 'other')));
                                                @endphp
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-outline-primary mb-2"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editProductModal"
                                                    data-update-url="{{ route('products.update', $product) }}"
                                                    data-import-url="{{ route('products.marketplace-import', $product) }}"
                                                    data-name="{{ $product->name }}"
                                                    data-description="{{ $product->description }}"
                                                    data-advantages="{{ $product->advantages }}"
                                                    data-disadvantages="{{ $product->disadvantages }}"
                                                    data-tiktok-link="{{ $offerMap->get('tiktok')?->affiliate_url ?: ($fallbackMarketplace === 'tiktok' ? $product->affiliate_link : '') }}"
                                                    data-tiktok-price="{{ $offerMap->get('tiktok')?->price }}"
                                                    data-shopee-link="{{ $offerMap->get('shopee')?->affiliate_url ?: ($fallbackMarketplace === 'shopee' ? $product->affiliate_link : '') }}"
                                                    data-shopee-price="{{ $offerMap->get('shopee')?->price }}"
                                                    data-lazada-link="{{ $offerMap->get('lazada')?->affiliate_url ?: ($fallbackMarketplace === 'lazada' ? $product->affiliate_link : '') }}"
                                                    data-lazada-price="{{ $offerMap->get('lazada')?->price }}"
                                                    data-tiki-link="{{ $offerMap->get('tiki')?->affiliate_url ?: ($fallbackMarketplace === 'tiki' ? $product->affiliate_link : '') }}"
                                                    data-tiki-price="{{ $offerMap->get('tiki')?->price }}"
                                                    data-other-name="{{ $offerMap->get('other')?->title ?: ($fallbackMarketplace === 'other' ? 'Sàn khác' : '') }}"
                                                    data-other-link="{{ $offerMap->get('other')?->affiliate_url ?: ($fallbackMarketplace === 'other' ? $product->affiliate_link : '') }}"
                                                    data-other-price="{{ $offerMap->get('other')?->price ?: ($fallbackMarketplace === 'other' ? $product->price : '') }}"
                                                    data-category-id="{{ $product->category_id }}"
                                                    data-occasion-id="{{ $product->occasion_id }}"
                                                    data-status="{{ (int) $product->status }}"
                                                >
                                                    Sửa
                                                </button>
                                                @if($product->approval_status === 'pending')
                                                    <form method="POST" action="{{ route('products.approve', $product) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-success">Duyệt</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('products.reject', $product) }}" class="d-inline">
                                                        @csrf
                                                        <button type="submit" class="btn btn-sm btn-warning" onclick="return confirm('Từ chối sản phẩm này?')">Từ chối</button>
                                                    </form>
                                                @endif
                                                <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Xóa sản phẩm này?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">Xóa</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="14" class="text-center">Chưa có dữ liệu.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-3">
                            {{ $products->links() }}
                        </div>

                        <div class="modal fade" id="editProductModal" tabindex="-1" aria-labelledby="editProductModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-xl modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title" id="editProductModalLabel">Sửa thông tin sản phẩm</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <div class="modal-body">
                                        <form id="editProductForm" method="POST" enctype="multipart/form-data">
                                            @csrf
                                            @method('PUT')
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <label for="edit_product_name" class="form-label">Tên sản phẩm</label>
                                                    <input type="text" id="edit_product_name" name="name" class="form-control" maxlength="200" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="edit_product_category" class="form-label">Danh mục</label>
                                                    <select id="edit_product_category" name="category_id" class="form-select" required>
                                                        @foreach ($categories as $category)
                                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-12">
                                                    <label for="edit_product_description" class="form-label">Mô tả</label>
                                                    <textarea id="edit_product_description" name="description" class="form-control" rows="3"></textarea>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="edit_product_advantages" class="form-label">Ưu điểm</label>
                                                    <textarea id="edit_product_advantages" name="advantages" class="form-control" rows="3"></textarea>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="edit_product_disadvantages" class="form-label">Nhược điểm</label>
                                                    <textarea id="edit_product_disadvantages" name="disadvantages" class="form-control" rows="3"></textarea>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="edit_product_image" class="form-label">Ảnh sản phẩm</label>
                                                    <input type="file" id="edit_product_image" name="image" class="form-control" accept="image/*">
                                                    <div class="form-text">Để trống nếu không muốn thay ảnh.</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <label for="edit_product_occasion" class="form-label">Dịp</label>
                                                    <select id="edit_product_occasion" name="occasion_id" class="form-select">
                                                        <option value="">Chọn dịp</option>
                                                        @foreach ($occasions as $occasion)
                                                            <option value="{{ $occasion->id }}">{{ $occasion->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-6 d-flex align-items-end">
                                                    <div class="form-check mb-2">
                                                        <input type="checkbox" class="form-check-input" id="edit_product_status" name="status" value="1">
                                                        <label class="form-check-label" for="edit_product_status">Hiển thị</label>
                                                    </div>
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Giá và link theo sàn</label>
                                                    <div class="row g-2">
                                                        <div class="col-md-4">
                                                            <label for="edit_tiktok_link" class="form-label">TikTok Shop - link</label>
                                                            <input type="url" id="edit_tiktok_link" name="tiktok_link" class="form-control" placeholder="https://shop.tiktok.com/...">
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label for="edit_tiktok_price" class="form-label">Giá TikTok</label>
                                                            <input type="number" id="edit_tiktok_price" name="tiktok_price" class="form-control" step="1" min="0">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label for="edit_shopee_link" class="form-label">Shopee - link</label>
                                                            <input type="url" id="edit_shopee_link" name="shopee_link" class="form-control" placeholder="https://shopee.vn/...">
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label for="edit_shopee_price" class="form-label">Giá Shopee</label>
                                                            <input type="number" id="edit_shopee_price" name="shopee_price" class="form-control" step="1" min="0">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label for="edit_lazada_link" class="form-label">Lazada - link</label>
                                                            <input type="url" id="edit_lazada_link" name="lazada_link" class="form-control" placeholder="https://www.lazada.vn/...">
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label for="edit_lazada_price" class="form-label">Giá Lazada</label>
                                                            <input type="number" id="edit_lazada_price" name="lazada_price" class="form-control" step="1" min="0">
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label for="edit_tiki_link" class="form-label">Tiki - link</label>
                                                            <input type="url" id="edit_tiki_link" name="tiki_link" class="form-control" placeholder="https://tiki.vn/...">
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label for="edit_tiki_price" class="form-label">Giá Tiki</label>
                                                            <input type="number" id="edit_tiki_price" name="tiki_price" class="form-control" step="1" min="0">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label for="edit_other_name" class="form-label">Tên sàn khác</label>
                                                            <input type="text" id="edit_other_name" name="other_marketplace_name" class="form-control" maxlength="40" placeholder="Tên sàn">
                                                        </div>
                                                        <div class="col-md-7">
                                                            <label for="edit_other_link" class="form-label">Sàn khác - link</label>
                                                            <input type="url" id="edit_other_link" name="other_link" class="form-control" placeholder="https://...">
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label for="edit_other_price" class="form-label">Giá sàn khác</label>
                                                            <input type="number" id="edit_other_price" name="other_price" class="form-control" step="1" min="0">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="col-12 d-flex justify-content-end">
                                                    <button type="submit" class="btn btn-primary">Lưu thông tin</button>
                                                </div>
                                            </div>
                                        </form>

                                        <hr class="my-4">

                                        <form id="marketplaceImportForm" method="POST">
                                            @csrf
                                            <label for="marketplace_payload" class="form-label">Dữ liệu API hoặc nguồn cấp dữ liệu sàn (JSON)</label>
                                            <textarea id="marketplace_payload" name="payload" class="form-control mb-3" rows="5" required placeholder='{"offers":[{"marketplace":"shopee","external_product_id":"...","price":199000,"reviews":[]}]}'></textarea>
                                            <button type="submit" class="btn btn-outline-info">Nhập dữ liệu sàn</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-semibold mb-4">Thêm sản phẩm mới</h5>
                        <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data">
                            @csrf

                            <div class="mb-3">
                                <label for="name" class="form-label">Tên sản phẩm</label>
                                <input type="text" class="form-control" id="name" name="name" value="{{ old('name') }}" maxlength="200" required>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Mô tả</label>
                                <textarea name="description" id="description" class="form-control" rows="4">{{ old('description') }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label for="advantages" class="form-label">Ưu điểm</label>
                                <textarea name="advantages" id="advantages" class="form-control" rows="4">{{ old('advantages') }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label for="disadvantages" class="form-label">Nhược điểm</label>
                                <textarea name="disadvantages" id="disadvantages" class="form-control" rows="4">{{ old('disadvantages') }}</textarea>
                            </div>

                            <div class="mb-3">
                                <label for="image" class="form-label">Ảnh sản phẩm</label>
                                <input type="file" class="form-control" id="image" name="image" accept="image/*">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Giá và link theo sàn</label>
                                <div class="row g-2">
                                    <div class="col-md-5"><label for="tiktok_link" class="form-label">TikTok Shop - link</label><input type="url" id="tiktok_link" name="tiktok_link" class="form-control" value="{{ old('tiktok_link') }}" placeholder="https://shop.tiktok.com/..."></div>
                                    <div class="col-md-2"><label for="tiktok_price" class="form-label">Giá TikTok</label><input type="number" id="tiktok_price" name="tiktok_price" class="form-control" value="{{ old('tiktok_price') }}" step="1" min="0"></div>
                                    <div class="col-md-5"><label for="shopee_link" class="form-label">Shopee - link</label><input type="url" id="shopee_link" name="shopee_link" class="form-control" value="{{ old('shopee_link') }}" placeholder="https://shopee.vn/..."></div>
                                    <div class="col-md-2"><label for="shopee_price" class="form-label">Giá Shopee</label><input type="number" id="shopee_price" name="shopee_price" class="form-control" value="{{ old('shopee_price') }}" step="1" min="0"></div>
                                    <div class="col-md-5"><label for="lazada_link" class="form-label">Lazada - link</label><input type="url" id="lazada_link" name="lazada_link" class="form-control" value="{{ old('lazada_link') }}" placeholder="https://www.lazada.vn/..."></div>
                                    <div class="col-md-2"><label for="lazada_price" class="form-label">Giá Lazada</label><input type="number" id="lazada_price" name="lazada_price" class="form-control" value="{{ old('lazada_price') }}" step="1" min="0"></div>
                                    <div class="col-md-5"><label for="tiki_link" class="form-label">Tiki - link</label><input type="url" id="tiki_link" name="tiki_link" class="form-control" value="{{ old('tiki_link') }}" placeholder="https://tiki.vn/..."></div>
                                    <div class="col-md-2"><label for="tiki_price" class="form-label">Giá Tiki</label><input type="number" id="tiki_price" name="tiki_price" class="form-control" value="{{ old('tiki_price') }}" step="1" min="0"></div>
                                    <div class="col-md-3"><label for="other_marketplace_name" class="form-label">Tên sàn khác</label><input type="text" id="other_marketplace_name" name="other_marketplace_name" class="form-control" value="{{ old('other_marketplace_name') }}" maxlength="40" placeholder="Tên sàn"></div>
                                    <div class="col-md-5"><label for="other_link" class="form-label">Sàn khác - link</label><input type="url" id="other_link" name="other_link" class="form-control" value="{{ old('other_link') }}" placeholder="https://..."></div>
                                    <div class="col-md-2"><label for="other_price" class="form-label">Giá sàn khác</label><input type="number" id="other_price" name="other_price" class="form-control" value="{{ old('other_price') }}" step="1" min="0"></div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="category_id" class="form-label">Danh mục</label>
                                <select name="category_id" id="category_id" class="form-select" required>
                                    <option value="">Chọn danh mục</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" {{ (string) old('category_id') === (string) $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="occasion_id" class="form-label">Dịp</label>
                                <select name="occasion_id" id="occasion_id" class="form-select">
                                    <option value="">Chọn dịp</option>
                                    @foreach ($occasions as $occasion)
                                        <option value="{{ $occasion->id }}" {{ (string) old('occasion_id') === (string) $occasion->id ? 'selected' : '' }}>
                                            {{ $occasion->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="mb-3 form-check">
                                <input type="checkbox" class="form-check-input" id="status" name="status" value="1" {{ old('status') ? 'checked' : '' }}>
                                <label class="form-check-label" for="status">Hiển thị</label>
                            </div>

                            <button type="submit" class="btn btn-primary">Lưu sản phẩm</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('editProductModal');
        const editForm = document.getElementById('editProductForm');
        const importForm = document.getElementById('marketplaceImportForm');

        modal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            editForm.action = button.dataset.updateUrl;
            importForm.action = button.dataset.importUrl;

            editForm.elements.name.value = button.dataset.name || '';
            editForm.elements.description.value = button.dataset.description || '';
            editForm.elements.advantages.value = button.dataset.advantages || '';
            editForm.elements.disadvantages.value = button.dataset.disadvantages || '';
            editForm.elements.tiktok_link.value = button.dataset.tiktokLink || '';
            editForm.elements.tiktok_price.value = button.dataset.tiktokPrice || '';
            editForm.elements.shopee_link.value = button.dataset.shopeeLink || '';
            editForm.elements.shopee_price.value = button.dataset.shopeePrice || '';
            editForm.elements.lazada_link.value = button.dataset.lazadaLink || '';
            editForm.elements.lazada_price.value = button.dataset.lazadaPrice || '';
            editForm.elements.tiki_link.value = button.dataset.tikiLink || '';
            editForm.elements.tiki_price.value = button.dataset.tikiPrice || '';
            editForm.elements.other_marketplace_name.value = button.dataset.otherName || '';
            editForm.elements.other_link.value = button.dataset.otherLink || '';
            editForm.elements.other_price.value = button.dataset.otherPrice || '';
            editForm.elements.category_id.value = button.dataset.categoryId || '';
            editForm.elements.occasion_id.value = button.dataset.occasionId || '';
            editForm.elements.status.checked = button.dataset.status === '1';
            document.getElementById('marketplace_payload').value = '';
        });
    });
</script>
@endsection

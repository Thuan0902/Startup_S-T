@extends('Admin.layoutAdmin')

@section('Admin_content')
<div class="body-wrapper-inner">
    <div class="container-fluid">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Nhập dữ liệu từ JSON, CSV hoặc XLSX</h4>

                @if (session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.import.preview') }}" enctype="multipart/form-data" class="row g-3">
                    @csrf
                    <div class="col-md-4">
                        <label class="form-label">Loại dữ liệu</label>
                        <select name="entity" class="form-select" required>
                            <option value="categories">Danh mục</option>
                            <option value="occasions">Dịp</option>
                            <option value="products">Sản phẩm</option>
                            <option value="articles">Bài viết</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Tài liệu JSON, CSV hoặc XLSX</label>
                        <input type="file" name="file" class="form-control" accept=".json,.csv,.xlsx" required>
                    </div>
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Xem trước dữ liệu</button>
                    </div>
                </form>

                <hr>
                <h5>Cấu trúc JSON mẫu</h5>
<pre class="bg-light p-3"><code>{
  "categories": [
    {"name": "Điện tử", "description": "Thiết bị điện tử", "status": true}
  ],
  "occasions": [
    {"name": "Sinh nhật", "description": "Quà sinh nhật", "status": true}
  ],
  "products": [
    {
      "name": "Tai nghe",
      "description": "Tai nghe không dây",
      "advantages": "Pin lâu",
      "disadvantages": "Giá cao",
      "price": 500000,
      "affiliate_link": "https://example.com/product",
      "category_name": "Điện tử",
      "occasion_name": "Sinh nhật",
      "status": true
    }
  ],
  "articles": [
    {
      "title": "Gợi ý tai nghe",
      "description": "Bài gợi ý",
      "category_names": ["Điện tử"],
      "product_names": ["Tai nghe"],
      "occasion_name": "Sinh nhật",
      "status": true
    }
  ]
}</code></pre>
            </div>
        </div>
    </div>
</div>
@endsection

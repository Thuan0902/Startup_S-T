@extends('welcome')

@section('content')
<section class="container py-5">
    <div class="mx-auto" style="max-width: 900px;">
        <h1 class="mb-2">Danh sách yêu thích</h1>
        <p class="text-muted mb-4">Danh sách được chia sẻ bởi {{ $user->name }}.</p>

        <div class="row g-3">
            @forelse($favorites as $favorite)
                @php
                    $item = $favorite->favoriteable;
                    if ($item instanceof \App\Models\Product) {
                        $title = $item->name;
                        $image = $item->image ? asset('storage/' . $item->image) : asset('assets/img/img_h_2.jpg');
                        $url = route('product.show', $item);
                        $typeLabel = 'Sản phẩm';
                    } elseif ($item instanceof \App\Models\Article) {
                        $title = $item->title;
                        $imagePath = $item->images->first()?->image_path;
                        $image = $imagePath ? asset('storage/' . $imagePath) : asset('assets/img/img_h_2.jpg');
                        $url = route('article.show', $item);
                        $typeLabel = 'Bài viết';
                    } else {
                        $title = $item->name;
                        $image = asset('assets/img/img_h_2.jpg');
                        $url = route('occasions', ['occasion' => $item->id]);
                        $typeLabel = 'Dịp';
                    }
                @endphp
                <div class="col-md-6">
                    <a href="{{ $url }}" class="card h-100 text-decoration-none text-dark shadow-sm">
                        <img src="{{ $image }}" alt="{{ $title }}" class="card-img-top" style="height: 190px; object-fit: cover;">
                        <div class="card-body">
                            <span class="badge bg-light text-secondary mb-2">{{ $typeLabel }}</span>
                            <h2 class="h5 mb-0">{{ $title }}</h2>
                        </div>
                    </a>
                </div>
            @empty
                <div class="col-12">
                    <p class="text-muted">Danh sách này hiện chưa có mục yêu thích công khai.</p>
                </div>
            @endforelse
        </div>
    </div>
</section>
@endsection

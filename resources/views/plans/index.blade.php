@extends('welcome')

@section('content')
<section class="container py-5">
    <div class="text-center mb-5">
        <h1 class="mb-2">Gói đăng bài</h1>
        <p class="text-muted mb-0">Chọn gói phù hợp để đăng bài viết công khai ngay, không cần chờ duyệt.</p>
    </div>

    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @auth
        @if ($postingSummary && $postingSummary['subscription'])
            <div class="alert alert-info">
                Gói hiện tại: <strong>{{ $postingSummary['plan']->name }}</strong>.
                @if ($postingSummary['unlimited'])
                    Không giới hạn bài đăng
                @else
                    Đã dùng {{ $postingSummary['used_posts'] }}/{{ $postingSummary['post_limit'] }} bài
                @endif
                (hết hạn {{ $postingSummary['subscription']->ends_at->format('d/m/Y') }})
                @if ($postingSummary['upcoming_subscription'])
                    <span class="d-block mt-1">Gói kế tiếp bắt đầu {{ $postingSummary['upcoming_subscription']->starts_at->format('d/m/Y') }}.</span>
                @endif
            </div>
        @endif
    @endauth

    <div class="row g-4 justify-content-center">
        @foreach ($plans as $plan)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm {{ $plan->code === 'plus' ? 'border-primary' : 'border-0' }}">
                    <div class="card-body d-flex flex-column p-4">
                        <h2 class="h4">{{ $plan->name }}</h2>
                        <div class="display-6 fw-bold my-3">
                            {{ $plan->price_vnd === 0 ? 'Miễn phí' : number_format($plan->price_vnd, 0, ',', '.').' đ' }}
                        </div>
                        <p class="text-muted">
                            @if ($plan->code === 'free')
                                Không bao gồm quyền đăng bài.
                            @elseif ($plan->post_limit === null)
                                Đăng bài không giới hạn trong {{ $plan->duration_value }} năm.
                            @else
                                Tối đa {{ $plan->post_limit }} bài trong {{ $plan->duration_value }} ngày.
                            @endif
                        </p>
                        <ul class="list-unstyled mb-4">
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Đăng bài công khai ngay</li>
                            <li><i class="bi bi-check-circle text-success me-2"></i>Không tự động gia hạn</li>
                        </ul>
                        <div class="mt-auto">
                            @if ($plan->code === 'free')
                                <span class="btn btn-outline-secondary w-100 disabled">Gói mặc định</span>
                            @elseif (Auth::check())
                                <form method="POST" action="{{ route('plans.checkout', $plan) }}">
                                    @csrf
                                    <button type="submit" class="btn {{ $plan->code === 'plus' ? 'btn-primary' : 'btn-outline-primary' }} w-100">
                                        Chuyển khoản VietQR
                                    </button>
                                </form>
                            @else
                                <a href="{{ route('login') }}" class="btn btn-primary w-100">Đăng nhập để mua gói</a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <p class="text-muted small text-center mt-4 mb-0">
        Quyền đăng bài chỉ được kích hoạt sau khi quản trị viên đối chiếu tiền vào tài khoản. Các gói mua nối tiếp bắt đầu sau khi gói đang có kết thúc.
    </p>
</section>
@endsection

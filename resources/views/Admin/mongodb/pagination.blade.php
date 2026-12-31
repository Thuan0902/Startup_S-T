@php
    $lastPage = (int) ceil($page['total'] / $page['per_page']);
@endphp
@if ($lastPage > 1)
    <nav class="d-flex justify-content-between" aria-label="Phân trang">
        @if ($page['page'] > 1)
            <a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['page' => $page['page'] - 1]) }}">Trước</a>
        @else
            <span></span>
        @endif
        <span class="align-self-center">Trang {{ $page['page'] }} / {{ $lastPage }}</span>
        @if ($page['page'] < $lastPage)
            <a class="btn btn-outline-secondary" href="{{ request()->fullUrlWithQuery(['page' => $page['page'] + 1]) }}">Sau</a>
        @endif
    </nav>
@endif

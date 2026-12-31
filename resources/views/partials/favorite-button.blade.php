@php($favoriteButtonWidth = ($favoriteFullWidth ?? false) ? 'd-block w-100' : 'd-inline-block')

@auth
    <form method="POST" action="{{ route('favorites.store') }}" class="{{ $favoriteButtonWidth }}">
        @csrf
        <input type="hidden" name="type" value="{{ $favoriteType }}">
        <input type="hidden" name="id" value="{{ $favoriteItem->id }}">
        <button type="submit" class="btn btn-sm btn-danger mt-2 {{ ($favoriteFullWidth ?? false) ? 'w-100' : '' }}">Thêm vào yêu thích</button>
    </form>
@else
    <a href="{{ route('login') }}" class="btn btn-sm btn-danger mt-2 {{ $favoriteButtonWidth }}">Đăng nhập để lưu yêu thích</a>
@endauth

<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Favorite;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class FavoriteController extends Controller
{
    private const FAVORITABLE_TYPES = [
        'product' => Product::class,
        'article' => Article::class,
        'occasion' => Occasion::class,
    ];

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'string', 'in:product,article,occasion'],
            'id' => ['required', 'integer', 'min:1'],
        ]);

        $modelClass = self::FAVORITABLE_TYPES[$validated['type']];
        $favoriteable = $modelClass::query()->findOrFail($validated['id']);
        abort_unless($this->isPublic($favoriteable), 404);

        $request->user()->favorites()->firstOrCreate([
            'favoriteable_type' => $modelClass,
            'favoriteable_id' => $favoriteable->getKey(),
        ]);

        return back()->with('success', 'Đã thêm vào danh sách yêu thích.');
    }

    public function destroy(Request $request, Favorite $favorite)
    {
        $request->user()->favorites()->whereKey($favorite->getKey())->firstOrFail()->delete();

        return back()->with('success', 'Đã xóa khỏi danh sách yêu thích.');
    }

    public function createShareLink(Request $request)
    {
        $user = $request->user();
        if (! $user->favorite_share_token) {
            $user->favorite_share_token = Str::random(48);
            $user->save();
        }

        return redirect()->route('profile')->with('success', 'Liên kết chia sẻ danh sách yêu thích đã sẵn sàng.');
    }

    public function shared(string $token)
    {
        $user = User::where('favorite_share_token', $token)->firstOrFail();
        $favorites = $user->favorites()
            ->with('favoriteable')
            ->latest()
            ->get()
            ->filter(fn (Favorite $favorite) => $favorite->favoriteable && $this->isPublic($favorite->favoriteable))
            ->values();

        return view('favorites.shared', compact('user', 'favorites'));
    }

    private function isPublic($favoriteable): bool
    {
        if ($favoriteable instanceof Product || $favoriteable instanceof Article) {
            return (bool) $favoriteable->status && $favoriteable->approval_status === 'approved';
        }

        return $favoriteable instanceof Occasion && (bool) $favoriteable->status;
    }
}

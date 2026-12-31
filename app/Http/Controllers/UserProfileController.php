<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\MarketplaceOffer;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\User;
use App\Services\ArticleProductTrackingService;
use App\Services\MarketplaceCatalogImporter;
use App\Services\PostingEntitlementService;
use App\Services\SubscriptionPaymentService;
use App\Services\TikTokShopProductLinkService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UserProfileController extends Controller
{
    public function show(User $user = null)
    {
        if (!$user) {
            $user = Auth::user();
        }

        if (!$user) {
            return redirect()->route('login');
        }

        $isOwner = (int) $user->id === (int) Auth::id();

        $articles = $user->articles()
            ->with(['category', 'images', 'products', 'user'])
            ->when(! $isOwner, fn ($query) => $query->where('status', 1)->where('approval_status', 'approved'))
            ->latest()
            ->paginate(10);

        $products = $user->products()
            ->with(['category', 'marketplaceOffers'])
            ->when(! $isOwner, fn ($query) => $query->where('status', 1)->where('approval_status', 'approved'))
            ->latest()
            ->paginate(10);

        $postingSummary = $isOwner
            ? app(PostingEntitlementService::class)->summary($user)
            : null;

        $favorites = null;
        $favoriteShareUrl = null;
        if ($isOwner) {
            $favorites = $user->favorites()
                ->with('favoriteable')
                ->latest()
                ->paginate(12, ['*'], 'favorites_page');
            $favorites->setCollection(
                $favorites->getCollection()
                    ->filter(fn ($favorite) => $favorite->favoriteable && $this->isPublicFavorite($favorite->favoriteable))
                    ->values()
            );
            $favoriteShareUrl = $user->favorite_share_token
                ? route('favorites.shared', $user->favorite_share_token)
                : null;
        }

        return view('profile', compact('user', 'isOwner', 'articles', 'products', 'postingSummary', 'favorites', 'favoriteShareUrl'));
    }

    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'max:2048'],
        ]);

        $oldAvatar = $user->avatar;
        if ($request->hasFile('avatar')) {
            $validated['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $user->update($validated);

        if ($request->hasFile('avatar') && $oldAvatar && ! filter_var($oldAvatar, FILTER_VALIDATE_URL)) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return redirect()->route('profile')->with('success', 'Thông tin hồ sơ đã được cập nhật.');
    }

    public function createArticle(PostingEntitlementService $entitlements)
    {
        $user = Auth::user();

        $postingSummary = $entitlements->summary($user);
        if (! $postingSummary['can_publish']) {
            return redirect()->route('plans.index')->with('error', 'Bạn cần gói Pro hoặc Plus còn lượt đăng để tạo bài viết.');
        }

        $categories = Category::orderBy('name')->get();
        $occasions = Occasion::orderBy('name')->get();
        $userProducts = $user->products()->where('approval_status', 'approved')->get();

        return view('user.create-article', compact('categories', 'occasions', 'userProducts', 'postingSummary'));
    }

    public function editArticle(Article $article)
    {
        abort_unless((int) $article->user_id === (int) Auth::id(), 404);

        $article->load(['categories', 'products', 'images']);
        $categories = Category::orderBy('name')->get();
        $occasions = Occasion::orderBy('name')->get();
        $attachedProductIds = $article->products->pluck('id')->all();
        $userProducts = Auth::user()->products()
            ->where(function ($query) use ($attachedProductIds) {
                $query->where('approval_status', 'approved')
                    ->orWhereIn('id', $attachedProductIds);
            })
            ->orderBy('name')
            ->get();

        return view('user.edit-article', compact('article', 'categories', 'occasions', 'userProducts'));
    }

    public function storeArticle(
        Request $request,
        TikTokShopProductLinkService $tiktokLinks,
        ArticleProductTrackingService $tracking,
        PostingEntitlementService $entitlements
    ) {
        $user = Auth::user();

        if (! $entitlements->summary($user)['can_publish']) {
            return redirect()->route('plans.index')->with('error', 'Bạn cần gói Pro hoặc Plus còn lượt đăng để tạo bài viết.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'tiktok_product_urls' => ['nullable', 'string', 'max:10000'],
            'occasion_id' => ['nullable', 'integer', 'exists:occasions,id'],
            'images' => ['nullable', 'array', 'max:3'],
            'images.*' => ['image', 'max:2048'],
        ]);

        // Kiểm tra sản phẩm có phải của user không
        if (!empty($validated['product_ids'])) {
            $userProductIds = $user->products()->pluck('id')->toArray();
            $invalidProducts = array_diff($validated['product_ids'], $userProductIds);
            if (!empty($invalidProducts)) {
                return back()->withErrors(['product_ids' => 'Bạn chỉ có thể chọn sản phẩm của mình.']);
            }
        }

        $categoryIds = $validated['category_ids'] ?? [];
        $productIds = $validated['product_ids'] ?? [];
        $parsedTikTokLinks = $tiktokLinks->parseLinks($validated['tiktok_product_urls'] ?? null);

        $article = DB::transaction(function () use ($validated, $categoryIds, $productIds, $parsedTikTokLinks, $user, $tiktokLinks, $tracking, $entitlements) {
            $article = Article::create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'status' => 1,
                'approval_status' => 'approved',
                'user_id' => $user->id,
                'category_id' => $categoryIds[0] ?? null,
                'product_id' => $productIds[0] ?? null,
                'occasion_id' => $validated['occasion_id'] ?? null,
            ]);

            $article->categories()->sync($categoryIds);
            $article->products()->sync($productIds);
            $tiktokLinks->attachToArticle($article, $parsedTikTokLinks, $categoryIds[0] ?? null, (int) $user->id);
            $entitlements->reserveArticlePost($user, $article);
            $tracking->reconcileProducts($article->products()->pluck('products.id')->all());

            return $article;
        });

        if ($request->hasFile('images')) {
            $this->storeArticleImages($article, $request);
        }

        return redirect()->route('profile')->with('success', 'Bài viết đã được đăng công khai.');
    }

    public function updateArticle(
        Request $request,
        Article $article,
        ArticleProductTrackingService $tracking
    ) {
        abort_unless((int) $article->user_id === (int) Auth::id(), 404);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'product_ids' => ['nullable', 'array'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'occasion_id' => ['nullable', 'integer', 'exists:occasions,id'],
            'images' => ['nullable', 'array', 'max:3'],
            'images.*' => ['image', 'max:2048'],
        ]);

        $categoryIds = $validated['category_ids'] ?? [];
        $productIds = $validated['product_ids'] ?? [];
        if ($productIds !== []) {
            $ownedProductIds = Auth::user()->products()->whereIn('id', $productIds)->pluck('id')->all();
            if (count($ownedProductIds) !== count(array_unique($productIds))) {
                return back()->withErrors(['product_ids' => 'Bạn chỉ có thể chọn sản phẩm của mình.'])->withInput();
            }
        }

        $previousProductIds = $article->products()->pluck('products.id')->all();
        $article->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category_id' => $categoryIds[0] ?? null,
            'product_id' => $productIds[0] ?? null,
            'occasion_id' => $validated['occasion_id'] ?? null,
        ]);
        $article->categories()->sync($categoryIds);
        $article->products()->sync($productIds);
        $tracking->reconcileProducts(array_merge($previousProductIds, $productIds));

        if ($request->hasFile('images')) {
            foreach ($article->images as $image) {
                Storage::disk('public')->delete($image->image_path);
            }
            $article->images()->delete();
            $this->storeArticleImages($article, $request);
        }

        return redirect()->route('profile')->with('success', 'Bài viết của bạn đã được cập nhật.');
    }

    public function deleteArticle(Article $article, ArticleProductTrackingService $tracking)
    {
        abort_unless((int) $article->user_id === (int) Auth::id(), 404);

        $productIds = $article->products()->pluck('products.id')->all();
        foreach ($article->images as $image) {
            Storage::disk('public')->delete($image->image_path);
        }
        $article->delete();
        $tracking->reconcileProducts($productIds);

        return redirect()->route('profile')->with('success', 'Bài viết của bạn đã được xóa.');
    }

    public function createProduct(PostingEntitlementService $entitlements)
    {
        $user = Auth::user();

        if (! $entitlements->summary($user)['can_create_product']) {
            return redirect()->route('plans.index')->with('error', 'Bạn cần gói Pro hoặc Plus còn hiệu lực để tạo sản phẩm.');
        }

        $categories = Category::orderBy('name')->get();
        $occasions = Occasion::orderBy('name')->get();

        return view('user.create-product', compact('categories', 'occasions'));
    }

    public function editProduct(Product $product)
    {
        abort_unless((int) $product->user_id === (int) Auth::id(), 404);

        $product->load('marketplaceOffers');
        $categories = Category::orderBy('name')->get();
        $occasions = Occasion::orderBy('name')->get();

        return view('user.edit-product', compact('product', 'categories', 'occasions'));
    }

    public function updateProduct(
        Request $request,
        Product $product,
        MarketplaceCatalogImporter $marketplaceImporter,
        TikTokShopProductLinkService $tiktokLinks
    ) {
        abort_unless((int) $product->user_id === (int) Auth::id(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'advantages' => ['nullable', 'string'],
            'disadvantages' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'occasion_id' => ['nullable', 'integer', 'exists:occasions,id'],
            'tiktok_link' => ['nullable', 'url', 'max:2048'],
            'shopee_link' => ['nullable', 'url', 'max:2048'],
            'other_link' => ['nullable', 'url', 'max:2048'],
            'other_marketplace_name' => ['nullable', 'string', 'max:40'],
            'tiktok_price' => ['nullable', 'numeric', 'min:0'],
            'shopee_price' => ['nullable', 'numeric', 'min:0'],
            'other_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $preparedOffers = $this->prepareMarketplaceOffers($validated, $tiktokLinks, $product);

        $oldImage = $product->image;
        $newImage = null;
        if ($request->hasFile('image')) {
            $newImage = $request->file('image')->store('products', 'public');
            $validated['image'] = $newImage;
        }

        try {
            DB::transaction(function () use ($product, $validated, $preparedOffers, $marketplaceImporter) {
                $product->update(array_merge($validated, [
                    'status' => true,
                    'approval_status' => 'approved',
                ]));

                $keptKeys = collect($preparedOffers)
                    ->map(fn ($offer) => $offer['marketplace'].':'.$offer['external_product_id'])
                    ->all();

                $product->marketplaceOffers()
                    ->whereIn('marketplace', ['tiktok', 'shopee', 'other'])
                    ->get()
                    ->each(function (MarketplaceOffer $offer) use ($keptKeys) {
                        if (! in_array($offer->marketplace.':'.$offer->external_product_id, $keptKeys, true)) {
                            $offer->delete();
                        }
                    });

                if ($preparedOffers !== []) {
                    $marketplaceImporter->import($product, [
                        'offers' => $preparedOffers,
                    ]);
                }

                $lowestPrice = $product->marketplaceOffers()->whereNotNull('price')->min('price');
                $product->update(['price' => $lowestPrice ?? $product->price]);
            });
        } catch (\Throwable $e) {
            if ($newImage) {
                Storage::disk('public')->delete($newImage);
            }

            throw $e;
        }

        if ($newImage && $oldImage) {
            Storage::disk('public')->delete($oldImage);
        }

        return redirect()->route('profile')->with('success', 'Sản phẩm của bạn đã được cập nhật.');
    }

    public function deleteProduct(Product $product)
    {
        abort_unless((int) $product->user_id === (int) Auth::id(), 404);

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }
        Article::where('product_id', $product->id)->update(['product_id' => null]);
        $product->delete();

        return redirect()->route('profile')->with('success', 'Sản phẩm của bạn đã được xóa.');
    }

    public function storeProduct(
        Request $request,
        MarketplaceCatalogImporter $marketplaceImporter,
        PostingEntitlementService $entitlements,
        TikTokShopProductLinkService $tiktokLinks
    ) {
        $user = Auth::user();

        if (! $entitlements->summary($user)['can_create_product']) {
            return redirect()->route('plans.index')->with('error', 'Bạn cần gói Pro hoặc Plus còn hiệu lực để tạo sản phẩm.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'advantages' => ['nullable', 'string'],
            'disadvantages' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'tiktok_link' => ['nullable', 'url', 'max:2048', 'required_without_all:shopee_link,other_link'],
            'shopee_link' => ['nullable', 'url', 'max:2048', 'required_without_all:tiktok_link,other_link'],
            'other_link' => ['nullable', 'url', 'max:2048', 'required_without_all:tiktok_link,shopee_link'],
            'other_marketplace_name' => ['nullable', 'string', 'max:40'],
            'tiktok_price' => ['nullable', 'numeric', 'min:0', 'required_with:tiktok_link'],
            'shopee_price' => ['nullable', 'numeric', 'min:0', 'required_with:shopee_link'],
            'other_price' => ['nullable', 'numeric', 'min:0', 'required_with:other_link'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'occasion_id' => ['nullable', 'integer', 'exists:occasions,id'],
        ]);

        $preparedOffers = $this->prepareMarketplaceOffers($validated, $tiktokLinks);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $fallbackLink = $preparedOffers[0]['affiliate_url'] ?? null;
        $lowestPrice = collect($preparedOffers)->pluck('price')->filter(fn ($price) => $price !== null)->min();

        try {
            DB::transaction(function () use ($validated, $preparedOffers, $imagePath, $fallbackLink, $lowestPrice, $user, $marketplaceImporter) {
                $product = Product::create([
                    'name' => $validated['name'],
                    'description' => $validated['description'] ?? null,
                    'advantages' => $validated['advantages'] ?? null,
                    'disadvantages' => $validated['disadvantages'] ?? null,
                    'price' => $lowestPrice,
                    'image' => $imagePath,
                    'affiliate_link' => $fallbackLink && strlen($fallbackLink) <= 255 ? $fallbackLink : null,
                    'category_id' => $validated['category_id'] ?? null,
                    'occasion_id' => $validated['occasion_id'] ?? null,
                    'status' => 1,
                    'approval_status' => 'approved',
                    'user_id' => $user->id,
                    'views' => 0,
                ]);

                $marketplaceImporter->import($product, [
                    'offers' => $preparedOffers,
                ]);
            });
        } catch (\Throwable $e) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $e;
        }

        return redirect()->route('profile')->with('success', 'Sản phẩm đã được đăng công khai.');
    }

    private function prepareMarketplaceOffers(
        array $validated,
        TikTokShopProductLinkService $tiktokLinks,
        ?Product $product = null
    ): array {
        $links = collect([
            ['marketplace' => 'tiktok', 'link' => $validated['tiktok_link'] ?? null, 'price' => $validated['tiktok_price'] ?? null],
            ['marketplace' => 'shopee', 'link' => $validated['shopee_link'] ?? null, 'price' => $validated['shopee_price'] ?? null],
            ['marketplace' => 'other', 'link' => $validated['other_link'] ?? null, 'price' => $validated['other_price'] ?? null],
        ])->filter(fn ($item) => ! empty($item['link']))->values();

        $existingOffers = $product
            ? $product->marketplaceOffers()
                ->whereIn('marketplace', ['tiktok', 'shopee', 'other'])
                ->get()
                ->keyBy(fn (MarketplaceOffer $offer) => $offer->marketplace.':'.$offer->external_product_id)
            : collect();

        $preparedOffers = $links->map(function ($item) use ($validated, $tiktokLinks, $existingOffers) {
            $link = $item['link'];
            $externalId = hash('sha256', $link);

            if ($item['marketplace'] === 'tiktok') {
                try {
                    $externalId = $tiktokLinks->parseLink($link)['product_id'];
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages([
                        'tiktok_link' => $e->errors()['tiktok_product_urls'] ?? ['Liên kết TikTok Shop không hợp lệ.'],
                    ]);
                }
            }

            $existing = $existingOffers->get($item['marketplace'].':'.$externalId);

            return [
                'marketplace' => $item['marketplace'],
                'external_product_id' => $externalId,
                'title' => $item['marketplace'] === 'other'
                    ? ($validated['other_marketplace_name'] ?? null)
                    : $existing?->title,
                'product_url' => $link,
                'affiliate_url' => $link,
                'price' => $item['price'],
                'currency' => 'VND',
            ];
        })->all();

        foreach ($preparedOffers as $offer) {
            $query = MarketplaceOffer::where('marketplace', $offer['marketplace'])
                ->where('external_product_id', $offer['external_product_id']);

            if ($product) {
                $query->where('product_id', '!=', $product->id);
            }

            if ($query->exists()) {
                throw ValidationException::withMessages([
                    $offer['marketplace'].'_link' => 'Liên kết sản phẩm này đã thuộc về một sản phẩm khác.',
                ]);
            }
        }

        return $preparedOffers;
    }

    private function storeArticleImages($article, $request)
    {
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $file) {
                $path = $file->store('articles', 'public');

                $article->images()->create([
                    'image_path' => $path,
                    'sort_order' => $index,
                ]);
            }
        }
    }

    private function isPublicFavorite($favoriteable): bool
    {
        if ($favoriteable instanceof Product || $favoriteable instanceof Article) {
            return (bool) $favoriteable->status && $favoriteable->approval_status === 'approved';
        }

        return $favoriteable instanceof Occasion && (bool) $favoriteable->status;
    }
}

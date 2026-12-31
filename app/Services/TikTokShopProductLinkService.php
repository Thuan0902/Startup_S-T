<?php

namespace App\Services;

use App\Models\Article;
use App\Models\MarketplaceOffer;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TikTokShopProductLinkService
{
    private const ALLOWED_HOSTS = [
        'tiktok.com',
        'www.tiktok.com',
        'shop.tiktok.com',
        'm.tiktok.com',
    ];

    public function parseLinks(?string $input): array
    {
        $urls = preg_split('/[\r\n,]+/', trim((string) $input), -1, PREG_SPLIT_NO_EMPTY);
        $products = [];

        foreach ($urls as $url) {
            $url = trim($url);
            $products[] = $this->parseLink($url);
            if (count($products) > 20) {
                throw ValidationException::withMessages(['tiktok_product_urls' => 'Mỗi bài viết chỉ được thêm tối đa 20 link sản phẩm.']);
            }
        }

        return collect($products)->unique('product_id')->values()->all();
    }

    public function parseLink(string $url): array
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw ValidationException::withMessages(['tiktok_product_urls' => 'Liên kết TikTok Shop không hợp lệ.']);
        }

        $parts = parse_url($url);
        $host = strtolower($parts['host'] ?? '');
        if (
            ($parts['scheme'] ?? '') !== 'https'
            || ! in_array($host, self::ALLOWED_HOSTS, true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || (isset($parts['port']) && (int) $parts['port'] !== 443)
        ) {
            throw ValidationException::withMessages(['tiktok_product_urls' => 'Chỉ chấp nhận liên kết HTTPS từ domain TikTok Shop đã cho phép.']);
        }

        $path = $parts['path'] ?? '';
        $productId = null;
        if (preg_match('~/(?:view/)?product/(\d{6,30})(?:/|$)~i', $path, $match)) {
            $productId = $match[1];
        } elseif (! empty($parts['query'])) {
            parse_str($parts['query'], $query);
            $candidate = $query['product_id'] ?? $query['productId'] ?? null;
            if (is_string($candidate) && preg_match('/\A\d{6,30}\z/', $candidate)) {
                $productId = $candidate;
            }
        }

        if ($productId === null) {
            throw ValidationException::withMessages([
                'tiktok_product_urls' => 'Không trích xuất được Product ID. Link rút gọn chưa được hỗ trợ; hãy dùng link sản phẩm đầy đủ từ TikTok Shop.',
            ]);
        }

        return [
            'platform' => 'tiktok',
            'product_id' => $productId,
            'submitted_url' => $url,
        ];
    }

    public function attachToArticle(Article $article, array $parsedLinks, ?int $categoryId, int $userId): void
    {
        foreach ($parsedLinks as $link) {
            $offer = MarketplaceOffer::where('marketplace', 'tiktok')
                ->where('external_product_id', $link['product_id'])
                ->first();

            if ($offer) {
                $product = $offer->product;
            } else {
                if ($categoryId === null) {
                    throw ValidationException::withMessages([
                        'category_ids' => 'Hãy chọn ít nhất một danh mục để tạo sản phẩm từ link TikTok Shop mới.',
                    ]);
                }

                try {
                    $product = DB::transaction(function () use ($link, $categoryId, $userId) {
                        $existingOffer = MarketplaceOffer::where('marketplace', 'tiktok')
                            ->where('external_product_id', $link['product_id'])
                            ->first();
                        if ($existingOffer) {
                            return $existingOffer->product;
                        }

                        $product = Product::create([
                            'name' => 'TikTok Shop product '.$link['product_id'],
                            'description' => 'Đang chờ nguồn dữ liệu sản phẩm được cấp phép.',
                            'price' => null,
                            'category_id' => $categoryId,
                            'status' => 1,
                            'approval_status' => 'approved',
                            'user_id' => $userId,
                            'views' => 0,
                        ]);

                        MarketplaceOffer::create([
                            'product_id' => $product->id,
                            'marketplace' => 'tiktok',
                            'external_product_id' => $link['product_id'],
                            'product_url' => $link['submitted_url'],
                            'affiliate_url' => $link['submitted_url'],
                            'currency' => 'VND',
                            'sync_status' => 'waiting_for_source',
                            'tracking_enabled' => false,
                            'tracking_status' => 'pending_review',
                        ]);

                        return $product;
                    });
                } catch (QueryException $exception) {
                    $offer = MarketplaceOffer::where('marketplace', 'tiktok')
                        ->where('external_product_id', $link['product_id'])
                        ->first();
                    if (! $offer) {
                        throw $exception;
                    }
                    $product = $offer->product;
                }
            }

            $article->products()->syncWithoutDetaching([
                $product->id => ['submitted_url' => $link['submitted_url']],
            ]);
        }
    }
}

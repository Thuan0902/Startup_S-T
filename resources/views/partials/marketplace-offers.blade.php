@php
    $offers = $product->marketplaceOffers
        ->filter(fn ($offer) => $offer->price !== null && ! $offer->mock_data)
        ->sortBy('price')
        ->values();
    $cheapestOffer = $offers->first();
    $marketplaceLabels = ['tiktok' => 'TikTok Shop', 'shopee' => 'Shopee', 'lazada' => 'Lazada', 'tiki' => 'Tiki'];
    $showOfferLinks = $showOfferLinks ?? true;

    if (! $cheapestOffer && $product->price !== null) {
        $affiliateUrl = $product->display_affiliate_url;
        $urlHost = $affiliateUrl ? parse_url($affiliateUrl, PHP_URL_HOST) : '';
        $urlHost = strtolower((string) $urlHost);
        $fallbackMarketplace = 'other';
        if (str_contains($urlHost, 'tiktok')) {
            $fallbackMarketplace = 'tiktok';
        } elseif (str_contains($urlHost, 'shopee')) {
            $fallbackMarketplace = 'shopee';
        } elseif (str_contains($urlHost, 'lazada')) {
            $fallbackMarketplace = 'lazada';
        } elseif (str_contains($urlHost, 'tiki')) {
            $fallbackMarketplace = 'tiki';
        }

        $fallbackOffer = (object) [
            'id' => null,
            'marketplace' => $fallbackMarketplace,
            'title' => 'Sàn khác',
            'price' => $product->price,
            'affiliate_url' => $affiliateUrl,
            'product_url' => $affiliateUrl,
        ];
        $offers = collect([$fallbackOffer]);
        $cheapestOffer = $fallbackOffer;
    }
@endphp

@if ($cheapestOffer)
    <div class="marketplace-comparison">
        <div class="best-price-label">
            <span>Giá tốt nhất</span>
            <strong>{{ $marketplaceLabels[$cheapestOffer->marketplace] ?? ($cheapestOffer->title ?: 'Sàn khác') }} · {{ number_format((float) $cheapestOffer->price, 0, ',', '.') }}đ</strong>
        </div>
        @if ($offers->count() >= 1)
            <div class="marketplace-offer-list">
                @foreach ($offers as $offer)
                    @php $label = $marketplaceLabels[$offer->marketplace] ?? ($offer->title ?: 'Sàn khác'); @endphp
                    @if ($showOfferLinks && ($offer->affiliate_url || $offer->product_url))
                        <a href="{{ $offer->affiliate_url ?: $offer->product_url }}" target="_blank" rel="noopener noreferrer" class="marketplace-offer {{ $offer->id === $cheapestOffer->id ? 'is-cheapest' : '' }}">{{ $label }} · {{ number_format((float) $offer->price, 0, ',', '.') }}đ</a>
                    @else
                        <span class="marketplace-offer {{ $offer->id === $cheapestOffer->id ? 'is-cheapest' : '' }}">{{ $label }} · {{ number_format((float) $offer->price, 0, ',', '.') }}đ</span>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
@endif

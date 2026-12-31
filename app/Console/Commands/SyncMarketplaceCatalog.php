<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\MarketplaceCatalogImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncMarketplaceCatalog extends Command
{
    protected $signature = 'marketplace:sync {--product= : Product ID} {--endpoint= : Authorised API/feed endpoint}';
    protected $description = 'Sync marketplace prices and reviews from an authorised normalized API/feed';

    public function handle(MarketplaceCatalogImporter $importer): int
    {
        $endpoint = $this->option('endpoint') ?: config('marketplaces.catalog_endpoint');
        if (! $endpoint) {
            $this->error('Chưa có MARKETPLACE_CATALOG_ENDPOINT hoặc --endpoint.');
            return self::FAILURE;
        }

        $products = Product::query()
            ->when($this->option('product'), fn ($query, $id) => $query->whereKey($id))
            ->get();

        foreach ($products as $product) {
            try {
                $response = Http::acceptJson()->timeout(20)
                    ->when(config('marketplaces.api_token'), fn ($http, $token) => $http->withToken($token))
                    ->get($endpoint, ['product_id' => $product->id, 'affiliate_link' => $product->affiliate_link]);
                $response->throw();
                $importer->import($product, $response->json());
                $this->info("Product {$product->id} synchronized.");
            } catch (\Throwable $exception) {
                $product->marketplaceOffers()->update(['last_failed_at' => now(), 'last_sync_error' => $exception->getMessage()]);
                report($exception);
                $this->error("Product {$product->id}: {$exception->getMessage()}");
            }
        }

        return self::SUCCESS;
    }
}

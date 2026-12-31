<?php

namespace App\Providers;

use App\Models\PageContent;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use MongoDB\Client;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(Client::class, static function ($app): Client {
            $config = $app['config'];
            $uri = $config->get('mongodb.uri');
            $options = $config->get('mongodb.options', []);

            if (!is_string($uri) || trim($uri) === '') {
                throw new \LogicException('The MONGODB_URI environment variable must be configured.');
            }

            if (!is_array($options)) {
                throw new \LogicException('The MongoDB connection options must be an array.');
            }

            return new Client($uri, $options);
        });
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Paginator::useBootstrapFive();
        RateLimiter::for('price-sync', function () {
            return Limit::perMinute((int) config('price_sync.rate_limit_per_minute', 60))->by('price-sync');
        });

        View::composer('*', function ($view) {
            $pageKey = PageContent::pageKeyFromRoute();
            $pageConfig = $pageKey ? config("page_content.pages.{$pageKey}") : null;

            $siteConfig = config('page_content.pages.site', []);

            $view->with([
                'pageEditorKey' => $pageKey,
                'pageEditorConfig' => $pageConfig,
                'pageEditorFields' => $pageConfig['fields'] ?? [],
                'pageContent' => PageContent::valuesForPage($pageKey),
                'siteEditorConfig' => $siteConfig,
                'siteEditorFields' => $siteConfig['fields'] ?? [],
                'sitePageContent' => PageContent::valuesForPage('site'),
            ]);
        });
    }
}

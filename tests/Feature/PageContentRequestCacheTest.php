<?php

namespace Tests\Feature;

use App\Models\PageContent;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PageContentRequestCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_content_values_are_loaded_once_per_page_during_a_request(): void
    {
        PageContent::create([
            'page' => 'cache-test',
            'key' => 'heading',
            'value' => 'Cached heading',
        ]);

        $pageContentQueries = 0;
        DB::listen(function (QueryExecuted $query) use (&$pageContentQueries) {
            $sql = strtolower($query->sql);

            if (str_contains($sql, 'page_contents') && str_contains($sql, 'value') && str_contains($sql, 'key')) {
                $pageContentQueries++;
            }
        });

        $firstRead = PageContent::valuesForPage('cache-test');
        $secondRead = PageContent::valuesForPage('cache-test');

        $this->assertSame(['heading' => 'Cached heading'], $firstRead);
        $this->assertSame($firstRead, $secondRead);
        $this->assertSame(1, $pageContentQueries);
    }
}

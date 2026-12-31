<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Article;
use App\Models\Product;
use App\Services\DocumentImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class DocumentImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_previews_and_commits_category_json(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'categories.json',
            json_encode([
                'categories' => [
                    ['name' => 'Imported category', 'description' => 'Test', 'status' => true],
                ],
            ])
        );

        $service = app(DocumentImportService::class);
        $rows = $service->parse($file, 'categories');
        $preview = $service->preview('categories', $rows);

        $this->assertCount(1, $preview);
        $this->assertSame('create', $preview[0]['action']);

        $result = $service->commit('categories', $rows, 'skip');

        $this->assertSame(1, $result['created']);
        $this->assertDatabaseHas('categories', ['name' => 'Imported category']);
    }

    public function test_duplicate_category_can_be_skipped(): void
    {
        Category::create([
            'name' => 'Existing category',
            'description' => 'Old',
            'status' => true,
        ]);

        $file = UploadedFile::fake()->createWithContent(
            'categories.csv',
            "name,description,status\nExisting category,New,1\n"
        );

        $service = app(DocumentImportService::class);
        $rows = $service->parse($file, 'categories');
        $result = $service->commit('categories', $rows, 'skip');

        $this->assertSame(0, $result['created']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(1, $result['skipped']);
        $this->assertDatabaseHas('categories', [
            'name' => 'Existing category',
            'description' => 'Old',
        ]);
    }

    public function test_imported_products_are_published_and_articles_still_require_review(): void
    {
        $category = Category::create([
            'name' => 'Review required',
            'description' => null,
            'status' => true,
        ]);
        $service = app(DocumentImportService::class);

        $productRows = $service->parse(
            UploadedFile::fake()->createWithContent('products.json', json_encode([
                'products' => [[
                    'name' => 'Imported product',
                    'category_id' => $category->id,
                    'status' => true,
                ]],
            ])),
            'products'
        );
        $service->commit('products', $productRows, 'skip');

        $this->assertDatabaseHas('products', [
            'name' => 'Imported product',
            'status' => 1,
            'approval_status' => 'approved',
        ]);

        $articleRows = $service->parse(
            UploadedFile::fake()->createWithContent('articles.json', json_encode([
                'articles' => [[
                    'title' => 'Imported article',
                    'status' => true,
                ]],
            ])),
            'articles'
        );
        $service->commit('articles', $articleRows, 'skip');

        $this->assertDatabaseHas('articles', [
            'title' => 'Imported article',
            'status' => 0,
            'approval_status' => 'pending',
        ]);
    }

    public function test_updating_duplicate_imported_content_returns_it_to_pending_review(): void
    {
        $category = Category::create([
            'name' => 'Duplicate review',
            'description' => null,
            'status' => true,
        ]);
        $product = Product::create([
            'name' => 'Published product',
            'description' => null,
            'price' => 100,
            'category_id' => $category->id,
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $article = Article::create([
            'title' => 'Published article',
            'status' => true,
            'approval_status' => 'approved',
        ]);
        $article->products()->attach($product->id);

        $service = app(DocumentImportService::class);
        $rows = $service->parse(
            UploadedFile::fake()->createWithContent('articles.json', json_encode([
                'articles' => [[
                    'title' => 'Published article',
                    'description' => 'Updated by import',
                    'status' => true,
                ]],
            ])),
            'articles'
        );
        $service->commit('articles', $rows, 'update');

        $this->assertDatabaseHas('articles', [
            'id' => $article->id,
            'description' => 'Updated by import',
            'status' => 0,
            'approval_status' => 'pending',
        ]);
    }
}

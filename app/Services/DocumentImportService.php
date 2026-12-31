<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Category;
use App\Models\Occasion;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use ZipArchive;

class DocumentImportService
{
    public function __construct(private ArticleProductTrackingService $tracking)
    {
    }

    public function parse(UploadedFile $file, string $entity): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'json') {
            $data = json_decode($file->get(), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw ValidationException::withMessages(['file' => 'Tệp JSON không hợp lệ.']);
            }

            if (is_array($data) && array_key_exists($entity, $data)) {
                $rows = $data[$entity];
            } else {
                $rows = array_is_list($data) ? $data : [$data];
            }
        } elseif ($extension === 'csv') {
            $rows = $this->parseCsv($file);
        } elseif ($extension === 'xlsx') {
            $rows = $this->parseXlsx($file);
        } else {
            throw ValidationException::withMessages(['file' => 'Chỉ hỗ trợ JSON, CSV hoặc XLSX.']);
        }

        if (! is_array($rows) || $rows === []) {
            throw ValidationException::withMessages(['file' => 'Tài liệu không chứa dữ liệu.']);
        }

        return array_map(fn ($row) => $this->normaliseRow($row), $rows);
    }

    public function preview(string $entity, array $rows): array
    {
        $preview = [];

        foreach (array_values($rows) as $index => $row) {
            $item = $this->validateAndFindDuplicate($entity, $row);
            $preview[] = [
                'row' => $index + 1,
                'action' => $item['duplicate'] ? 'update_or_skip' : 'create',
                'duplicate' => $item['duplicate'],
                'errors' => $item['errors'],
                'data' => $item['data'],
            ];
        }

        return $preview;
    }

    public function commit(string $entity, array $rows, string $duplicateAction, ?int $creatorId = null): array
    {
        if (! in_array($duplicateAction, ['skip', 'update'], true)) {
            throw ValidationException::withMessages(['duplicate_action' => 'Cách xử lý dữ liệu trùng lặp không hợp lệ.']);
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($entity, $rows, $duplicateAction, $creatorId, &$created, &$updated, &$skipped) {
            foreach ($rows as $row) {
                $item = $this->validateAndFindDuplicate($entity, $row);
                if ($item['errors'] !== []) {
                    $skipped++;
                    continue;
                }

                if ($item['duplicate']) {
                    if ($duplicateAction === 'skip') {
                        $skipped++;
                        continue;
                    }
                    $this->updateEntity($entity, $item['duplicate'], $item['data']);
                    $updated++;
                } else {
                    $this->createEntity($entity, $item['data'], $creatorId);
                    $created++;
                }
            }
        });

        return compact('created', 'updated', 'skipped');
    }

    private function parseCsv(UploadedFile $file): array
    {
        $handle = fopen($file->getRealPath(), 'rb');
        if (! $handle) {
            throw ValidationException::withMessages(['file' => 'Không thể đọc file CSV.']);
        }

        $headers = null;
        $rows = [];
        while (($values = fgetcsv($handle)) !== false) {
            if ($values === [null] || $values === []) {
                continue;
            }
            if ($headers === null) {
                $headers = array_map(fn ($value) => $this->normaliseHeader((string) $value), $values);
                continue;
            }
            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = trim((string) ($values[$index] ?? ''));
            }
            $rows[] = $row;
        }
        fclose($handle);

        return $rows;
    }

    private function parseXlsx(UploadedFile $file): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw ValidationException::withMessages(['file' => 'PHP không hỗ trợ ZipArchive để đọc XLSX.']);
        }

        $zip = new ZipArchive();
        if ($zip->open($file->getRealPath()) !== true) {
            throw ValidationException::withMessages(['file' => 'Không thể đọc file XLSX.']);
        }

        $sharedStrings = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $document = simplexml_load_string($xml);
            foreach ($document->si ?? [] as $string) {
                $sharedStrings[] = (string) $string->t;
            }
        }

        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === false) {
            throw ValidationException::withMessages(['file' => 'XLSX không có sheet dữ liệu đầu tiên.']);
        }

        $document = simplexml_load_string($sheet);
        $documents = $document->sheetData->row ?? [];
        $matrix = [];
        foreach ($documents as $rowElement) {
            $values = [];
            foreach ($rowElement->c as $cell) {
                $reference = (string) $cell['r'];
                preg_match('/([A-Z]+)/', $reference, $match);
                $column = $this->excelColumnIndex($match[1] ?? 'A');
                $value = (string) $cell->v;
                if ((string) $cell['t'] === 's' && isset($sharedStrings[(int) $value])) {
                    $value = $sharedStrings[(int) $value];
                } elseif ((string) $cell['t'] === 'inlineStr') {
                    $value = (string) $cell->is->t;
                }
                $values[$column] = trim($value);
            }
            if ($values !== []) {
                $matrix[] = $values;
            }
        }

        if (count($matrix) < 2) {
            return [];
        }

        $headers = [];
        foreach ($matrix[0] as $index => $header) {
            $headers[$index] = $this->normaliseHeader($header);
        }

        $rows = [];
        foreach (array_slice($matrix, 1) as $values) {
            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $values[$index] ?? '';
            }
            $rows[] = $row;
        }

        return $rows;
    }

    private function excelColumnIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }
        return $index - 1;
    }

    private function normaliseHeader(string $header): string
    {
        $header = strtolower(trim($header));
        $header = str_replace([' ', '-'], '_', $header);
        $header = preg_replace('/[^a-z0-9_]/', '', $header);
        return $header;
    }

    private function normaliseRow(array $row): array
    {
        $normalised = [];
        foreach ($row as $key => $value) {
            $normalised[$this->normaliseHeader((string) $key)] = is_string($value) ? trim($value) : $value;
        }
        return $normalised;
    }

    private function validateAndFindDuplicate(string $entity, array $row): array
    {
        $errors = [];
        $data = [];

        if ($entity === 'categories' || $entity === 'occasions') {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                $errors[] = 'Thiếu tên.';
            }
            $data = [
                'name' => $name,
                'description' => trim((string) ($row['description'] ?? '')) ?: null,
                'status' => $this->parseBoolean($row['status'] ?? true),
            ];
            $model = $entity === 'categories' ? Category::class : Occasion::class;
            $duplicate = $name !== '' ? $model::where('name', $name)->first() : null;
        } elseif ($entity === 'products') {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                $errors[] = 'Thiếu tên.';
            }

            $category = $this->resolveCategory($row);
            $occasion = $this->resolveOccasion($row);
            if (! $category) {
                $errors[] = 'Cần mã danh mục hoặc tên danh mục hợp lệ.';
            }
            if (isset($row['category_id']) && (int) $row['category_id'] > 0 && ! $category) {
                $errors[] = 'Không tìm thấy danh mục theo category_id.';
            }
            if (isset($row['category_name']) && trim((string) $row['category_name']) !== '' && ! $category) {
                $errors[] = 'Không tìm thấy danh mục theo category_name.';
            }
            if (isset($row['occasion_name']) && trim((string) $row['occasion_name']) !== '' && ! $occasion) {
                $errors[] = 'Không tìm thấy dịp theo occasion_name.';
            }

            $price = ($row['price'] ?? null);
            if ($price !== null && $price !== '' && (! is_numeric($price) || (float) $price < 0)) {
                $errors[] = 'Giá không hợp lệ.';
            }

            $data = [
                'name' => $name,
                'description' => $row['description'] ?? null,
                'advantages' => $row['advantages'] ?? null,
                'disadvantages' => $row['disadvantages'] ?? null,
                'price' => $price === null || $price === '' ? null : (float) $price,
                'affiliate_link' => $row['affiliate_link'] ?? null,
                'category_id' => $category?->id,
                'occasion_id' => $occasion?->id,
                'status' => true,
                'approval_status' => 'approved',
                'views' => 0,
            ];
            $duplicate = $name !== '' ? Product::where('name', $name)->first() : null;
        } else {
            $title = trim((string) ($row['title'] ?? ''));
            if ($title === '') {
                $errors[] = 'Thiếu tiêu đề.';
            }

            $categoryNames = $this->splitNames($row['category_names'] ?? $row['categories'] ?? '');
            $productNames = $this->splitNames($row['product_names'] ?? $row['products'] ?? '');
            $occasion = $this->resolveOccasion($row);

            $categories = $categoryNames === [] ? collect() : Category::whereIn('name', $categoryNames)->get();
            $products = $productNames === [] ? collect() : Product::whereIn('name', $productNames)->get();
            if (count($categoryNames) !== $categories->count()) {
                $errors[] = 'Không tìm thấy một hoặc nhiều danh mục theo category_names.';
            }
            if (count($productNames) !== $products->count()) {
                $errors[] = 'Không tìm thấy một hoặc nhiều sản phẩm theo product_names.';
            }
            if (isset($row['occasion_name']) && trim((string) $row['occasion_name']) !== '' && ! $occasion) {
                $errors[] = 'Không tìm thấy dịp theo occasion_name.';
            }

            $data = [
                'title' => $title,
                'description' => $row['description'] ?? null,
                'status' => false,
                'approval_status' => 'pending',
                'occasion_id' => $occasion?->id,
                'category_id' => $categories->first()?->id,
                'product_id' => $products->first()?->id,
                'category_ids' => $categories->pluck('id')->all(),
                'product_ids' => $products->pluck('id')->all(),
            ];
            $duplicate = $title !== '' ? Article::where('title', $title)->first() : null;
        }

        return ['duplicate' => $duplicate, 'errors' => $errors, 'data' => $data];
    }

    private function resolveCategory(array $row): ?Category
    {
        if (! empty($row['category_id'])) {
            return Category::find((int) $row['category_id']);
        }
        if (! empty($row['category_name'])) {
            return Category::where('name', trim((string) $row['category_name']))->first();
        }
        return null;
    }

    private function resolveOccasion(array $row): ?Occasion
    {
        if (! empty($row['occasion_id'])) {
            return Occasion::find((int) $row['occasion_id']);
        }
        if (! empty($row['occasion_name'])) {
            return Occasion::where('name', trim((string) $row['occasion_name']))->first();
        }
        return null;
    }

    private function parseBoolean($value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }

    private function splitNames($value): array
    {
        if (is_array($value)) {
            return array_values(array_filter(array_map('trim', $value)));
        }
        $value = trim((string) $value);
        return $value === '' ? [] : array_values(array_filter(array_map('trim', preg_split('/[;,|]/', $value))));
    }

    private function createEntity(string $entity, array $data, ?int $creatorId = null): void
    {
        if ($entity === 'categories') {
            Category::create($data);
        } elseif ($entity === 'occasions') {
            Occasion::create($data);
        } elseif ($entity === 'products') {
            $data['user_id'] = $creatorId;
            Product::create($data);
        } else {
            $categoryIds = $data['category_ids'];
            $productIds = $data['product_ids'];
            unset($data['category_ids'], $data['product_ids']);
            $data['user_id'] = $creatorId;
            $article = Article::create($data);
            $article->categories()->sync($categoryIds);
            $article->products()->sync($productIds);
            $this->tracking->reconcileProducts($productIds);
        }
    }

    private function updateEntity(string $entity, $duplicate, array $data): void
    {
        if ($entity === 'articles') {
            $previousProductIds = $duplicate->products()->pluck('products.id')->all();
            $categoryIds = $data['category_ids'];
            $productIds = $data['product_ids'];
            unset($data['category_ids'], $data['product_ids']);
            $duplicate->update($data);
            $duplicate->categories()->sync($categoryIds);
            $duplicate->products()->sync($productIds);
            $this->tracking->reconcileProducts(array_merge($previousProductIds, $productIds));
        } else {
            $duplicate->update($data);
        }
    }
}

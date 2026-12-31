<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\MarketplaceCatalogImporter;
use Illuminate\Http\Request;

class MarketplaceImportController extends Controller
{
    public function store(Request $request, Product $product, MarketplaceCatalogImporter $importer)
    {
        $validated = $request->validate([
            'payload' => ['required', 'json'],
        ]);

        $count = $importer->import($product, json_decode($validated['payload'], true, 512, JSON_THROW_ON_ERROR));

        return redirect()->route('products')->with('success', "Đã cập nhật {$count} gian hàng và các đánh giá đi kèm.");
    }
}

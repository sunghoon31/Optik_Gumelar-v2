<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Frame;
use App\Models\Lens;
use App\Services\ProductImageCatalog;
use Illuminate\Http\Request;

class ProductCatalogController extends Controller
{
    public function index(Request $request)
    {
        $category = $request->query('category', 'all');
        $search = trim($request->query('q', ''));

        $branches = Branch::orderBy('id')->get();

        $items = collect();

        if (in_array($category, ['all', 'frame'])) {
            $frames = Frame::with('branchStocks')->get()->map(function ($item) {
                return $this->formatProduct($item, 'frame');
            });
            $items = $items->concat($frames);
        }

        if (in_array($category, ['all', 'lens'])) {
            $lenses = Lens::with('branchStocks')->get()->map(function ($item) {
                return $this->formatProduct($item, 'lens');
            });
            $items = $items->concat($lenses);
        }

        if (in_array($category, ['all', 'accessory'])) {
            $accessories = Accessory::with('branchStocks')->get()->map(function ($item) {
                return $this->formatProduct($item, 'accessory');
            });
            $items = $items->concat($accessories);
        }

        // Filter pencarian jika ada
        if (! empty($search)) {
            $searchLower = strtolower($search);
            $items = $items->filter(function ($item) use ($searchLower) {
                return str_contains(strtolower($item['name']), $searchLower)
                    || str_contains(strtolower($item['category']), $searchLower)
                    || str_contains(strtolower($item['description'] ?? ''), $searchLower);
            });
        }

        return view('products.index', [
            'products' => $items->values(),
            'branches' => $branches,
            'activeCategory' => $category,
            'searchQuery' => $search,
        ]);
    }

    private function formatProduct($model, string $type): array
    {
        // Utamakan gambar dari database (upload manual), jika belum ada gunakan katalog default
        $image = null;
        if (! empty($model->image)) {
            $image = str_starts_with($model->image, 'http') ? $model->image : asset('storage/' . $model->image);
        } else {
            $defaultPath = ProductImageCatalog::pathFor($type, $model->name);
            if ($defaultPath) {
                $image = asset($defaultPath);
            }
        }

        // Petakan stok setiap cabang
        $branchStocks = [];
        foreach ($model->branchStocks as $bs) {
            $branchStocks[$bs->branch_id] = $bs->stock;
        }

        return [
            'id' => $model->id,
            'catalog_key' => $model->catalog_key ?: 'db-' . $model->id,
            'product_type' => $type,
            'name' => $model->name,
            'category' => $model->category,
            'description' => $model->description,
            'price' => $model->price,
            'stock' => $model->stock,
            'image' => $image,
            'branch_stocks' => $branchStocks,
        ];
    }
}


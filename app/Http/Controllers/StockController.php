<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Frame;
use App\Models\Lens;
use App\Models\StockLog;
use App\Services\StockExcelExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $branches = Branch::orderBy('name')->get();

        // Tentukan branch aktif
        if ($user->role === 'KARYAWAN' && $user->branch_id) {
            $currentBranchId = $user->branch_id;
        } else {
            $currentBranchId = (int) $request->query('branch_id', $branches->first()?->id ?? 1);
        }

        $activeBranch = Branch::find($currentBranchId) ?? $branches->first();

        $selectedType = $request->query('type', 'all');
        $search = trim($request->query('q', ''));

        // Query stok pada cabang aktif
        $stockQuery = BranchStock::where('branch_id', $currentBranchId);
        if ($selectedType !== 'all') {
            $stockQuery->where('product_type', $selectedType);
        }
        $branchStocks = $stockQuery->get();

        // Pasangkan data produk ke setiap branch stock
        $items = $branchStocks->map(function ($bs) {
            $product = match ($bs->product_type) {
                'frame' => Frame::find($bs->product_id),
                'lens' => Lens::find($bs->product_id),
                'accessory' => Accessory::find($bs->product_id),
                default => null,
            };

            return [
                'id' => $bs->id,
                'branch_id' => $bs->branch_id,
                'product_type' => $bs->product_type,
                'product_id' => $bs->product_id,
                'product_name' => $product?->name ?? 'Produk #' . $bs->product_id,
                'category' => $product?->category ?? ucfirst($bs->product_type),
                'price' => $product?->price ?? 0,
                'stock' => $bs->stock,
                'total_all_branches' => $product?->stock ?? 0,
            ];
        });

        if (! empty($search)) {
            $searchLower = strtolower($search);
            $items = $items->filter(function ($item) use ($searchLower) {
                return str_contains(strtolower($item['product_name']), $searchLower)
                    || str_contains(strtolower($item['category']), $searchLower);
            });
        }

        // Ambil riwayat mutasi stok pada cabang ini
        $logQuery = StockLog::where('branch_id', $currentBranchId)->with(['user', 'branch'])->latest();
        if ($selectedType !== 'all') {
            $logQuery->where('product_type', $selectedType);
        }
        $logs = $logQuery->limit(50)->get();

        return view('stocks.index', [
            'branches' => $branches,
            'activeBranch' => $activeBranch,
            'items' => $items->values(),
            'logs' => $logs,
            'selectedType' => $selectedType,
            'search' => $search,
        ]);
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'product_type' => 'required|in:frame,lens,accessory',
            'product_id' => 'required|integer',
            'action_type' => 'required|in:IN,OUT,ADJUSTMENT',
            'quantity' => 'required|integer|min:1',
            'notes' => 'nullable|string|max:255',
        ]);

        // Karyawan hanya boleh mengedit stok cabangnya sendiri
        if ($user->role === 'KARYAWAN' && $user->branch_id && (int) $user->branch_id !== (int) $request->branch_id) {
            abort(403, 'Anda hanya dapat memperbarui stok di cabang Anda sendiri.');
        }

        DB::transaction(function () use ($request, $user) {
            $branchStock = BranchStock::firstOrCreate(
                [
                    'branch_id' => $request->branch_id,
                    'product_type' => $request->product_type,
                    'product_id' => $request->product_id,
                ],
                ['stock' => 0]
            );

            $productModel = match ($request->product_type) {
                'frame' => Frame::find($request->product_id),
                'lens' => Lens::find($request->product_id),
                'accessory' => Accessory::find($request->product_id),
                default => null,
            };

            $stockBefore = $branchStock->stock;
            $qty = (int) $request->quantity;

            if ($request->action_type === 'IN') {
                $stockAfter = $stockBefore + $qty;
                $branchStock->update(['stock' => $stockAfter]);
                if ($productModel) {
                    $productModel->increment('stock', $qty);
                }
            } elseif ($request->action_type === 'OUT') {
                $stockAfter = max(0, $stockBefore - $qty);
                $diff = $stockBefore - $stockAfter;
                $branchStock->update(['stock' => $stockAfter]);
                if ($productModel) {
                    $productModel->decrement('stock', $diff);
                }
            } else { // ADJUSTMENT (Setel langsung ke angka tertentu)
                $stockAfter = max(0, $qty);
                $diff = $stockAfter - $stockBefore;
                $branchStock->update(['stock' => $stockAfter]);
                if ($productModel) {
                    $productModel->update(['stock' => max(0, $productModel->stock + $diff)]);
                }
            }

            StockLog::create([
                'branch_id' => $request->branch_id,
                'user_id' => $user->id,
                'product_type' => $request->product_type,
                'product_id' => $request->product_id,
                'product_name' => $productModel?->name ?? 'Produk #' . $request->product_id,
                'type' => $request->action_type,
                'quantity' => $qty,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'notes' => $request->notes ?: 'Pembaruan stok manual oleh ' . $user->name,
            ]);
        });

        return back()->with('success', 'Pembaruan stok berhasil disimpan.');
    }

    public function export(Request $request, StockExcelExportService $exporter): StreamedResponse
    {
        $user = Auth::user();
        $branches = Branch::orderBy('name')->get();
        $branchId = ($user->role === 'KARYAWAN' && $user->branch_id)
            ? $user->branch_id
            : (int) $request->query('branch_id', $branches->first()?->id ?? 1);

        $branch = Branch::find($branchId) ?? $branches->first();
        $exportMode = $request->query('mode', 'stocks'); // 'stocks' or 'mutations'
        $selectedType = $request->query('type', 'all');
        $search = trim($request->query('q', ''));

        if ($exportMode === 'mutations') {
            $logQuery = StockLog::where('branch_id', $branchId)->with(['user', 'branch'])->latest();
            if ($selectedType !== 'all') {
                $logQuery->where('product_type', $selectedType);
            }
            if (!empty($search)) {
                $searchPattern = '%' . strtolower($search) . '%';
                $logQuery->where(function ($q) use ($searchPattern) {
                    $q->where('product_name', 'like', $searchPattern)
                      ->orWhere('notes', 'like', $searchPattern)
                      ->orWhereHas('user', function ($uq) use ($searchPattern) {
                          $uq->where('name', 'like', $searchPattern);
                      });
                });
            }
            $logs = $logQuery->get();

            return $exporter->exportMutationReport($branch, $logs, $user, $selectedType, $search);
        }

        // Export mode: stocks
        $stockQuery = BranchStock::where('branch_id', $branchId);
        if ($selectedType !== 'all') {
            $stockQuery->where('product_type', $selectedType);
        }
        $branchStocks = $stockQuery->get();

        $items = $branchStocks->map(function ($bs) {
            $product = match ($bs->product_type) {
                'frame' => Frame::find($bs->product_id),
                'lens' => Lens::find($bs->product_id),
                'accessory' => Accessory::find($bs->product_id),
                default => null,
            };

            return [
                'id' => $bs->id,
                'branch_id' => $bs->branch_id,
                'product_type' => $bs->product_type,
                'product_id' => $bs->product_id,
                'product_name' => $product?->name ?? 'Produk #' . $bs->product_id,
                'category' => $product?->category ?? ucfirst($bs->product_type),
                'price' => $product?->price ?? 0,
                'stock' => $bs->stock,
                'total_all_branches' => $product?->stock ?? 0,
            ];
        });

        if (!empty($search)) {
            $searchLower = strtolower($search);
            $items = $items->filter(function ($item) use ($searchLower) {
                return str_contains(strtolower($item['product_name']), $searchLower)
                    || str_contains(strtolower($item['category']), $searchLower);
            });
        }

        return $exporter->exportStockReport($branch, $items->values(), $user, $selectedType, $search);
    }
}


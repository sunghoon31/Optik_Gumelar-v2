<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\StockLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccessoryController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $branches = Branch::orderBy('name')->get();

        if ($user->role === 'KARYAWAN' && $user->branch_id) {
            $activeBranchId = $user->branch_id;
        } else {
            $activeBranchId = (int) $request->query('branch_id', $branches->first()?->id ?? 1);
        }

        $activeBranch = Branch::find($activeBranchId) ?? $branches->first();
        $accessories = Accessory::with('branchStocks')->latest()->get();

        return view('accessories', compact('accessories', 'branches', 'activeBranch'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'branch_id' => 'nullable|exists:branches,id',
            'branch_stock' => 'nullable|integer|min:0',
            'stock' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        $initialBranchQty = (int) ($request->branch_stock ?? $request->stock ?? 0);

        $targetBranchId = ($user->role === 'KARYAWAN' && $user->branch_id)
            ? $user->branch_id
            : ($request->branch_id ?? 1);

        $targetBranch = Branch::find($targetBranchId);

        $accessory = DB::transaction(function () use ($request, $user, $targetBranchId, $targetBranch, $initialBranchQty) {
            $data = $request->only(['name', 'category', 'description', 'price']);
            $data['stock'] = 0;

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $accessory = Accessory::create($data);

            // Alokasikan stok untuk seluruh cabang
            $branches = Branch::all();
            foreach ($branches as $b) {
                $qty = ($b->id == $targetBranchId) ? $initialBranchQty : 0;
                BranchStock::updateOrCreate(
                    [
                        'branch_id' => $b->id,
                        'product_type' => 'accessory',
                        'product_id' => $accessory->id,
                    ],
                    [
                        'stock' => $qty,
                    ]
                );
            }

            // Hitung total stok dari penjumlahan seluruh cabang
            $accessory->syncTotalStock();

            if ($initialBranchQty > 0) {
                StockLog::create([
                    'branch_id' => $targetBranchId,
                    'user_id' => $user->id,
                    'product_type' => 'accessory',
                    'product_id' => $accessory->id,
                    'product_name' => $accessory->name,
                    'type' => 'IN',
                    'quantity' => $initialBranchQty,
                    'stock_before' => 0,
                    'stock_after' => $initialBranchQty,
                    'notes' => 'Pendaftaran aksesoris baru di ' . ($targetBranch?->name ?? 'Cabang'),
                ]);
            }

            return $accessory;
        });

        return redirect()->route('accessories.index', ['branch_id' => $targetBranchId])
            ->with('success', 'Data aksesoris berhasil ditambahkan dengan stok awal di cabang terkait!');
    }

    public function update(Request $request, Accessory $accessory)
    {
        $user = Auth::user();

        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'branch_id' => 'required|exists:branches,id',
            'branch_stock' => 'nullable|integer|min:0',
            'stock' => 'nullable|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        if ($user->role === 'KARYAWAN' && $user->branch_id && (int) $user->branch_id !== (int) $request->branch_id) {
            abort(403, 'Anda hanya berhak mengelola data stok di cabang Anda sendiri.');
        }

        DB::transaction(function () use ($request, $accessory, $user) {
            $data = $request->only(['name', 'category', 'description', 'price']);

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $accessory->update($data);

            // Update stok khusus cabang yang sedang diedit
            $branchStock = BranchStock::firstOrCreate(
                [
                    'branch_id' => $request->branch_id,
                    'product_type' => 'accessory',
                    'product_id' => $accessory->id,
                ],
                ['stock' => 0]
            );

            $oldStock = $branchStock->stock;
            $newStock = (int) ($request->branch_stock ?? $request->stock ?? $oldStock);

            if ($oldStock !== $newStock) {
                $branchStock->update(['stock' => $newStock]);
                $diff = $newStock - $oldStock;

                StockLog::create([
                    'branch_id' => $request->branch_id,
                    'user_id' => $user->id,
                    'product_type' => 'accessory',
                    'product_id' => $accessory->id,
                    'product_name' => $accessory->name,
                    'type' => 'ADJUSTMENT',
                    'quantity' => abs($diff),
                    'stock_before' => $oldStock,
                    'stock_after' => $newStock,
                    'notes' => 'Penyesuaian stok aksesoris via form edit oleh ' . $user->name,
                ]);

                $accessory->syncTotalStock();
            }
        });

        return redirect()->route('accessories.index', ['branch_id' => $request->branch_id])
            ->with('success', 'Data aksesoris dan stok cabang berhasil diperbarui!');
    }

    public function destroy(Accessory $accessory)
    {
        BranchStock::where('product_type', 'accessory')->where('product_id', $accessory->id)->delete();
        $accessory->delete();

        return redirect()->route('accessories.index')->with('success', 'Data aksesoris berhasil dihapus!');
    }
}

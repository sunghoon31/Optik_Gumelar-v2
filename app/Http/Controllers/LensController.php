<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Lens;
use App\Models\StockLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LensController extends Controller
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
        $lenses = Lens::with('branchStocks')->latest()->get();

        return view('lenses', compact('lenses', 'branches', 'activeBranch'));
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

        $lens = DB::transaction(function () use ($request, $user, $targetBranchId, $targetBranch, $initialBranchQty) {
            $data = $request->only(['name', 'category', 'description', 'price']);
            $data['stock'] = 0;

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $lens = Lens::create($data);

            // Alokasikan stok untuk seluruh cabang
            $branches = Branch::all();
            foreach ($branches as $b) {
                $qty = ($b->id == $targetBranchId) ? $initialBranchQty : 0;
                BranchStock::updateOrCreate(
                    [
                        'branch_id' => $b->id,
                        'product_type' => 'lens',
                        'product_id' => $lens->id,
                    ],
                    [
                        'stock' => $qty,
                    ]
                );
            }

            // Hitung total stok dari penjumlahan seluruh cabang
            $lens->syncTotalStock();

            if ($initialBranchQty > 0) {
                StockLog::create([
                    'branch_id' => $targetBranchId,
                    'user_id' => $user->id,
                    'product_type' => 'lens',
                    'product_id' => $lens->id,
                    'product_name' => $lens->name,
                    'type' => 'IN',
                    'quantity' => $initialBranchQty,
                    'stock_before' => 0,
                    'stock_after' => $initialBranchQty,
                    'notes' => 'Pendaftaran produk lensa baru di ' . ($targetBranch?->name ?? 'Cabang'),
                ]);
            }

            return $lens;
        });

        return redirect()->route('lenses.index', ['branch_id' => $targetBranchId])
            ->with('success', 'Data lensa berhasil ditambahkan dengan stok awal di cabang terkait!');
    }

    public function update(Request $request, Lens $lens)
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

        DB::transaction(function () use ($request, $lens, $user) {
            $data = $request->only(['name', 'category', 'description', 'price']);

            if ($request->hasFile('image')) {
                $data['image'] = $request->file('image')->store('products', 'public');
            }

            $lens->update($data);

            // Update stok khusus cabang yang sedang diedit
            $branchStock = BranchStock::firstOrCreate(
                [
                    'branch_id' => $request->branch_id,
                    'product_type' => 'lens',
                    'product_id' => $lens->id,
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
                    'product_type' => 'lens',
                    'product_id' => $lens->id,
                    'product_name' => $lens->name,
                    'type' => 'ADJUSTMENT',
                    'quantity' => abs($diff),
                    'stock_before' => $oldStock,
                    'stock_after' => $newStock,
                    'notes' => 'Penyesuaian stok lensa via form edit oleh ' . $user->name,
                ]);

                $lens->syncTotalStock();
            }
        });

        return redirect()->route('lenses.index', ['branch_id' => $request->branch_id])
            ->with('success', 'Data lensa dan stok cabang berhasil diperbarui!');
    }

    public function destroy(Lens $lens)
    {
        BranchStock::where('product_type', 'lens')->where('product_id', $lens->id)->delete();
        $lens->delete();

        return redirect()->route('lenses.index')->with('success', 'Data lensa berhasil dihapus!');
    }
}

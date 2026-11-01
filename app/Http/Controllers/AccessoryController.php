<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Branch;
use App\Models\BranchStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccessoryController extends Controller
{
    public function index()
    {
        $accessories = Accessory::with('branchStocks')->latest()->get();

        return view('accessories', compact('accessories'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        $data = $request->only(['name', 'category', 'description', 'price', 'stock']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $accessory = Accessory::create($data);

        // Inisialisasi stok cabang
        $user = Auth::user();
        $targetBranchId = ($user->role === 'KARYAWAN' && $user->branch_id) ? $user->branch_id : 1;

        $branches = Branch::all();
        foreach ($branches as $branch) {
            BranchStock::updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'product_type' => 'accessory',
                    'product_id' => $accessory->id,
                ],
                [
                    'stock' => ($branch->id == $targetBranchId) ? $data['stock'] : 0,
                ]
            );
        }

        return redirect()->route('accessories.index')->with('success', 'Data aksesoris berhasil ditambahkan!');
    }

    public function update(Request $request, Accessory $accessory)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'stock' => 'required|integer|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        $data = $request->only(['name', 'category', 'description', 'price', 'stock']);

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        }

        $accessory->update($data);

        return redirect()->route('accessories.index')->with('success', 'Data aksesoris berhasil diperbarui!');
    }

    public function destroy(Accessory $accessory)
    {
        BranchStock::where('product_type', 'accessory')->where('product_id', $accessory->id)->delete();
        $accessory->delete();

        return redirect()->route('accessories.index')->with('success', 'Data aksesoris berhasil dihapus!');
    }
}

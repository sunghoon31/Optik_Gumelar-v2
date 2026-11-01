<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Lens;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LensController extends Controller
{
    public function index()
    {
        $lenses = Lens::with('branchStocks')->latest()->get();

        return view('lenses', compact('lenses'));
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

        $lens = Lens::create($data);

        // Inisialisasi stok cabang
        $user = Auth::user();
        $targetBranchId = ($user->role === 'KARYAWAN' && $user->branch_id) ? $user->branch_id : 1;

        $branches = Branch::all();
        foreach ($branches as $branch) {
            BranchStock::updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'product_type' => 'lens',
                    'product_id' => $lens->id,
                ],
                [
                    'stock' => ($branch->id == $targetBranchId) ? $data['stock'] : 0,
                ]
            );
        }

        return redirect()->route('lenses.index')->with('success', 'Data lensa berhasil ditambahkan!');
    }

    public function update(Request $request, Lens $lens)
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

        $lens->update($data);

        return redirect()->route('lenses.index')->with('success', 'Data lensa berhasil diperbarui!');
    }

    public function destroy(Lens $lens)
    {
        BranchStock::where('product_type', 'lens')->where('product_id', $lens->id)->delete();
        $lens->delete();

        return redirect()->route('lenses.index')->with('success', 'Data lensa berhasil dihapus!');
    }
}

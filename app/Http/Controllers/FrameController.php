<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Frame;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FrameController extends Controller
{
    public function index()
    {
        $frames = Frame::with('branchStocks')->latest()->get();

        return view('frames', compact('frames'));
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

        $frame = Frame::create($data);

        // Inisialisasi stok cabang
        $user = Auth::user();
        $targetBranchId = ($user->role === 'KARYAWAN' && $user->branch_id) ? $user->branch_id : 1;

        $branches = Branch::all();
        foreach ($branches as $branch) {
            BranchStock::updateOrCreate(
                [
                    'branch_id' => $branch->id,
                    'product_type' => 'frame',
                    'product_id' => $frame->id,
                ],
                [
                    'stock' => ($branch->id == $targetBranchId) ? $data['stock'] : 0,
                ]
            );
        }

        return redirect()->route('frames.index')->with('success', 'Data frame berhasil ditambahkan!');
    }

    public function update(Request $request, Frame $frame)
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

        $frame->update($data);

        return redirect()->route('frames.index')->with('success', 'Data frame berhasil diperbarui!');
    }

    public function destroy(Frame $frame)
    {
        BranchStock::where('product_type', 'frame')->where('product_id', $frame->id)->delete();
        $frame->delete();

        return redirect()->route('frames.index')->with('success', 'Data frame berhasil dihapus!');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Accessory;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Frame;
use App\Models\Lens;
use App\Models\Order;
use App\Models\StockLog;
use App\Models\User;
use App\Services\ProductImageCatalog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CashierController extends Controller
{
    /**
     * Tampilan Antarmuka Kasir Toko Offline (POS)
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $branches = Branch::orderBy('name')->get();

        // Karyawan terkunci pada cabangnya sendiri; Admin dapat beralih cabang
        if (strtoupper((string) $user->role) === 'KARYAWAN' && $user->branch_id) {
            $activeBranchId = $user->branch_id;
        } else {
            $activeBranchId = (int) $request->query('branch_id', session('active_cashier_branch_id', $branches->first()?->id ?? 1));
            session(['active_cashier_branch_id' => $activeBranchId]);
        }

        $activeBranch = Branch::find($activeBranchId) ?? $branches->first();

        // Ambil stok produk fisik cabang ini yang tersedia (atau stok > 0 diprioritaskan)
        $branchStocks = BranchStock::where('branch_id', $activeBranch->id)->get();

        $products = [];

        // 1. Frames
        $frames = Frame::all();
        foreach ($frames as $frame) {
            $bs = $branchStocks->first(fn ($s) => $s->product_type === 'frame' && $s->product_id === $frame->id);
            $stockQty = $bs ? $bs->stock : 0;

            $imgUrl = null;
            if ($frame->image) {
                $imgUrl = asset('storage/' . $frame->image);
            } elseif ($catPath = ProductImageCatalog::pathFor('frame', $frame->name)) {
                $imgUrl = asset($catPath);
            }

            $products[] = [
                'id' => $frame->id,
                'type' => 'frame',
                'name' => $frame->name,
                'category' => $frame->category ?? 'Frame Kacamata',
                'price' => (float) $frame->price,
                'stock' => $stockQty,
                'image' => $imgUrl,
            ];
        }

        // 2. Lenses
        $lenses = Lens::all();
        foreach ($lenses as $lens) {
            $bs = $branchStocks->first(fn ($s) => $s->product_type === 'lens' && $s->product_id === $lens->id);
            $stockQty = $bs ? $bs->stock : 0;

            $imgUrl = null;
            if ($lens->image) {
                $imgUrl = asset('storage/' . $lens->image);
            } elseif ($catPath = ProductImageCatalog::pathFor('lens', $lens->name)) {
                $imgUrl = asset($catPath);
            }

            $products[] = [
                'id' => $lens->id,
                'type' => 'lens',
                'name' => $lens->name,
                'category' => $lens->category ?? 'Lensa Kacamata',
                'price' => (float) $lens->price,
                'stock' => $stockQty,
                'image' => $imgUrl,
            ];
        }

        // 3. Accessories
        $accessories = Accessory::all();
        foreach ($accessories as $acc) {
            $bs = $branchStocks->first(fn ($s) => $s->product_type === 'accessory' && $s->product_id === $acc->id);
            $stockQty = $bs ? $bs->stock : 0;

            $imgUrl = null;
            if ($acc->image) {
                $imgUrl = asset('storage/' . $acc->image);
            } elseif ($catPath = ProductImageCatalog::pathFor('accessory', $acc->name)) {
                $imgUrl = asset($catPath);
            }

            $products[] = [
                'id' => $acc->id,
                'type' => 'accessory',
                'name' => $acc->name,
                'category' => $acc->category ?? 'Aksesoris',
                'price' => (float) $acc->price,
                'stock' => $stockQty,
                'image' => $imgUrl,
            ];
        }

        // Urutkan produk: yang memiliki stok > 0 di cabang ini diletakkan di atas
        usort($products, fn ($a, $b) => $b['stock'] <=> $a['stock']);

        // Data member/pelanggan terdaftar untuk opsi autocomplete
        $registeredCustomers = User::where('role', 'PELANGGAN')
            ->orderBy('name')
            ->get(['id', 'name', 'phone', 'email', 'address']);

        // Antrean pesanan pelanggan berstatus pending untuk cabang aktif
        $pendingOrdersRaw = $activeBranch
            ? Order::with(['user', 'lens', 'frame', 'accessory'])
                ->where('status', 'pending')
                ->where(function ($q) use ($activeBranch) {
                    $q->where('branch_id', $activeBranch->code)
                        ->orWhere('branch_id', (string) $activeBranch->id);
                })
                ->latest()
                ->get()
            : collect();

        $pendingOrderGroups = $pendingOrdersRaw
            ->groupBy(fn ($o) => $o->transaction_code ?: 'order-' . $o->id)
            ->map(function ($items) {
                $first = $items->first();
                return [
                    'primary' => $first,
                    'items' => $items,
                    'total_price' => $items->sum('total_price'),
                    'total_qty' => $items->sum('quantity'),
                ];
            })
            ->values();

        return view('cashier.index', [
            'activeBranch' => $activeBranch,
            'branches' => $branches,
            'products' => $products,
            'registeredCustomers' => $registeredCustomers,
            'pendingOrderGroups' => $pendingOrderGroups,
        ]);
    }

    /**
     * Memproses Checkout Transaksi Kasir Offline
     */
    public function checkout(Request $request)
    {
        $actor = Auth::user();

        $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'nullable|string|max:30',
            'customer_address' => 'nullable|string|max:500',
            'user_id' => 'nullable|exists:users,id',
            'payment_method' => 'required|in:tunai,qris,transfer',
            'cash_received' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',
            'prescription' => 'nullable|array',
            'items' => 'required|array|min:1',
            'items.*.product_type' => 'required|in:frame,lens,accessory',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        $branch = Branch::findOrFail($request->branch_id);

        // Karyawan hanya boleh memproses transaksi di cabangnya sendiri
        if ($actor->role === 'KARYAWAN' && $actor->branch_id && (int) $actor->branch_id !== (int) $branch->id) {
            abort(403, 'Anda hanya berhak memproses transaksi kasir di cabang penempatan Anda.');
        }

        try {
            $firstOrder = DB::transaction(function () use ($request, $actor, $branch) {
                $transactionCode = 'TRX-POS-' . strtoupper($branch->code) . '-' . date('Ymd') . '-' . strtoupper(Str::random(5));
                $firstOrder = null;

                foreach ($request->items as $itemData) {
                    $type = $itemData['product_type'];
                    $prodId = (int) $itemData['product_id'];
                    $qty = (int) $itemData['quantity'];

                    $branchStock = BranchStock::where('branch_id', $branch->id)
                        ->where('product_type', $type)
                        ->where('product_id', $prodId)
                        ->lockForUpdate()
                        ->first();

                    if (! $branchStock || $branchStock->stock < $qty) {
                        throw new \Exception("Stok tidak mencukupi untuk salah satu produk di cabang {$branch->name}.");
                    }

                    $productModel = match ($type) {
                        'frame' => Frame::findOrFail($prodId),
                        'lens' => Lens::findOrFail($prodId),
                        'accessory' => Accessory::findOrFail($prodId),
                    };

                    // 1. Potong stok cabang
                    $stockBefore = $branchStock->stock;
                    $stockAfter = $stockBefore - $qty;
                    $branchStock->update(['stock' => $stockAfter]);

                    // 2. Sinkronkan akumulasi total stok induk
                    $productModel->syncTotalStock();

                    // 3. Catat audit mutasi kasir (StockLog)
                    StockLog::create([
                        'branch_id' => $branch->id,
                        'user_id' => $actor->id,
                        'product_type' => $type,
                        'product_id' => $prodId,
                        'product_name' => $productModel->name,
                        'type' => 'OUT',
                        'quantity' => $qty,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'notes' => 'Penjualan Kasir Offline (' . $transactionCode . ') oleh ' . $actor->name,
                    ]);

                    // 4. Catat transaksi Order
                    $subtotal = $productModel->price * $qty;

                    $order = Order::create([
                        'user_id' => $request->user_id,
                        'customer_name' => $request->customer_name,
                        'order_source' => 'offline_pos',
                        'cashier_id' => $actor->id,
                        'product_type' => $type,
                        'product_id' => $prodId,
                        'product_name' => $productModel->name,
                        'product_category' => $productModel->category,
                        'transaction_code' => $transactionCode,
                        'branch_id' => $branch->code,
                        'branch_name' => $branch->name,
                        'customer_address' => $request->customer_address,
                        'customer_phone' => $request->customer_phone,
                        'quantity' => $qty,
                        'prescription' => $request->prescription,
                        'notes' => $request->notes ?: 'Transaksi Kasir Offline Toko.',
                        'status' => 'selesai',
                        'payment_method' => $request->payment_method,
                        'payment_status' => 'paid',
                        'stock_deducted' => true,
                        'total_price' => $subtotal,
                    ]);

                    if (! $firstOrder) {
                        $firstOrder = $order;
                    }
                }

                return $firstOrder;
            });

            return redirect()->route('orders.invoice', $firstOrder->id)
                ->with('success', 'Transaksi kasir ' . $firstOrder->transaction_code . ' berhasil disimpan dan lunas! Struk siap dicetak.');

        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memproses transaksi: ' . $e->getMessage())->withInput();
        }
    }
}


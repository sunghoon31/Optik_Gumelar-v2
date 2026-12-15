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
use App\Services\CatalogProductService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $role = strtoupper((string) $user->role);
        $query = Order::with(['user', 'cashier', 'lens', 'frame', 'accessory', 'branchRecord'])->latest();

        if ($role === 'PELANGGAN') {
            $query->where('user_id', $user->id);
        } elseif ($role === 'KARYAWAN' && $user->branch_id) {
            // Karyawan hanya mengelola pesanan cabangnya sendiri
            $branchCode = $user->branch?->code;
            $query->where(function ($q) use ($branchCode, $user) {
                if ($branchCode) {
                    $q->where('branch_id', $branchCode)->orWhere('branch_id', (string) $user->branch_id);
                } else {
                    $q->where('branch_id', (string) $user->branch_id);
                }
            });
        } elseif ($request->filled('branch')) {
            $branchVal = (string) $request->query('branch');
            $selectedBranch = $this->resolveBranchByOrderValue($branchVal);
            if ($selectedBranch) {
                $query->where(function ($q) use ($selectedBranch) {
                    $q->where('branch_id', $selectedBranch->code)
                        ->orWhere('branch_id', (string) $selectedBranch->id);
                });
            } else {
                $query->where('branch_id', $branchVal);
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('q')) {
            $search = '%' . $request->query('q') . '%';
            $query->where(function ($q) use ($search) {
                $q->where('transaction_code', 'like', $search)
                    ->orWhere('product_name', 'like', $search)
                    ->orWhere('customer_name', 'like', $search)
                    ->orWhereHas('user', function ($uq) use ($search) {
                        $uq->where('name', 'like', $search)->orWhere('phone', 'like', $search);
                    });
            });
        }

        $orders = $query->get();
        $branches = Branch::all();

        return view('orders.index', compact('orders', 'branches'));
    }

    public function invoice(Order $order)
    {
        $user = Auth::user();
        $role = strtoupper((string) $user->role);

        if ($role === 'PELANGGAN') {
            abort_unless($order->user_id === $user->id, 403);
        } elseif ($role === 'KARYAWAN') {
            abort_unless($this->canManageOrder($user, $order), 403);
        }

        $orders = $order->transaction_code
            ? Order::where('transaction_code', $order->transaction_code)
                ->when($order->user_id, fn ($q) => $q->where('user_id', $order->user_id))
                ->with('user')
                ->orderBy('id')
                ->get()
            : Order::whereKey($order->id)->with('user')->get();

        $branch = $this->resolveBranchByOrderValue($order->branch_id) ?? config('branches.' . $order->branch_id);

        return view('orders.invoice', [
            'orders' => $orders,
            'customer' => $order->user,
            'transactionCode' => $order->transaction_code ?: 'TRX-' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
            'branch' => $branch,
            'issuedAt' => $order->created_at,
        ]);
    }

    public function checkout(Request $request)
    {
        $product = $request->session()->get('direct_buy');
        $items = $product ? [$product] : array_values($request->session()->get('cart', []));

        if (count($items) === 0) {
            return redirect()->route('cart.index')->with('error', 'Pilih produk terlebih dahulu.');
        }

        $total = collect($items)->sum(fn ($item) => $item['price'] * $item['quantity']);

        // Mengambil seluruh cabang aktif dari database
        $branches = Branch::all()->keyBy('code')->toArray();
        if (empty($branches)) {
            $branches = config('branches');
        }

        return view('checkout', compact('items', 'total', 'branches'));
    }

    public function confirmCheckout(Request $request, CatalogProductService $catalogProducts)
    {
        $branchCodes = Branch::pluck('code')->toArray();
        if (empty($branchCodes)) {
            $branchCodes = array_keys(config('branches'));
        }

        $request->validate([
            'terms' => 'accepted',
            'notes' => 'nullable|string|max:500',
            'branch_id' => ['required', 'string', Rule::in($branchCodes)],
            'buyer_latitude' => 'required|numeric|between:-90,90',
            'buyer_longitude' => 'required|numeric|between:-180,180',
            'planned_visit_day' => 'nullable|string|max:20',
            'planned_visit_date' => 'nullable|date',
            'planned_visit_time' => 'nullable|string',
            'payment_method' => 'nullable|in:bayar_di_toko,qris',
            'payment_receipt' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ], [
            'terms.accepted' => 'Anda harus menyetujui syarat pembelian terlebih dahulu.',
            'branch_id.required' => 'Pilih cabang sebelum membuat pesanan.',
            'buyer_latitude.required' => 'Izinkan akses lokasi untuk menghitung jarak ke cabang.',
            'buyer_longitude.required' => 'Izinkan akses lokasi untuk menghitung jarak ke cabang.',
        ]);

        $directBuy = $request->session()->get('direct_buy');
        $items = $directBuy ? [$directBuy] : array_values($request->session()->get('cart', []));

        if (count($items) === 0) {
            return redirect()->route('cart.index')->with('error', 'Sesi pembelian sudah berakhir.');
        }

        $transactionCode = 'TRX-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(5));
        
        $branch = Branch::where('code', $request->branch_id)->first();
        $branchName = $branch ? $branch->name : (config("branches.{$request->branch_id}.name") ?? 'Optik Gumelar');
        $branchLat = $branch ? $branch->latitude : (config("branches.{$request->branch_id}.latitude") ?? -6.934);
        $branchLng = $branch ? $branch->longitude : (config("branches.{$request->branch_id}.longitude") ?? 107.72);

        $buyerLat = (float) ($request->buyer_latitude ?? -6.934);
        $buyerLng = (float) ($request->buyer_longitude ?? 107.72);

        $distance = $this->distanceInKilometers($buyerLat, $buyerLng, (float) $branchLat, (float) $branchLng);

        // Upload bukti pembayaran jika diunggah
        $receiptPath = null;
        if ($request->hasFile('payment_receipt')) {
            $receiptPath = $request->file('payment_receipt')->store('receipts', 'public');
        }

        $paymentMethod = $request->payment_method ?: 'bayar_di_toko';
        $plannedDay = $request->planned_visit_day ?: now()->isoFormat('dddd');
        $plannedDate = $request->planned_visit_date ?: now()->toDateString();
        $plannedTime = $request->planned_visit_time ?: now()->format('H:i');

        $paymentStatus = $receiptPath ? 'pending' : 'unpaid';

        DB::transaction(function () use ($items, $transactionCode, $branchName, $distance, $request, $receiptPath, $paymentStatus, $paymentMethod, $plannedDay, $plannedDate, $plannedTime, $buyerLat, $buyerLng, $catalogProducts) {
            $customer = $request->user();

            foreach ($items as $item) {
                $product = $catalogProducts->ensureExists($item);

                Order::create([
                    'user_id' => Auth::id(),
                    'product_type' => $item['product_type'],
                    'product_id' => $product->id,
                    'product_key' => $item['product_key'],
                    'product_name' => $item['name'],
                    'product_category' => $item['category'],
                    'transaction_code' => $transactionCode,
                    'branch_id' => $request->branch_id,
                    'branch_name' => $branchName,
                    'branch_distance_km' => $distance,
                    'buyer_latitude' => $buyerLat,
                    'buyer_longitude' => $buyerLng,
                    'customer_address' => $customer->address,
                    'customer_phone' => $customer->phone,
                    'quantity' => $item['quantity'],
                    'planned_visit_day' => $plannedDay,
                    'planned_visit_date' => $plannedDate,
                    'planned_visit_time' => $plannedTime,
                    'notes' => $request->notes ?: 'Kunjungan untuk fitting & konfirmasi pesanan.',
                    'status' => 'pending',
                    'payment_method' => $paymentMethod,
                    'payment_status' => $paymentStatus,
                    'payment_receipt' => $receiptPath,
                    'stock_deducted' => false,
                    'total_price' => $item['price'] * $item['quantity'],
                ]);
            }
        });

        $request->session()->forget('direct_buy');
        $request->session()->forget('cart');

        return redirect('/dashboard')->with('success', 'Pesanan ' . $transactionCode . ' berhasil dibuat di ' . $branchName . '. Silakan berkunjung sesuai jadwal atau lakukan pembayaran jika memilih transfer QRIS.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'product_type' => 'required|in:lens,frame,accessory',
            'product_id' => 'required|integer',
            'quantity' => 'required|integer|min:1',
            'planned_visit_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $modelClass = match ($request->product_type) {
            'lens' => Lens::class,
            'accessory' => Accessory::class,
            default => Frame::class,
        };
        $product = $modelClass::findOrFail($request->product_id);

        if ($product->stock < $request->quantity) {
            return back()->withErrors([
                'quantity' => 'Jumlah pesanan melebihi stok yang tersedia.',
            ])->withInput();
        }

        $totalPrice = $product->price * $request->quantity;

        $order = Order::create([
            'user_id' => Auth::id(),
            'product_type' => $request->product_type,
            'product_id' => $product->id,
            'product_name' => $product->name ?? ($product->brand . ' ' . ($product->model ?? '')),
            'customer_address' => $request->user()?->address,
            'customer_phone' => $request->user()?->phone,
            'quantity' => $request->quantity,
            'planned_visit_date' => $request->planned_visit_date,
            'notes' => $request->notes ?: 'Harus datang ke toko untuk konfirmasi pesanan.',
            'status' => 'pending',
            'payment_method' => 'bayar_di_toko',
            'payment_status' => 'unpaid',
            'stock_deducted' => false,
            'total_price' => $totalPrice,
        ]);

        return redirect()->route('orders.index')->with('success', 'Pesanan berhasil dibuat. Status: Pending. Harus datang ke toko untuk proses selanjutnya.');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $actor = Auth::user();
        abort_unless($this->canManageOrder($actor, $order), 403, 'Anda hanya berhak memproses pesanan cabang Anda sendiri.');

        $request->validate([
            'status' => 'required|in:pending,selesai,batal',
        ]);

        $newStatus = $request->status;

        // Ambil semua item dalam satu transaksi jika ada kode transaksi
        $orders = $order->transaction_code
            ? Order::where('transaction_code', $order->transaction_code)->get()
            : collect([$order]);

        DB::transaction(function () use ($orders, $newStatus, $actor) {
            foreach ($orders as $item) {
                // JIKA STATUS SELESAI DAN STOK BELUM DIPOTONG -> POTONG STOK CABANG & PRODUK
                if ($newStatus === 'selesai' && ! $item->stock_deducted) {
                    $branch = $this->resolveBranchByOrderValue($item->branch_id);
                    if (! $branch) {
                        $branch = $actor->branch ?? Branch::first();
                        if (! $branch) {
                            $branch = Branch::create([
                                'code' => $item->branch_id ?: 'ciburaleng',
                                'name' => 'Cabang ' . ucfirst($item->branch_id ?: 'Ciburaleng'),
                                'address' => 'Bandung',
                                'phone' => '081234567890',
                                'latitude' => -6.9341,
                                'longitude' => 107.7214,
                            ]);
                        }
                    }
                    $branchId = $branch->id;

                    // 1. Kurangi BranchStock (dengan row lock)
                    $branchStock = BranchStock::where('branch_id', $branchId)
                        ->where('product_type', $item->product_type)
                        ->where('product_id', $item->product_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $branchStock) {
                        $branchStock = BranchStock::create([
                            'branch_id' => $branchId,
                            'product_type' => $item->product_type,
                            'product_id' => $item->product_id,
                            'stock' => 0,
                        ]);
                    }

                    $stockBefore = $branchStock->stock;
                    $stockAfter = max(0, $stockBefore - $item->quantity);
                    $branchStock->update(['stock' => $stockAfter]);

                    // 2. Kurangi stok total di model produk induk
                    $productModel = match ($item->product_type) {
                        'frame' => Frame::find($item->product_id),
                        'lens' => Lens::find($item->product_id),
                        'accessory' => Accessory::find($item->product_id),
                        default => null,
                    };

                    if ($productModel) {
                        $productModel->syncTotalStock();
                    }

                    // 3. Catat di StockLog
                    StockLog::create([
                        'branch_id' => $branchId,
                        'user_id' => $actor->id,
                        'product_type' => $item->product_type,
                        'product_id' => $item->product_id,
                        'product_name' => $item->product_name ?: ($productModel?->name ?? 'Produk'),
                        'type' => 'OUT',
                        'quantity' => $item->quantity,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockAfter,
                        'notes' => 'Pesanan Selesai (' . ($item->transaction_code ?: 'Order #' . $item->id) . ') oleh ' . $actor->name,
                    ]);

                    $item->stock_deducted = true;
                    $item->payment_status = 'paid';
                }

                $item->status = $newStatus;
                $item->save();
            }
        });

        return $this->redirectAfterOrderAction(
            $request,
            'Status pesanan berhasil diperbarui menjadi ' . strtoupper($newStatus) . '.'
        );
    }

    public function verifyPayment(Request $request, Order $order)
    {
        $actor = Auth::user();
        abort_unless($this->canManageOrder($actor, $order), 403, 'Anda hanya berhak memverifikasi pembayaran cabang Anda sendiri.');

        $request->validate([
            'payment_action' => 'required|in:approve,reject',
        ]);

        $newPaymentStatus = $request->payment_action === 'approve' ? 'paid' : 'unpaid';

        if ($order->transaction_code) {
            Order::where('transaction_code', $order->transaction_code)->update([
                'payment_status' => $newPaymentStatus,
            ]);
        } else {
            $order->update(['payment_status' => $newPaymentStatus]);
        }

        $message = $newPaymentStatus === 'paid'
            ? 'Pembayaran pesanan berhasil diverifikasi (LUNAS).'
            : 'Bukti pembayaran ditolak, status dikembalikan menjadi BELUM BAYAR.';

        return $this->redirectAfterOrderAction($request, $message);
    }

    public function cancel(Order $order)
    {
        $user = Auth::user();

        // Pelanggan hanya bisa membatalkan pesanannya sendiri yang masih pending
        abort_unless($user->role === 'PELANGGAN' && $order->user_id === $user->id, 403);

        if ($order->status !== 'pending') {
            return back()->with('error', 'Pesanan yang sudah diproses tidak dapat dibatalkan.');
        }

        if ($order->transaction_code) {
            Order::where('transaction_code', $order->transaction_code)->update(['status' => 'batal']);
        } else {
            $order->update(['status' => 'batal']);
        }

        return redirect()->route('orders.index')->with('success', 'Pesanan berhasil dibatalkan.');
    }

    public function pay(Request $request, Order $order)
    {
        $user = Auth::user();
        abort_unless($user->role === 'PELANGGAN' && $order->user_id === $user->id, 403);

        $request->validate([
            'payment_method' => 'required|in:bayar_di_toko,qris',
            'payment_receipt' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
        ]);

        $receiptPath = $order->payment_receipt;
        if ($request->hasFile('payment_receipt')) {
            $receiptPath = $request->file('payment_receipt')->store('receipts', 'public');
        }

        $paymentStatus = ($request->payment_method === 'qris' && $receiptPath) ? 'pending' : 'unpaid';

        $data = [
            'payment_method' => $request->payment_method,
            'payment_receipt' => $receiptPath,
            'payment_status' => $paymentStatus,
        ];

        if ($order->transaction_code) {
            Order::where('transaction_code', $order->transaction_code)->update($data);
        } else {
            $order->update($data);
        }

        return redirect()->route('orders.index')->with('success', 'Informasi pembayaran berhasil diperbarui.');
    }

    public function update(Request $request, Order $order)
    {
        abort_unless($this->canManageOrder(Auth::user(), $order), 403, 'Anda hanya berhak mengubah data pesanan cabang Anda sendiri.');

        $validated = $request->validate([
            'planned_visit_date' => 'nullable|date',
            'customer_address' => 'nullable|string|max:500',
            'customer_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\s().-]*$/'],
            'prescription' => 'required|array',
            'prescription.od' => 'required|array',
            'prescription.od.sph' => 'nullable|numeric|between:-30,30',
            'prescription.od.cyl' => 'nullable|numeric|between:-30,30',
            'prescription.od.ax' => 'nullable|integer|between:0,180',
            'prescription.od.pd' => 'nullable|numeric|between:0,100',
            'prescription.os' => 'required|array',
            'prescription.os.sph' => 'nullable|numeric|between:-30,30',
            'prescription.os.cyl' => 'nullable|numeric|between:-30,30',
            'prescription.os.ax' => 'nullable|integer|between:0,180',
            'prescription.os.pd' => 'nullable|numeric|between:0,100',
            'prescription.add' => 'nullable|numeric|between:-30,30',
        ]);

        $orderData = [
            'planned_visit_date' => $validated['planned_visit_date'] ?? null,
            'customer_address' => $validated['customer_address'] ?? null,
            'customer_phone' => $validated['customer_phone'] ?? null,
            'prescription' => $validated['prescription'],
        ];

        if ($order->transaction_code) {
            Order::where('transaction_code', $order->transaction_code)
                ->when($order->user_id, fn ($q) => $q->where('user_id', $order->user_id))
                ->update($orderData);
        } else {
            $order->update($orderData);
        }

        return $this->redirectAfterOrderAction($request, 'Data transaksi berhasil diperbarui.');
    }

    private function resolveBranchByOrderValue(?string $branchValue): ?Branch
    {
        if (! $branchValue) {
            return null;
        }

        return Branch::query()
            ->where('code', $branchValue)
            ->when(ctype_digit($branchValue), fn ($q) => $q->orWhere('id', (int) $branchValue))
            ->first();
    }

    private function canManageOrder(User $user, Order $order): bool
    {
        $role = strtoupper((string) $user->role);

        if ($role === 'ADMIN') {
            return true;
        }

        if ($role !== 'KARYAWAN') {
            return false;
        }

        if (! $user->branch_id) {
            return true;
        }

        $orderBranch = $this->resolveBranchByOrderValue($order->branch_id);

        return $orderBranch !== null && (int) $orderBranch->id === (int) $user->branch_id;
    }

    private function redirectAfterOrderAction(Request $request, string $message, string $type = 'success')
    {
        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && $redirectTo !== '') {
            if (str_starts_with($redirectTo, '/') && ! str_starts_with($redirectTo, '//')) {
                return redirect($redirectTo)->with($type, $message);
            }

            $parsed = parse_url($redirectTo);
            if (
                is_array($parsed)
                && ($parsed['host'] ?? null) === $request->getHost()
                && isset($parsed['path'])
                && str_starts_with($parsed['path'], '/')
            ) {
                $target = $parsed['path'] . (isset($parsed['query']) ? '?' . $parsed['query'] : '');

                return redirect($target)->with($type, $message);
            }
        }

        return redirect()->route('orders.index')->with($type, $message);
    }

    private function distanceInKilometers(float $latitudeFrom, float $longitudeFrom, float $latitudeTo, float $longitudeTo): float
    {
        $earthRadius = 6371;
        $latitudeDelta = deg2rad($latitudeTo - $latitudeFrom);
        $longitudeDelta = deg2rad($longitudeTo - $longitudeFrom);
        $a = sin($latitudeDelta / 2) ** 2
            + cos(deg2rad($latitudeFrom)) * cos(deg2rad($latitudeTo)) * sin($longitudeDelta / 2) ** 2;

        return round($earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a)), 2);
    }
}

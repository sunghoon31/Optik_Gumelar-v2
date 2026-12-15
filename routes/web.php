<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AccessoryController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\FrameController;
use App\Http\Controllers\LensController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductCatalogController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\RoleMiddleware;
use App\Models\Frame;
use App\Models\Accessory;
use App\Models\Lens;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('home');
});
Route::get('/tentang-kami', function () {
    return view('about');
});
Route::get('/info-lensa', function () {
    return view('lens-info');
})->name('info-lensa');
Route::get('/cabang', function () {
    return view('cabang');
});
Route::get('/produk', [ProductCatalogController::class, 'index'])->name('products.index');
Route::get('/produk/frame', function () {
    $frames = Frame::latest()->get();

    return view('frame', compact('frames'));
});
Route::get('/produk/lensa', function () {
    $lenses = Lens::latest()->get();

    return view('lensa', compact('lenses'));
});
Route::get('/produk/aksesoris', function () {
    $accessories = Accessory::latest()->get();

    return view('aksesoris', compact('accessories'));
});

Route::get('/keranjang', [CartController::class, 'index'])->name('cart.index');
Route::post('/keranjang/tambah', [CartController::class, 'add'])->name('cart.add');
Route::post('/beli-sekarang', [CartController::class, 'buyNow'])->name('cart.buyNow');
Route::patch('/keranjang/{key}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/keranjang/{key}', [CartController::class, 'remove'])->name('cart.remove');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
    Route::get('/auth/google/redirect', [AuthController::class, 'redirectToGoogle'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/pengaturan/profil', [ProfileSettingsController::class, 'edit'])->name('settings.profile.edit');
    Route::put('/pengaturan/profil', [ProfileSettingsController::class, 'update'])->name('settings.profile.update');

    Route::get('/dashboard', function () {
        $user = auth()->user();
        $totalUsers = User::count();
        $totalLenses = Lens::count();
        $totalFrames = Frame::count();
        $totalAccessories = Accessory::count();
        $totalProducts = $totalLenses + $totalFrames + $totalAccessories;

        $totalRevenue = \App\Models\Order::where('status', 'selesai')->sum('total_price');
        $allOrdersCount = \App\Models\Order::count();
        $branches = \App\Models\Branch::withCount(['orders'])->get();

        $branchStats = \App\Models\Branch::withCount(['orders'])
            ->with(['stocks'])
            ->get()
            ->map(function ($branch) {
                $totalStock = $branch->stocks->sum('stock');
                $revenue = \App\Models\Order::where('status', 'selesai')
                    ->where(function ($q) use ($branch) {
                        $q->where('branch_id', $branch->code)->orWhere('branch_id', (string) $branch->id);
                    })
                    ->sum('total_price');
                return [
                    'id' => $branch->id,
                    'name' => $branch->name,
                    'code' => $branch->code,
                    'orders_count' => $branch->orders_count,
                    'total_stock' => $totalStock,
                    'revenue' => $revenue,
                ];
            });

        $orderStatusCounts = [
            'pending' => \App\Models\Order::where('status', 'pending')->count(),
            'selesai' => \App\Models\Order::where('status', 'selesai')->count(),
            'batal' => \App\Models\Order::where('status', 'batal')->count(),
        ];

        $role = strtoupper((string) ($user?->role ?? 'PELANGGAN'));

        $adminPendingOrders = $role === 'ADMIN'
            ? \App\Models\Order::where('status', 'pending')
                ->with(['user', 'lens', 'frame', 'accessory', 'branchRecord'])
                ->latest()
                ->take(10)
                ->get()
            : collect();

        // Karyawan-specific dashboard stats
        $employeeBranch = null;
        $employeeBranchStock = 0;
        $employeeBranchOrdersCount = 0;
        $employeeBranchPendingOrders = 0;
        $employeeBranchRevenue = 0;
        $employeeBranchRecentOrders = collect();

        if ($user && $role === 'KARYAWAN') {
            $employeeBranch = $user->branch ?? \App\Models\Branch::first();
            if ($employeeBranch) {
                $employeeBranchStock = (int) \App\Models\BranchStock::where('branch_id', $employeeBranch->id)->sum('stock');
                $employeeBranchOrdersCount = \App\Models\Order::where(function ($q) use ($employeeBranch) {
                    $q->where('branch_id', $employeeBranch->code)
                      ->orWhere('branch_id', (string) $employeeBranch->id);
                })->count();
                $employeeBranchPendingOrders = \App\Models\Order::where(function ($q) use ($employeeBranch) {
                    $q->where('branch_id', $employeeBranch->code)
                      ->orWhere('branch_id', (string) $employeeBranch->id);
                })->where('status', 'pending')->count();
                $employeeBranchRevenue = (float) \App\Models\Order::where(function ($q) use ($employeeBranch) {
                    $q->where('branch_id', $employeeBranch->code)
                      ->orWhere('branch_id', (string) $employeeBranch->id);
                })->where('status', 'selesai')->sum('total_price');
                $employeeBranchRecentOrders = \App\Models\Order::where(function ($q) use ($employeeBranch) {
                    $q->where('branch_id', $employeeBranch->code)
                      ->orWhere('branch_id', (string) $employeeBranch->id);
                })
                    ->with(['user', 'lens', 'frame', 'accessory'])
                    ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                    ->latest()
                    ->take(10)
                    ->get();
            }
        }

        $customerOrders = $user && $user->role === 'PELANGGAN'
            ? \App\Models\Order::where('user_id', $user->id)->with(['lens', 'frame', 'accessory'])->latest()->get()
            : collect();

        $pendingOrders = $customerOrders->where('status', 'pending')->count();
        $completedOrders = $customerOrders->where('status', 'selesai')->count();
        $canceledOrders = $customerOrders->where('status', 'batal')->count();
        $branchOrder = $user && $user->role === 'PELANGGAN'
            ? \App\Models\Order::where('user_id', $user->id)->whereNotNull('branch_id')->latest()->first()
            : null;

        return view('dashboard', compact(
            'user',
            'role',
            'totalUsers',
            'totalLenses',
            'totalFrames',
            'totalAccessories',
            'totalProducts',
            'customerOrders',
            'pendingOrders',
            'completedOrders',
            'canceledOrders',
            'branchOrder',
            'totalRevenue',
            'allOrdersCount',
            'branches',
            'branchStats',
            'orderStatusCounts',
            'adminPendingOrders',
            'employeeBranch',
            'employeeBranchStock',
            'employeeBranchOrdersCount',
            'employeeBranchPendingOrders',
            'employeeBranchRevenue',
            'employeeBranchRecentOrders'
        ));
    });

    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware(RoleMiddleware::class . ':ADMIN')->group(function () {
        Route::resource('users', UserController::class);
    });

    Route::middleware(RoleMiddleware::class . ':KARYAWAN,ADMIN')->group(function () {
        Route::get('/kasir', [\App\Http\Controllers\CashierController::class, 'index'])->name('cashier.index');
        Route::post('/kasir/checkout', [\App\Http\Controllers\CashierController::class, 'checkout'])->name('cashier.checkout');
        Route::resource('lenses', LensController::class);
        Route::resource('frames', FrameController::class);
        Route::resource('accessories', AccessoryController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');
        Route::post('/stocks', [StockController::class, 'update'])->name('stocks.update');
        Route::get('/stocks/export', [StockController::class, 'export'])->name('stocks.export');
    });

    Route::middleware(RoleMiddleware::class . ':PELANGGAN,KARYAWAN,ADMIN')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::post('/orders', [OrderController::class, 'store'])->name('orders.store');
        Route::get('/checkout', [OrderController::class, 'checkout'])->name('checkout.index');
        Route::post('/checkout', [OrderController::class, 'confirmCheckout'])->name('checkout.confirm');
        Route::patch('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])->name('orders.pay');
        Route::middleware(RoleMiddleware::class . ':KARYAWAN,ADMIN')->group(function () {
            Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
            Route::patch('/orders/{order}/verify-payment', [OrderController::class, 'verifyPayment'])->name('orders.verifyPayment');
            Route::patch('/orders/{order}', [OrderController::class, 'update'])->name('orders.update');
        });
    });

    Route::middleware(RoleMiddleware::class . ':PELANGGAN')->group(function () {
        Route::get('/cart', [CartController::class, 'index'])->name('customer.cart.index');
        Route::post('/cart', [CartController::class, 'add'])->name('customer.cart.add');
        Route::patch('/cart/{key}', [CartController::class, 'update'])->name('customer.cart.update');
        Route::delete('/cart/{key}', [CartController::class, 'remove'])->name('customer.cart.remove');
        Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
    });
});
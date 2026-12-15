@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $role = strtoupper((string) ($role ?? (Auth::user()->role ?? 'PELANGGAN')));
    $nama = Auth::user()->name ?? 'Pengguna';
@endphp

@if (session('success'))
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-linear-to-r from-[#075766] to-[#087f8c] p-5 rounded-2xl text-white shadow-lg shadow-teal-900/10">
    <div>
        <h1 class="text-2xl font-bold">
            @if($role === 'ADMIN')
                Selamat Datang, Administrator! 👋
            @elseif($role === 'KARYAWAN')
                Selamat Datang, Karyawan! 👋
            @else
                Selamat Datang, {{ $nama }}! 👋
            @endif
        </h1>
        <p class="text-teal-100 text-sm mt-1">
            @if($role === 'ADMIN')
                Ringkasan operasional Optik Gumelar secara lengkap.
            @elseif($role === 'KARYAWAN')
                Pantau data produk dan status pesanan hari ini.
            @else
                Lihat produk dan status pesanan Anda.
            @endif
        </p>
        @if($branchOrder)
            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-white/90">
                <span><i class="bi bi-geo-alt mr-1" aria-hidden="true"></i>Cabang pilihan: <strong>{{ $branchOrder->branch_name }}</strong></span>
                <span><i class="bi bi-signpost-2 mr-1" aria-hidden="true"></i>{{ number_format($branchOrder->branch_distance_km, 2, ',', '.') }} km dari lokasi saat checkout (perkiraan garis lurus)</span>
            </div>
        @endif
    </div>
    <div class="flex flex-wrap items-center gap-2">
        @if(in_array($role, ['ADMIN', 'KARYAWAN']))
            <a href="{{ route('cashier.index') }}" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-amber-400 px-4 py-2 text-sm font-bold text-slate-900 shadow-md hover:bg-amber-300 transition focus:outline-none focus:ring-2 focus:ring-amber-300">
                <i class="bi bi-shop-window" aria-hidden="true"></i>
                <span>Layani Pembelian (Kasir)</span>
            </a>
        @endif
        <a href="/" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-white/40 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/10 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-teal-800">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Beranda</span>
        </a>
    </div>
</div>

@if($role === 'ADMIN')
    <!-- Statistik Utama Admin -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Total Omzet</p>
                    <h3 class="text-2xl font-extrabold text-teal-800 mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</h3>
                </div>
                <div class="bg-teal-50 text-teal-700 w-11 h-11 rounded-2xl flex items-center justify-center text-lg"><i class="bi bi-cash-stack"></i></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Total Transaksi</p>
                    <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $allOrdersCount }}</h3>
                </div>
                <div class="bg-blue-50 text-blue-600 w-11 h-11 rounded-2xl flex items-center justify-center text-lg"><i class="bi bi-receipt"></i></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Total Produk</p>
                    <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $totalProducts }}</h3>
                </div>
                <div class="bg-emerald-50 text-emerald-600 w-11 h-11 rounded-2xl flex items-center justify-center text-lg"><i class="bi bi-box-seam"></i></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Total User</p>
                    <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $totalUsers }}</h3>
                </div>
                <div class="bg-purple-50 text-purple-600 w-11 h-11 rounded-2xl flex items-center justify-center text-lg"><i class="bi bi-people-fill"></i></div>
            </div>
        </div>
    </div>

    <!-- Ringkasan 4 Cabang Optik Gumelar -->
    <div class="mb-8">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-slate-800 text-lg flex items-center gap-2">
                <i class="bi bi-geo-alt-fill text-teal-700"></i> Status & Persediaan 4 Cabang
            </h3>
            <a href="{{ route('stocks.index') }}" class="text-xs font-bold text-teal-700 hover:text-teal-900">Lihat Semua Stok & Mutasi &rarr;</a>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($branches as $b)
                <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-sm hover:border-teal-600 transition flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-teal-700 uppercase tracking-wider">{{ $b->code }}</span>
                            <span class="badge bg-teal-50 text-teal-800 border border-teal-200 text-[11px] font-bold">{{ $b->orders_count }} Pesanan</span>
                        </div>
                        <h4 class="font-bold text-slate-900 text-base mt-2">{{ $b->name }}</h4>
                        <p class="text-xs text-slate-500 mt-1 line-clamp-1">{{ $b->address }}</p>
                        <p class="text-xs text-slate-400 mt-0.5"><i class="bi bi-telephone me-1"></i>{{ $b->phone }}</p>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                        <a href="{{ route('stocks.index', ['branch_id' => $b->id]) }}" class="text-xs font-bold text-teal-700 hover:underline">
                            <i class="bi bi-boxes me-1"></i>Stok Cabang
                        </a>
                        <a href="{{ route('orders.index', ['branch' => $b->code]) }}" class="text-xs font-bold text-slate-600 hover:text-teal-700 hover:underline">
                            <i class="bi bi-receipt me-1"></i>Pesanan &rarr;
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Grafik Analitik Transaksi & Stok 4 Cabang -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between mb-4">
                <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <i class="bi bi-bar-chart-fill text-teal-700"></i> Perbandingan Omzet per Cabang
                </h4>
                <span class="text-xs bg-teal-50 text-teal-700 font-semibold px-2.5 py-1 rounded-full">Real-time</span>
            </div>
            <div class="relative" style="height: 240px;">
                <canvas id="branchRevenueChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between mb-4">
                <h4 class="font-bold text-slate-800 text-sm flex items-center gap-2">
                    <i class="bi bi-pie-chart-fill text-teal-700"></i> Distribusi Persediaan Stok per Cabang
                </h4>
                <span class="text-xs bg-blue-50 text-blue-700 font-semibold px-2.5 py-1 rounded-full">Unit Barang</span>
            </div>
            <div class="relative" style="height: 240px;">
                <canvas id="branchStockChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Pesanan Menunggu ACC (Semua Cabang) -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 mb-8">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h3 class="font-bold text-slate-800 text-base flex items-center gap-2">
                <i class="bi bi-hourglass-split text-amber-500"></i> Pesanan Menunggu ACC (Semua Cabang)
                <span class="badge bg-warning text-dark">{{ ($adminPendingOrders ?? collect())->count() }}</span>
            </h3>
            <a href="{{ route('orders.index', ['status' => 'pending']) }}" class="text-xs font-bold text-teal-700 hover:text-teal-900">
                Kelola Semua Pesanan &rarr;
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-600">
                <thead class="text-xs text-slate-400 uppercase bg-slate-50">
                    <tr>
                        <th class="py-2.5 px-3">Transaksi & Cabang</th>
                        <th class="py-2.5 px-3">Pelanggan</th>
                        <th class="py-2.5 px-3">Produk</th>
                        <th class="py-2.5 px-3">Total & Bayar</th>
                        <th class="py-2.5 px-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($adminPendingOrders ?? [] as $order)
                        <tr class="hover:bg-slate-50/50">
                            <td class="py-2.5 px-3">
                                <div class="font-mono text-xs font-bold text-slate-800">{{ $order->transaction_code ?? '#' . $order->id }}</div>
                                <div class="text-[11px] text-teal-700 font-semibold"><i class="bi bi-geo-alt-fill me-1"></i>{{ $order->branch_name ?? ($order->branchRecord?->name ?? 'Pusat') }}</div>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-semibold text-slate-800">{{ $order->customer_name ?: ($order->user->name ?? 'Tamu') }}</div>
                                <div class="text-[11px] text-slate-400">{{ $order->customer_phone ?: ($order->user->phone ?? '-') }}</div>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="line-clamp-1 font-medium text-slate-800">
                                    {{ $order->product_name ?: ($order->frame->name ?? ($order->lens->name ?? ($order->accessory->name ?? 'Produk'))) }}
                                </div>
                                <div class="text-[11px] text-slate-400">{{ $order->quantity }} pcs &middot; {{ $order->created_at->format('d M Y H:i') }}</div>
                            </td>
                            <td class="py-2.5 px-3">
                                <div class="font-bold text-teal-800">Rp {{ number_format($order->total_price, 0, ',', '.') }}</div>
                                @if($order->payment_status === 'paid')
                                    <span class="badge bg-success" style="font-size: 10px;">Lunas</span>
                                @elseif($order->payment_status === 'pending')
                                    <span class="badge bg-warning text-dark" style="font-size: 10px;">Verifikasi QRIS</span>
                                @else
                                    <span class="badge bg-secondary" style="font-size: 10px;">{{ $order->payment_method === 'qris' ? 'QRIS Belum Bayar' : 'Bayar di Toko' }}</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 text-center">
                                <div class="d-flex flex-wrap justify-content-center gap-1">
                                    <form action="{{ route('orders.updateStatus', $order) }}" method="POST" class="d-inline-block js-swal-confirm"
                                        data-confirm-title="ACC &amp; Selesaikan Pesanan?"
                                        data-confirm-text="Pembayaran akan ditandai Lunas dan stok cabang akan terpotong."
                                        data-confirm-icon="question"
                                        data-confirm-button="Ya, ACC &amp; Selesaikan"
                                        data-confirm-color="#167b68">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="selesai">
                                        <input type="hidden" name="redirect_to" value="/dashboard">
                                        <button type="submit" class="btn btn-success btn-sm fw-bold">
                                            <i class="bi bi-check-circle me-1"></i>ACC
                                        </button>
                                    </form>
                                    @if($order->payment_status === 'pending')
                                        <form action="{{ route('orders.verifyPayment', $order) }}" method="POST" class="d-inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="payment_action" value="approve">
                                            <input type="hidden" name="redirect_to" value="/dashboard">
                                            <button type="submit" class="btn btn-info text-dark btn-sm fw-bold">Verifikasi</button>
                                        </form>
                                    @endif
                                    <form action="{{ route('orders.updateStatus', $order) }}" method="POST" class="d-inline-block js-swal-confirm"
                                        data-confirm-title="Batalkan Pesanan?"
                                        data-confirm-text="Pesanan akan dibatalkan dan stok cabang tetap aman."
                                        data-confirm-icon="warning"
                                        data-confirm-button="Ya, Batalkan"
                                        data-confirm-color="#dc2626">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="batal">
                                        <input type="hidden" name="redirect_to" value="/dashboard">
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Batal</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-slate-400">
                                Tidak ada pesanan pending saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 lg:col-span-1">
            <h3 class="font-bold text-slate-800 text-base mb-4 flex items-center gap-2"><i class="bi bi-lightning-charge text-amber-500"></i> Aksi Cepat</h3>
            <div class="space-y-3">
                <a href="{{ route('orders.index') }}" class="w-full flex items-center justify-between p-3 rounded-xl bg-teal-50 hover:bg-teal-100 text-teal-800 transition text-sm font-semibold"><span class="flex items-center gap-3"><i class="bi bi-receipt"></i> Kelola Pesanan &amp; ACC</span><i class="bi bi-chevron-right text-xs"></i></a>
                <a href="{{ route('cashier.index', ['tab' => 'pesanan']) }}" class="w-full flex items-center justify-between p-3 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-900 transition text-sm font-semibold"><span class="flex items-center gap-3"><i class="bi bi-shop-window"></i> Kasir &amp; Antrean Online</span><i class="bi bi-chevron-right text-xs"></i></a>
                <a href="/lenses" class="w-full flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-blue-50 text-slate-600 hover:text-blue-600 transition text-sm font-medium"><span class="flex items-center gap-3"><i class="bi bi-circle-square"></i> Kelola Lensa</span><i class="bi bi-chevron-right text-xs"></i></a>
                <a href="/frames" class="w-full flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-blue-50 text-slate-600 hover:text-blue-600 transition text-sm font-medium"><span class="flex items-center gap-3"><i class="bi bi-eyeglasses"></i> Kelola Frame</span><i class="bi bi-chevron-right text-xs"></i></a>
                <a href="/users" class="w-full flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-blue-50 text-slate-600 hover:text-blue-600 transition text-sm font-medium"><span class="flex items-center gap-3"><i class="bi bi-people"></i> Kelola User</span><i class="bi bi-chevron-right text-xs"></i></a>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6 lg:col-span-2">
            <h3 class="font-bold text-slate-800 text-base mb-4 flex items-center gap-2"><i class="bi bi-clock-history text-blue-500"></i> Sistem Status</h3>
            <div class="p-4 rounded-xl bg-blue-50/50 border border-blue-100 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-3 h-3 bg-emerald-500 rounded-full animate-pulse"></div>
                    <div>
                        <p class="text-sm font-semibold text-slate-700">Database & Server Terhubung</p>
                        <p class="text-xs text-slate-400">Total produk saat ini: {{ $totalProducts }} item aktif.</p>
                    </div>
                </div>
                <span class="text-xs bg-emerald-100 text-emerald-700 font-bold px-2.5 py-1 rounded-full">Online</span>
            </div>
        </div>
    </div>
@elseif($role === 'KARYAWAN')
    <!-- Banner Cabang Karyawan -->
    <div class="bg-white rounded-2xl shadow-sm border border-teal-100 p-6 mb-8 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-teal-50 text-teal-800 text-xs font-bold uppercase tracking-wider mb-2">
                <i class="bi bi-geo-alt-fill"></i> Cabang Tempat Tugas Anda
            </div>
            <h2 class="text-2xl font-extrabold text-slate-800">
                {{ $employeeBranch->name ?? 'Cabang Optik Gumelar' }}
                <span class="text-sm font-normal text-slate-400">({{ $employeeBranch->code ?? '-' }})</span>
            </h2>
            <p class="text-slate-600 text-sm mt-1">
                <i class="bi bi-pin-map me-1 text-teal-700"></i>{{ $employeeBranch->address ?? 'Alamat cabang belum diatur' }}
                @if(!empty($employeeBranch->phone))
                    <span class="mx-2 text-slate-300">|</span>
                    <i class="bi bi-telephone me-1 text-teal-700"></i>{{ $employeeBranch->phone }}
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('cashier.index') }}" class="btn btn-warning text-dark btn-sm fw-bold px-3 py-2 rounded-xl shadow-sm">
                <i class="bi bi-shop-window me-1"></i> Kasir Cabang
            </a>
            <a href="{{ route('stocks.index', ['branch_id' => $employeeBranch->id ?? null]) }}" class="btn btn-outline-teal btn-sm fw-semibold px-3 py-2 rounded-xl">
                <i class="bi bi-boxes me-1"></i> Inventaris Cabang
            </a>
            <a href="{{ route('orders.index') }}" class="btn btn-teal text-white btn-sm fw-semibold px-3 py-2 rounded-xl">
                <i class="bi bi-receipt me-1"></i> Pesanan Cabang
            </a>
        </div>
    </div>

    <!-- Statistik Personal Cabang Karyawan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Stok Fisik di Cabang</p>
                    <h3 class="text-2xl font-extrabold text-teal-800 mt-1">{{ number_format($employeeBranchStock, 0, ',', '.') }} unit</h3>
                    <span class="text-xs text-slate-500">Total akumulasi stok cabang</span>
                </div>
                <div class="bg-teal-50 text-teal-700 w-11 h-11 rounded-2xl flex items-center justify-center text-lg"><i class="bi bi-boxes"></i></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Pesanan Menunggu</p>
                    <h3 class="text-2xl font-extrabold text-amber-600 mt-1">{{ $employeeBranchPendingOrders }}</h3>
                    <span class="text-xs text-slate-500">Perlu diproses / di-acc</span>
                </div>
                <div class="bg-amber-50 text-amber-600 w-11 h-11 rounded-2xl flex items-center justify-center text-lg"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Total Pesanan Cabang</p>
                    <h3 class="text-2xl font-extrabold text-blue-600 mt-1">{{ $employeeBranchOrdersCount }}</h3>
                    <span class="text-xs text-slate-500">Semua riwayat pesanan</span>
                </div>
                <div class="bg-blue-50 text-blue-600 w-11 h-11 rounded-2xl flex items-center justify-center text-lg"><i class="bi bi-receipt"></i></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Omzet Selesai Cabang</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">Rp {{ number_format($employeeBranchRevenue, 0, ',', '.') }}</h3>
                    <span class="text-xs text-slate-500">Pesanan terkonfirmasi selesai</span>
                </div>
                <div class="bg-emerald-50 text-emerald-600 w-11 h-11 rounded-2xl flex items-center justify-center text-lg"><i class="bi bi-cash-stack"></i></div>
            </div>
        </div>
    </div>

    <!-- Menu Akses Cepat & Pesanan Cabang Terbaru -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
        <!-- Menu Cepat Kelola -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6">
            <h3 class="font-bold text-slate-800 text-base mb-4 flex items-center gap-2">
                <i class="bi bi-lightning-charge text-amber-500"></i> Kelola Produk & Stok
            </h3>
            <div class="space-y-3">
                <a href="/frames" class="w-full flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-teal-50 text-slate-700 hover:text-teal-800 transition text-sm font-semibold border border-slate-100">
                    <span class="flex items-center gap-3"><i class="bi bi-eyeglasses text-teal-700"></i> Kelola Stok Frame Cabang</span>
                    <i class="bi bi-chevron-right text-xs text-slate-400"></i>
                </a>
                <a href="/lenses" class="w-full flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-teal-50 text-slate-700 hover:text-teal-800 transition text-sm font-semibold border border-slate-100">
                    <span class="flex items-center gap-3"><i class="bi bi-circle-square text-teal-700"></i> Kelola Stok Lensa Cabang</span>
                    <i class="bi bi-chevron-right text-xs text-slate-400"></i>
                </a>
                <a href="/accessories" class="w-full flex items-center justify-between p-3 rounded-xl bg-slate-50 hover:bg-teal-50 text-slate-700 hover:text-teal-800 transition text-sm font-semibold border border-slate-100">
                    <span class="flex items-center gap-3"><i class="bi bi-box-seam text-teal-700"></i> Kelola Aksesoris Cabang</span>
                    <i class="bi bi-chevron-right text-xs text-slate-400"></i>
                </a>
                <a href="{{ route('stocks.index') }}" class="w-full flex items-center justify-between p-3 rounded-xl bg-teal-50 text-teal-800 transition text-sm font-semibold border border-teal-200">
                    <span class="flex items-center gap-3"><i class="bi bi-journal-text text-teal-700"></i> Detail Stok & Log Mutasi</span>
                    <i class="bi bi-chevron-right text-xs text-teal-600"></i>
                </a>
            </div>
        </div>

        <!-- Tabel Pesanan Cabang Terbaru -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="font-bold text-slate-800 text-base flex items-center gap-2">
                    <i class="bi bi-clock-history text-teal-700"></i> Pesanan Terbaru Cabang {{ $employeeBranch->name ?? '' }}
                </h3>
                <a href="{{ route('orders.index') }}" class="text-xs font-bold text-teal-700 hover:text-teal-900">
                    Lihat Semua &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="text-xs text-slate-400 uppercase bg-slate-50">
                        <tr>
                            <th class="py-2.5 px-3">Order</th>
                            <th class="py-2.5 px-3">Pelanggan</th>
                            <th class="py-2.5 px-3">Item Produk</th>
                            <th class="py-2.5 px-3">Total</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($employeeBranchRecentOrders as $order)
                            <tr class="hover:bg-slate-50/50">
                                <td class="py-2.5 px-3 font-semibold text-slate-800">
                                    <div class="font-mono text-xs">{{ $order->transaction_code ?? '#' . $order->id }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $order->created_at->format('d M Y') }}</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="font-semibold text-slate-800">{{ $order->customer_name ?: ($order->user->name ?? 'Tamu') }}</div>
                                    <div class="text-[11px] text-slate-400">{{ $order->customer_phone ?: ($order->user->phone ?? '-') }}</div>
                                </td>
                                <td class="py-2.5 px-3">
                                    <div class="line-clamp-1">
                                        {{ $order->product_name ?: ($order->frame->name ?? ($order->lens->name ?? ($order->accessory->name ?? 'Produk'))) }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">{{ $order->quantity }} pcs</div>
                                </td>
                                <td class="py-2.5 px-3 font-bold text-teal-800">
                                    Rp {{ number_format($order->total_price, 0, ',', '.') }}
                                </td>
                                <td class="py-2.5 px-3">
                                    @if($order->status === 'pending')
                                        <span class="badge bg-amber-100 text-amber-800 border border-amber-200">Pending</span>
                                    @elseif($order->status === 'selesai')
                                        <span class="badge bg-emerald-100 text-emerald-800 border border-emerald-200">Selesai</span>
                                    @else
                                        <span class="badge bg-rose-100 text-rose-800 border border-rose-200">Batal</span>
                                    @endif
                                </td>
                                <td class="py-2.5 px-3 text-center">
                                    @if($order->status === 'pending')
                                        <div class="d-flex flex-wrap justify-content-center gap-1">
                                            <form action="{{ route('orders.updateStatus', $order) }}" method="POST" class="d-inline-block js-swal-confirm"
                                                data-confirm-title="ACC &amp; Selesaikan Pesanan?"
                                                data-confirm-text="Pembayaran akan ditandai Lunas dan stok cabang akan terpotong."
                                                data-confirm-icon="question"
                                                data-confirm-button="Ya, ACC &amp; Selesaikan"
                                                data-confirm-color="#167b68">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="selesai">
                                                <input type="hidden" name="redirect_to" value="/dashboard">
                                                <button type="submit" class="btn btn-success btn-sm fw-bold">
                                                    <i class="bi bi-check-circle me-1"></i>ACC
                                                </button>
                                            </form>
                                            <form action="{{ route('orders.updateStatus', $order) }}" method="POST" class="d-inline-block js-swal-confirm"
                                                data-confirm-title="Batalkan Pesanan?"
                                                data-confirm-text="Pesanan akan dibatalkan dan stok cabang tetap aman."
                                                data-confirm-icon="warning"
                                                data-confirm-button="Ya, Batalkan"
                                                data-confirm-color="#dc2626">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="batal">
                                                <input type="hidden" name="redirect_to" value="/dashboard">
                                                <button type="submit" class="btn btn-outline-danger btn-sm">Batal</button>
                                            </form>
                                        </div>
                                    @else
                                        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary btn-sm">Detail</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400">
                                    Belum ada pesanan untuk cabang ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Pesanan Pending</p>
                    <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $pendingOrders ?? 0 }}</h3>
                </div>
                <div class="bg-warning-subtle text-warning w-12 h-12 rounded-2xl flex items-center justify-center text-xl"><i class="bi bi-hourglass-split"></i></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Pesanan Selesai</p>
                    <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $completedOrders ?? 0 }}</h3>
                </div>
                <div class="bg-success-subtle text-success w-12 h-12 rounded-2xl flex items-center justify-center text-xl"><i class="bi bi-check-circle-fill"></i></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider">Pesanan Batal</p>
                    <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $canceledOrders ?? 0 }}</h3>
                </div>
                <div class="bg-danger-subtle text-danger w-12 h-12 rounded-2xl flex items-center justify-center text-xl"><i class="bi bi-x-circle-fill"></i></div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 gap-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-6">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="font-bold text-slate-800 text-base mb-0 flex items-center gap-2"><i class="bi bi-receipt text-blue-500"></i> Data Pesanan Saya</h3>
                <a href="/orders" class="btn btn-sm btn-primary">Lihat Semua Pesanan</a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Produk</th>
                            <th>Jumlah</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customerOrders ?? [] as $order)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    @if($order->product_type === 'lens')
                                        {{ $order->lens?->name ?? 'Lensa' }}
                                    @elseif($order->product_type === 'accessory')
                                        {{ $order->accessory?->name ?? 'Aksesoris' }}
                                    @else
                                        {{ $order->frame?->name ?? 'Frame' }}
                                    @endif
                                </td>
                                <td>{{ $order->quantity }}</td>
                                <td>Rp {{ number_format($order->total_price, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge bg-{{ $order->status === 'selesai' ? 'success' : ($order->status === 'batal' ? 'danger' : 'warning text-dark') }}">
                                        {{ strtoupper($order->status) }}
                                    </span>
                                </td>
                                <td>
                                    @if($order->status === 'pending')
                                        Harus datang ke toko untuk proses selanjutnya.
                                    @elseif($order->status === 'selesai')
                                        Pesanan telah selesai.
                                    @else
                                        Pesanan dibatalkan.
                                    @endif
                                </td>
                                <td class="text-center text-nowrap">
                                    @if($order->status === 'pending')
                                        <a href="{{ route('orders.index') }}" class="btn btn-sm btn-teal text-white fw-bold px-3 shadow-sm">
                                            <i class="bi bi-credit-card me-1"></i>Bayar
                                        </a>
                                    @else
                                        <a href="{{ route('orders.index') }}" class="btn btn-sm btn-outline-teal fw-semibold px-3">
                                            Detail
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-4 text-muted">Belum ada data pesanan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endif

@if($role === 'ADMIN' || $role === 'KARYAWAN')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const branchNames = @json(($branchStats ?? collect())->pluck('name'));
            const branchRevenues = @json(($branchStats ?? collect())->pluck('revenue'));
            const branchStocks = @json(($branchStats ?? collect())->pluck('total_stock'));

            // Chart Omzet
            const ctxRev = document.getElementById('branchRevenueChart');
            if (ctxRev && branchNames.length > 0) {
                new Chart(ctxRev, {
                    type: 'bar',
                    data: {
                        labels: branchNames,
                        datasets: [{
                            label: 'Omzet (Rp)',
                            data: branchRevenues,
                            backgroundColor: ['#0d9488', '#0891b2', '#0284c7', '#4f46e5'],
                            borderRadius: 8,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    label: function(ctx) {
                                        return 'Rp ' + Number(ctx.raw).toLocaleString('id-ID');
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: function(value) {
                                        return 'Rp ' + (value >= 1000000 ? (value/1000000) + 'jt' : value.toLocaleString('id-ID'));
                                    }
                                }
                            }
                        }
                    }
                });
            }

            // Chart Stok
            const ctxStock = document.getElementById('branchStockChart');
            if (ctxStock && branchNames.length > 0) {
                new Chart(ctxStock, {
                    type: 'doughnut',
                    data: {
                        labels: branchNames,
                        datasets: [{
                            data: branchStocks,
                            backgroundColor: ['#0d9488', '#06b6d4', '#3b82f6', '#6366f1'],
                            hoverOffset: 6
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                position: 'right'
                            }
                        }
                    }
                });
            }
        });
    </script>
@endif

@endsection
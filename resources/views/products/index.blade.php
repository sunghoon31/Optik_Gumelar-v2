@extends('layouts.landlayout')

@section('content')
<div class="max-w-7xl mx-auto px-6 lg:px-8 py-10">

    <!-- Breadcrumb -->
    <nav class="text-sm text-slate-500 mb-6 flex items-center gap-2">
        <a href="/" class="hover:text-teal-700 transition">Beranda</a>
        <span>/</span>
        <span class="text-slate-900 font-medium">Katalog Produk</span>
    </nav>

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
        <div>
            <h1 class="text-3xl md:text-4xl font-bold text-slate-900 tracking-tight">Katalog Produk Optik Gumelar</h1>
            <p class="text-slate-500 mt-2 max-w-2xl text-sm md:text-base">Temukan seluruh koleksi frame, lensa resep berkualitas, serta aksesoris perawatan kacamata dengan stok realtime di seluruh cabang kami.</p>
        </div>

        <!-- Search Bar Form -->
        <form action="{{ route('products.index') }}" method="GET" class="w-full md:w-80">
            @if(request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <div class="relative">
                <input 
                    type="text" 
                    name="q" 
                    value="{{ $searchQuery }}" 
                    placeholder="Cari frame, lensa, aksesoris..." 
                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100 focus:outline-none transition"
                >
                <i class="bi bi-search absolute left-3.5 top-3 text-slate-400"></i>
                @if($searchQuery)
                    <a href="{{ route('products.index', ['category' => $activeCategory]) }}" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs py-0.5 px-1.5 rounded-full bg-slate-100">Reset</a>
                @endif
            </div>
        </form>
    </div>

    <!-- Category Filter Buttons -->
    <div class="flex flex-wrap items-center gap-2 mb-8 border-b border-slate-100 pb-5">
        <a href="{{ route('products.index', ['category' => 'all', 'q' => $searchQuery]) }}" 
           class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ $activeCategory === 'all' ? 'bg-teal-700 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-teal-600 hover:text-teal-700' }}">
            <i class="bi bi-grid-fill me-1.5"></i> Semua Produk ({{ count($products) }})
        </a>
        <a href="{{ route('products.index', ['category' => 'frame', 'q' => $searchQuery]) }}" 
           class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ $activeCategory === 'frame' ? 'bg-teal-700 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-teal-600 hover:text-teal-700' }}">
            <i class="bi bi-eyeglasses me-1.5"></i> Frame Kacamata
        </a>
        <a href="{{ route('products.index', ['category' => 'lens', 'q' => $searchQuery]) }}" 
           class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ $activeCategory === 'lens' ? 'bg-teal-700 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-teal-600 hover:text-teal-700' }}">
            <i class="bi bi-circle-half me-1.5"></i> Lensa
        </a>
        <a href="{{ route('products.index', ['category' => 'accessory', 'q' => $searchQuery]) }}" 
           class="px-4 py-2 rounded-xl text-sm font-semibold transition {{ $activeCategory === 'accessory' ? 'bg-teal-700 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-teal-600 hover:text-teal-700' }}">
            <i class="bi bi-box-seam me-1.5"></i> Aksesoris
        </a>
    </div>

    <!-- Product Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($products as $product)
            <div class="group bg-white border border-slate-200 rounded-2xl overflow-hidden hover:shadow-lg transition flex flex-col justify-between">
                <div>
                    <!-- Product Image Container -->
                    <div class="aspect-4/3 bg-slate-50 flex items-center justify-center overflow-hidden border-b border-slate-100">
                        @if (!empty($product['image']))
                            <img
                                src="{{ $product['image'] }}"
                                alt="{{ $product['name'] }}"
                                class="h-full w-full object-contain p-4 group-hover:scale-105 transition duration-300"
                                loading="lazy"
                            >
                        @else
                            <div class="flex flex-col items-center justify-center text-slate-300 py-10">
                                <i class="bi {{ $product['product_type'] === 'lens' ? 'bi-circle' : ($product['product_type'] === 'frame' ? 'bi-eyeglasses' : 'bi-box-seam') }} text-5xl"></i>
                                <span class="text-xs text-slate-400 mt-2">Gambar belum diunggah</span>
                            </div>
                        @endif
                    </div>

                    <!-- Product Details -->
                    <div class="p-5 pb-0">
                        <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-md {{ $product['product_type'] === 'frame' ? 'bg-sky-50 text-sky-700 border border-sky-200' : ($product['product_type'] === 'lens' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200') }}">
                            {{ $product['category'] ?: ucfirst($product['product_type']) }}
                        </span>
                        <h3 class="font-bold text-slate-900 text-lg leading-snug mt-2.5">{{ $product['name'] }}</h3>
                        <p class="text-sm text-slate-500 mt-1 line-clamp-2">{{ $product['description'] ?: 'Produk pilihan terstandar Optik Gumelar.' }}</p>

                        <!-- Realtime Branch Stock Info -->
                        <div class="mt-4 rounded-xl bg-slate-50 border border-slate-200/80 p-3">
                            <div class="flex items-center justify-between text-xs font-semibold text-slate-700 mb-2">
                                <span class="flex items-center gap-1.5"><i class="bi bi-geo-alt-fill text-teal-700"></i> Stok per Cabang:</span>
                                <span class="text-teal-700 font-bold">Total: {{ $product['stock'] }} unit</span>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5 text-[11px]">
                                @foreach ($branches as $branch)
                                    @php
                                        $bStock = $product['branch_stocks'][$branch->id] ?? 0;
                                    @endphp
                                    <div class="flex items-center justify-between px-2 py-1 rounded bg-white border border-slate-100">
                                        <span class="text-slate-600 truncate mr-1" title="{{ $branch->name }}">{{ str_replace('Optik Gumelar ', '', $branch->name) }}:</span>
                                        <span class="font-bold {{ $bStock > 0 ? 'text-teal-700' : 'text-rose-600' }}">{{ $bStock }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer: Harga & Tombol Transaksi -->
                <div class="p-5 pt-4 mt-4 border-t border-slate-100 flex items-center justify-between gap-3">
                    <div>
                        <span class="text-xs text-slate-400 block">Harga Satuan</span>
                        <span class="font-bold text-slate-900 text-lg">
                            Rp {{ number_format($product['price'], 0, ',', '.') }}
                        </span>
                    </div>

                    @if($product['stock'] > 0)
                        <div class="flex items-center gap-2">
                            <form action="{{ route('cart.add') }}" method="POST" class="ajax-cart-form">
                                @csrf
                                <input type="hidden" name="product_type" value="{{ $product['product_type'] }}">
                                <input type="hidden" name="product_key" value="{{ $product['catalog_key'] }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="inline-flex items-center justify-center gap-1 rounded-xl border border-teal-700 px-3 py-2 text-xs font-bold text-teal-700 hover:bg-teal-50 transition" title="Tambah ke Keranjang">
                                    <i class="bi bi-cart-plus text-sm"></i> <span class="hidden sm:inline">Keranjang</span>
                                </button>
                            </form>

                            <form action="{{ route('cart.buyNow') }}" method="POST">
                                @csrf
                                <input type="hidden" name="product_type" value="{{ $product['product_type'] }}">
                                <input type="hidden" name="product_key" value="{{ $product['catalog_key'] }}">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" class="inline-flex items-center justify-center gap-1 rounded-xl bg-teal-700 px-3.5 py-2 text-xs font-bold text-white hover:bg-teal-800 transition shadow-sm">
                                    <i class="bi bi-bag-check text-sm"></i> <span>Beli</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <span class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 border border-rose-200">
                            Stok Habis
                        </span>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center bg-white rounded-2xl border border-dashed border-slate-200">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-3xl text-slate-400 mb-3">
                    <i class="bi bi-search"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800">Tidak ada produk yang cocok</h3>
                <p class="text-sm text-slate-500 mt-1">Coba gunakan kata kunci pencarian lain atau pilih kategori Semua.</p>
                <a href="{{ route('products.index') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-teal-700 hover:text-teal-800">
                    Reset Filter Pencarian <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        @endforelse
    </div>
</div>
@endsection


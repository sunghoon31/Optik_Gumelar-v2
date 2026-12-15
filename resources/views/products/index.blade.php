@extends('layouts.landlayout')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 safe-floating-cart-padding">

    <!-- Breadcrumb -->
    <nav class="text-xs sm:text-sm text-slate-500 mb-6 flex items-center gap-2" aria-label="Breadcrumb">
        <a href="/" class="hover:text-teal-700 transition flex items-center gap-1">
            <i class="bi bi-house-door text-xs"></i> Beranda
        </a>
        <span class="text-slate-300">/</span>
        <span class="text-slate-800 font-semibold">Katalog Produk</span>
    </nav>

    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 mb-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-teal-700 bg-teal-50 px-3 py-1 rounded-full border border-teal-100">
                Pilihan Terpercaya
            </span>
            <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold text-slate-900 tracking-tight mt-2.5">
                Katalog Produk Optik Gumelar
            </h1>
            <p class="text-slate-600 mt-2 max-w-2xl text-sm sm:text-base leading-relaxed">
                Temukan seluruh koleksi frame, lensa resep berkualitas, dan aksesoris perawatan kacamata dengan ketersediaan stok realtime di seluruh cabang kami.
            </p>
        </div>

        <!-- Search Bar Form (Hybrid: Instant live search + Backend submit) -->
        <form action="{{ route('products.index') }}" method="GET" class="w-full md:w-84" id="search-form">
            @if(request('category'))
                <input type="hidden" name="category" value="{{ request('category') }}">
            @endif
            <div class="relative">
                <input 
                    type="text" 
                    name="q" 
                    id="product-search-input"
                    value="{{ $searchQuery }}" 
                    placeholder="Cari nama, jenis, deskripsi..." 
                    class="w-full pl-10 pr-10 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-teal-600 focus:ring-2 focus:ring-teal-100 focus:outline-none transition shadow-sm bg-white"
                    aria-label="Cari produk"
                    autocomplete="off"
                >
                <i class="bi bi-search absolute left-3.5 top-3 text-slate-400"></i>
                <button 
                    type="button" 
                    id="search-clear-btn" 
                    class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 text-xs py-0.5 px-1.5 rounded-full bg-slate-100 {{ $searchQuery ? '' : 'hidden' }}"
                    title="Hapus pencarian"
                >
                    <i class="bi bi-x"></i>
                </button>
            </div>
        </form>
    </div>

    <!-- Category Filter Tabs -->
    <div class="flex flex-wrap items-center gap-2 mb-6 border-b border-slate-200 pb-4">
        <a href="{{ route('products.index', ['category' => 'all', 'q' => $searchQuery]) }}" 
           class="px-4 py-2 rounded-xl text-sm font-semibold transition flex items-center gap-1.5 {{ $activeCategory === 'all' ? 'bg-teal-700 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-teal-600 hover:text-teal-700' }}">
            <i class="bi bi-grid-fill"></i>
            <span>Semua Produk</span>
            <span class="text-xs px-1.5 py-0.2 rounded-full {{ $activeCategory === 'all' ? 'bg-teal-800 text-white' : 'bg-slate-100 text-slate-600' }}">{{ count($products) }}</span>
        </a>
        <a href="{{ route('products.index', ['category' => 'frame', 'q' => $searchQuery]) }}" 
           class="px-4 py-2 rounded-xl text-sm font-semibold transition flex items-center gap-1.5 {{ $activeCategory === 'frame' ? 'bg-teal-700 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-teal-600 hover:text-teal-700' }}">
            <i class="bi bi-eyeglasses"></i>
            <span>Frame Kacamata</span>
        </a>
        <a href="{{ route('products.index', ['category' => 'lens', 'q' => $searchQuery]) }}" 
           class="px-4 py-2 rounded-xl text-sm font-semibold transition flex items-center gap-1.5 {{ $activeCategory === 'lens' ? 'bg-teal-700 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-teal-600 hover:text-teal-700' }}">
            <i class="bi bi-circle-half"></i>
            <span>Lensa</span>
        </a>
        <a href="{{ route('products.index', ['category' => 'accessory', 'q' => $searchQuery]) }}" 
           class="px-4 py-2 rounded-xl text-sm font-semibold transition flex items-center gap-1.5 {{ $activeCategory === 'accessory' ? 'bg-teal-700 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600 hover:border-teal-600 hover:text-teal-700' }}">
            <i class="bi bi-box-seam"></i>
            <span>Aksesoris</span>
        </a>
    </div>

    <!-- Interactive Filter & Sorting Bar (Client-Side Reactive) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-4 mb-8 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="flex flex-wrap items-center gap-3">
            <!-- Filter Cabang -->
            <div class="flex items-center gap-2">
                <label for="filter-branch" class="text-xs font-bold text-slate-600 uppercase tracking-wider flex items-center gap-1">
                    <i class="bi bi-geo-alt text-teal-700"></i> Cabang:
                </label>
                <select id="filter-branch" class="text-xs sm:text-sm py-1.5 px-3 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="all">Semua Cabang (Toko)</option>
                    @foreach ($branches as $branch)
                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Filter Ketersediaan Stok -->
            <div class="flex items-center gap-2">
                <label for="filter-availability" class="text-xs font-bold text-slate-600 uppercase tracking-wider flex items-center gap-1">
                    <i class="bi bi-check2-circle text-teal-700"></i> Status:
                </label>
                <select id="filter-availability" class="text-xs sm:text-sm py-1.5 px-3 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="all">Semua Status</option>
                    <option value="available">Hanya Tersedia (Ready)</option>
                    <option value="low">Stok Menipis (1 - 5)</option>
                    <option value="out">Stok Habis (0)</option>
                </select>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between lg:justify-end gap-3 pt-3 lg:pt-0 border-t lg:border-t-0 border-slate-100">
            <!-- Pengurutan (Sorting) -->
            <div class="flex items-center gap-2">
                <label for="sort-products" class="text-xs font-bold text-slate-600 uppercase tracking-wider flex items-center gap-1">
                    <i class="bi bi-sort-down text-teal-700"></i> Urutkan:
                </label>
                <select id="sort-products" class="text-xs sm:text-sm py-1.5 px-3 rounded-lg border border-slate-200 bg-slate-50 text-slate-700 font-medium focus:outline-none focus:ring-2 focus:ring-teal-600">
                    <option value="default">Rekomendasi</option>
                    <option value="price-asc">Harga: Terendah ke Tertinggi</option>
                    <option value="price-desc">Harga: Tertinggi ke Terendah</option>
                    <option value="name-asc">Nama: A - Z</option>
                    <option value="stock-desc">Stok: Terbanyak</option>
                </select>
            </div>

            <!-- Live Product Counter -->
            <div class="text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1.5 rounded-lg">
                Menampilkan <span id="visible-count" class="text-teal-700 font-bold">{{ count($products) }}</span> produk
            </div>
        </div>
    </div>

    <!-- Product Grid: 4 cols on desktop lebar (xl), 3 cols on laptop (lg), 2 cols on tablet/phone (sm), 1 col on small phone -->
    <div id="product-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5 sm:gap-6">
        @forelse ($products as $product)
            @php
                $statusType = 'out';
                $statusLabel = 'Habis';
                $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                $dotClass = 'bg-rose-500';

                if ($product['stock'] > 5) {
                    $statusType = 'available';
                    $statusLabel = 'Tersedia';
                    $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                    $dotClass = 'bg-emerald-500';
                } elseif ($product['stock'] > 0) {
                    $statusType = 'low';
                    $statusLabel = 'Stok Menipis';
                    $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
                    $dotClass = 'bg-amber-500';
                }

                $categoryTheme = match($product['product_type']) {
                    'frame' => 'bg-teal-50 text-teal-800 border-teal-200',
                    'lens' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                    default => 'bg-amber-50 text-amber-800 border-amber-200',
                };
            @endphp

            <div 
                class="product-card group" 
                data-name="{{ strtolower($product['name']) }}"
                data-type="{{ strtolower($product['product_type']) }}"
                data-category="{{ strtolower($product['category'] ?: $product['product_type']) }}"
                data-desc="{{ strtolower($product['description'] ?? '') }}"
                data-price="{{ $product['price'] }}"
                data-stock="{{ $product['stock'] }}"
                data-status="{{ $statusType }}"
                data-branch-stocks='@json($product['branch_stocks'])'
            >
                <div>
                    <!-- 1. Gambar Produk (Rasio Seragam 4:3) -->
                    <div class="product-image-container">
                        @if (!empty($product['image']))
                            <img
                                src="{{ $product['image'] }}"
                                alt="{{ $product['name'] }}"
                                loading="lazy"
                                decoding="async"
                            >
                        @else
                            <div class="flex flex-col items-center justify-center text-slate-300 py-8">
                                <i class="bi {{ $product['product_type'] === 'lens' ? 'bi-circle' : ($product['product_type'] === 'frame' ? 'bi-eyeglasses' : 'bi-box-seam') }} text-5xl"></i>
                                <span class="text-xs text-slate-400 mt-2 font-medium">Gambar katalog</span>
                            </div>
                        @endif

                        <!-- Floating Status Pill Badge on Image -->
                        <div class="absolute top-2.5 right-2.5">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold border backdrop-blur-sm shadow-sm {{ $badgeClass }}">
                                <span class="w-1.5 h-1.5 rounded-full {{ $dotClass }}"></span>
                                {{ $statusLabel }}
                            </span>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="p-4 sm:p-4.5 pb-0">
                        <!-- 2. Kategori Produk -->
                        <div>
                            <span class="inline-block text-[11px] font-bold uppercase tracking-wider px-2.5 py-0.5 rounded-md border {{ $categoryTheme }}">
                                {{ $product['category'] ?: ucfirst($product['product_type']) }}
                            </span>
                        </div>

                        <!-- 3. Nama Produk -->
                        <h3 class="font-bold text-slate-900 text-base leading-snug mt-2 line-clamp-1 group-hover:text-teal-700 transition" title="{{ $product['name'] }}">
                            {{ $product['name'] }}
                        </h3>

                        <!-- 4. Deskripsi Singkat (Maks. 2 baris) -->
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 line-clamp-2 leading-relaxed min-h-[2.5rem]">
                            {{ $product['description'] ?: 'Produk pilihan terstandar Optik Gumelar dengan jaminan kualitas terbaik.' }}
                        </p>

                        <!-- 5. Harga Produk -->
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-baseline justify-between">
                            <div>
                                <span class="text-[11px] font-medium text-slate-400 block leading-none mb-1">Harga Satuan</span>
                                <span class="font-bold text-slate-900 text-base sm:text-lg">
                                    Rp {{ number_format($product['price'], 0, ',', '.') }}
                                </span>
                            </div>
                            <span class="text-xs font-semibold text-slate-600">
                                Total: <strong class="text-slate-900">{{ $product['stock'] }}</strong> unit
                            </span>
                        </div>

                        <!-- 6. Ringkasan Stok & Rincian per Cabang (Accordion Buka-Tutup) -->
                        <details class="stock-accordion mt-3">
                            <summary class="flex items-center justify-between text-xs font-semibold text-slate-700">
                                <span class="flex items-center gap-1.5">
                                    <i class="bi bi-geo-alt-fill text-teal-700 text-xs"></i> 
                                    <span>Stok per Cabang</span>
                                </span>
                                <i class="bi bi-chevron-down stock-chevron text-[11px] text-slate-500"></i>
                            </summary>
                            <div class="p-2.5 pt-2 grid grid-cols-2 gap-1.5 text-[11px] border-t border-teal-100/60 bg-white/70 rounded-b-xl">
                                @foreach ($branches as $branch)
                                    @php
                                        $bStock = $product['branch_stocks'][$branch->id] ?? 0;
                                    @endphp
                                    <div class="flex items-center justify-between px-2 py-1 rounded bg-white border border-slate-100 shadow-2xs">
                                        <span class="text-slate-600 truncate mr-1" title="{{ $branch->name }}">
                                            {{ str_replace('Optik Gumelar ', '', $branch->name) }}:
                                        </span>
                                        <span class="font-bold {{ $bStock > 0 ? 'text-teal-700' : 'text-rose-600' }}">
                                            {{ $bStock }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </details>
                    </div>
                </div>

                <!-- 7. Tombol Aksi Sejajar di Bawah Card -->
                <div class="p-4 pt-3.5 mt-3 border-t border-slate-100 bg-slate-50/50 rounded-b-2xl">
                    @if($product['stock'] > 0)
                        <div class="grid grid-cols-2 gap-2">
                            <!-- Tombol Keranjang -->
                            <form action="{{ route('cart.add') }}" method="POST" class="ajax-cart-form w-full">
                                @csrf
                                <input type="hidden" name="product_type" value="{{ $product['product_type'] }}">
                                <input type="hidden" name="product_key" value="{{ $product['catalog_key'] }}">
                                <input type="hidden" name="quantity" value="1">
                                <button 
                                    type="submit" 
                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl border border-teal-700 bg-white px-2.5 py-2 text-xs font-bold text-teal-700 hover:bg-teal-50 transition shadow-2xs active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                                    title="Tambah ke Keranjang Belanja"
                                >
                                    <i class="bi bi-cart-plus text-sm"></i> 
                                    <span>Keranjang</span>
                                </button>
                            </form>

                            <!-- Tombol Beli Sekarang -->
                            <form action="{{ route('cart.buyNow') }}" method="POST" class="w-full">
                                @csrf
                                <input type="hidden" name="product_type" value="{{ $product['product_type'] }}">
                                <input type="hidden" name="product_key" value="{{ $product['catalog_key'] }}">
                                <input type="hidden" name="quantity" value="1">
                                <button 
                                    type="submit" 
                                    class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-teal-700 px-2.5 py-2 text-xs font-bold text-white hover:bg-teal-800 transition shadow-sm active:scale-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                                    title="Beli Produk Ini Sekarang"
                                >
                                    <i class="bi bi-bag-check text-sm"></i> 
                                    <span>Beli</span>
                                </button>
                            </form>
                        </div>
                    @else
                        <button 
                            type="button" 
                            disabled 
                            class="w-full py-2 px-3 text-xs font-bold text-rose-600 bg-rose-50 border border-rose-200 rounded-xl cursor-not-allowed opacity-80"
                        >
                            <i class="bi bi-x-circle me-1"></i> Stok Tidak Tersedia
                        </button>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full py-16 text-center bg-white rounded-2xl border border-dashed border-slate-200">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-3xl text-slate-400 mb-3">
                    <i class="bi bi-search"></i>
                </div>
                <h3 class="text-lg font-bold text-slate-800">Tidak ada produk ditemukan</h3>
                <p class="text-sm text-slate-500 mt-1">Coba gunakan kata kunci pencarian lain atau pilih kategori Semua Produk.</p>
                <a href="{{ route('products.index') }}" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-teal-700 hover:text-teal-800">
                    Reset Filter Pencarian <i class="bi bi-arrow-clockwise"></i>
                </a>
            </div>
        @endforelse
    </div>

    <!-- Client-Side Empty State (Shown when JS search/filter returns 0 results) -->
    <div id="no-filter-results" class="hidden col-span-full py-16 text-center bg-white rounded-2xl border border-dashed border-slate-200 my-6">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 text-3xl text-slate-400 mb-3">
            <i class="bi bi-funnel"></i>
        </div>
        <h3 class="text-lg font-bold text-slate-800">Tidak ada produk yang cocok dengan filter</h3>
        <p class="text-sm text-slate-500 mt-1 max-w-md mx-auto">Silakan sesuaikan pilihan cabang, status ketersediaan, atau kata kunci pencarian Anda.</p>
        <button type="button" id="reset-all-filters-btn" class="mt-4 inline-flex items-center gap-2 rounded-xl bg-teal-700 px-4 py-2 text-sm font-bold text-white hover:bg-teal-800 transition shadow-sm">
            <i class="bi bi-arrow-counterclockwise"></i> Reset Semua Filter
        </button>
    </div>

</div>

<!-- Client-Side Reactive Search, Filter, and Sorting Script -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('product-search-input');
    const searchClearBtn = document.getElementById('search-clear-btn');
    const branchFilter = document.getElementById('filter-branch');
    const availabilityFilter = document.getElementById('filter-availability');
    const sortSelect = document.getElementById('sort-products');
    const grid = document.getElementById('product-grid');
    const visibleCount = document.getElementById('visible-count');
    const noResultsBox = document.getElementById('no-filter-results');
    const resetAllBtn = document.getElementById('reset-all-filters-btn');

    if (!grid) return;

    const cards = Array.from(grid.querySelectorAll('.product-card'));

    function applyFiltersAndSort() {
        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        const selectedBranch = branchFilter ? branchFilter.value : 'all';
        const selectedAvailability = availabilityFilter ? availabilityFilter.value : 'all';
        const sortMode = sortSelect ? sortSelect.value : 'default';

        if (searchClearBtn) {
            searchClearBtn.classList.toggle('hidden', query === '');
        }

        let visibleCards = [];

        cards.forEach(card => {
            const name = card.getAttribute('data-name') || '';
            const category = card.getAttribute('data-category') || '';
            const desc = card.getAttribute('data-desc') || '';
            const status = card.getAttribute('data-status') || '';
            const stock = parseInt(card.getAttribute('data-stock') || '0', 10);
            
            let branchStocks = {};
            try {
                branchStocks = JSON.parse(card.getAttribute('data-branch-stocks') || '{}');
            } catch (e) {
                branchStocks = {};
            }

            // 1. Text Search matching
            let matchesSearch = true;
            if (query !== '') {
                matchesSearch = name.includes(query) || category.includes(query) || desc.includes(query);
            }

            // 2. Branch Filter matching
            let matchesBranch = true;
            if (selectedBranch !== 'all') {
                const branchQty = parseInt(branchStocks[selectedBranch] || '0', 10);
                matchesBranch = branchQty > 0;
            }

            // 3. Availability Filter matching
            let matchesAvailability = true;
            if (selectedAvailability === 'available') {
                matchesAvailability = stock > 0;
            } else if (selectedAvailability === 'low') {
                matchesAvailability = stock > 0 && stock <= 5;
            } else if (selectedAvailability === 'out') {
                matchesAvailability = stock === 0;
            }

            if (matchesSearch && matchesBranch && matchesAvailability) {
                card.style.display = '';
                visibleCards.push(card);
            } else {
                card.style.display = 'none';
            }
        });

        // 4. Sorting
        if (sortMode !== 'default') {
            visibleCards.sort((a, b) => {
                const priceA = parseFloat(a.getAttribute('data-price') || '0');
                const priceB = parseFloat(b.getAttribute('data-price') || '0');
                const nameA = a.getAttribute('data-name') || '';
                const nameB = b.getAttribute('data-name') || '';
                const stockA = parseInt(a.getAttribute('data-stock') || '0', 10);
                const stockB = parseInt(b.getAttribute('data-stock') || '0', 10);

                if (sortMode === 'price-asc') return priceA - priceB;
                if (sortMode === 'price-desc') return priceB - priceA;
                if (sortMode === 'name-asc') return nameA.localeCompare(nameB);
                if (sortMode === 'stock-desc') return stockB - stockA;
                return 0;
            });

            // Reorder in DOM
            visibleCards.forEach(card => grid.appendChild(card));
        }

        // Update counter & empty state
        if (visibleCount) {
            visibleCount.textContent = visibleCards.length;
        }

        if (noResultsBox) {
            if (visibleCards.length === 0 && cards.length > 0) {
                noResultsBox.classList.remove('hidden');
                grid.classList.add('hidden');
            } else {
                noResultsBox.classList.add('hidden');
                grid.classList.remove('hidden');
            }
        }
    }

    // Event listeners
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', function () {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(applyFiltersAndSort, 150);
        });
    }

    if (searchClearBtn) {
        searchClearBtn.addEventListener('click', function () {
            searchInput.value = '';
            applyFiltersAndSort();
            searchInput.focus();
        });
    }

    if (branchFilter) {
        branchFilter.addEventListener('change', applyFiltersAndSort);
    }

    if (availabilityFilter) {
        availabilityFilter.addEventListener('change', applyFiltersAndSort);
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', applyFiltersAndSort);
    }

    if (resetAllBtn) {
        resetAllBtn.addEventListener('click', function () {
            if (searchInput) searchInput.value = '';
            if (branchFilter) branchFilter.value = 'all';
            if (availabilityFilter) availabilityFilter.value = 'all';
            if (sortSelect) sortSelect.value = 'default';
            applyFiltersAndSort();
        });
    }

    // Initial run
    applyFiltersAndSort();
});
</script>
@endsection

 @extends('layouts.app')

@section('title', 'Kasir Pembelian Toko Offline')

@section('content')
<style>
    /* Styling Khusus Kasir POS - Kontras Tinggi & Profesional */
    .bg-teal-navy {
        background-color: #132f3d !important;
        color: #ffffff !important;
    }
    .bg-teal-800 {
        background-color: #132f3d !important;
        color: #ffffff !important;
    }
    .text-teal-800 {
        color: #0f766e !important;
    }
    .bg-teal-100 {
        background-color: #d1fae5 !important;
    }

    /* Tombol Utama Teal Solid (Tambah Tagihan, Submit, dll) */
    .btn-teal {
        background-color: #0f766e !important;
        border: 1.5px solid #0f766e !important;
        color: #ffffff !important;
        font-weight: 600 !important;
        transition: all 0.2s ease-in-out;
    }
    .btn-teal:hover:not(:disabled) {
        background-color: #115e59 !important;
        border-color: #115e59 !important;
        color: #ffffff !important;
        box-shadow: 0 4px 8px -1px rgba(15, 118, 110, 0.35);
        transform: translateY(-1px);
    }
    .btn-teal:active:not(:disabled) {
        background-color: #134e4a !important;
        border-color: #134e4a !important;
        transform: translateY(0);
    }
    .btn-teal:disabled, .btn-teal.disabled {
        background-color: #cbd5e1 !important;
        border-color: #94a3b8 !important;
        color: #64748b !important;
        cursor: not-allowed !important;
        opacity: 0.9 !important;
        box-shadow: none !important;
    }

    /* Tombol Outline Teal (Filter Kategori & Pilihan Radio Pembayaran) */
    .btn-outline-teal {
        background-color: #f8fafc !important;
        border: 1.5px solid #0f766e !important;
        color: #0f766e !important;
        font-weight: 600 !important;
        transition: all 0.2s ease-in-out;
    }
    .btn-outline-teal:hover {
        background-color: #e6f4f1 !important;
        border-color: #0f766e !important;
        color: #115e59 !important;
    }
    .btn-outline-teal.active,
    .btn-outline-teal:active,
    .btn-check:checked + .btn-outline-teal {
        background-color: #0f766e !important;
        border-color: #0f766e !important;
        color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(15, 118, 110, 0.35) !important;
    }

    /* Tombol Cepat Pecahan Uang Pas */
    .btn-quick-cash {
        background-color: #f1f5f9 !important;
        border: 1.5px solid #94a3b8 !important;
        color: #0f172a !important;
        font-weight: 700 !important;
        font-size: 12px !important;
        padding: 5px 12px !important;
        border-radius: 6px !important;
        cursor: pointer;
        transition: all 0.15s ease-in-out;
    }
    .btn-quick-cash:hover {
        background-color: #0f766e !important;
        border-color: #0f766e !important;
        color: #ffffff !important;
        box-shadow: 0 2px 4px rgba(15, 118, 110, 0.25);
    }
    .btn-quick-cash:active {
        background-color: #115e59 !important;
        color: #ffffff !important;
    }

    /* Tombol Kuantitas Keranjang Kasir [-] & [+] */
    .btn-cart-dec, .btn-cart-inc {
        background-color: #f1f5f9 !important;
        border: 1.5px solid #94a3b8 !important;
        color: #0f172a !important;
        font-weight: 800 !important;
        line-height: 1 !important;
        transition: all 0.15s ease-in-out;
    }
    .btn-cart-dec:hover, .btn-cart-inc:hover {
        background-color: #0f766e !important;
        border-color: #0f766e !important;
        color: #ffffff !important;
    }
    .btn-cart-del {
        background: transparent;
        border: none;
        padding: 4px 8px !important;
        border-radius: 6px;
        transition: background 0.15s;
    }
    .btn-cart-del:hover {
        background-color: #fee2e2 !important;
    }

    /* Hover effect kartu produk */
    .product-catalog-card {
        transition: transform 0.15s ease, box-shadow 0.15s ease;
        border-color: #e2e8f0;
    }
    .product-catalog-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 12px -2px rgba(0, 0, 0, 0.08);
        border-color: #0f766e;
    }
</style>

<div class="container-fluid px-2 px-md-3">
    <!-- Top Header Bar Kasir -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-teal-100 text-teal-800 fs-6 px-3 py-2 rounded-pill font-bold">
                    <i class="bi bi-shop-window me-1"></i> KASIR POS OFFLINE
                </span>
                <span class="badge bg-primary px-3 py-2 rounded-pill font-semibold">
                    <i class="bi bi-geo-alt-fill me-1"></i> Cabang: {{ $activeBranch->name }}
                </span>
            </div>
            <h3 class="fw-bold text-dark mt-2 mb-1">Layani Pembelian Pelanggan Toko</h3>
            <p class="text-muted small mb-0">Catat transaksi penjualan langsung di toko, pilih produk fisik dari stok cabang, dan cetak faktur belanja.</p>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if(Auth::user()->role === 'ADMIN')
                <form action="{{ route('cashier.index') }}" method="GET" class="d-flex align-items-center gap-2 m-0 bg-light p-2 rounded-3 border">
                    <label class="small fw-bold text-muted text-nowrap mb-0"><i class="bi bi-shop me-1"></i>Ganti Cabang Kasir:</label>
                    <select name="branch_id" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ $activeBranch->id == $b->id ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
            <a href="{{ route('orders.index') }}" class="btn btn-outline-dark btn-sm fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> Riwayat Transaksi
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- ==================== KOLOM KIRI: KATALOG & PEMILIH PRODUK ==================== -->
        <div class="col-lg-7">
            <div class="card shadow-sm border-0 rounded-3 mb-4">
                <div class="card-body p-3 p-md-4">
                    <!-- Filter Kategori & Pencarian Produk -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                        <div class="btn-group btn-group-sm" role="group" id="categoryFilterGroup">
                            <button type="button" class="btn btn-outline-teal active fw-semibold" data-category="all">Semua Produk</button>
                            <button type="button" class="btn btn-outline-teal fw-semibold" data-category="frame">Frame Kacamata</button>
                            <button type="button" class="btn btn-outline-teal fw-semibold" data-category="lens">Lensa</button>
                            <button type="button" class="btn btn-outline-teal fw-semibold" data-category="accessory">Aksesoris</button>
                        </div>

                        <div class="input-group input-group-sm" style="max-width: 280px;">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                            <input type="text" id="productSearchInput" class="form-control border-start-0" placeholder="Ketik nama produk...">
                        </div>
                    </div>

                    <!-- Grid Produk Cabang -->
                    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-3 g-3" id="productListContainer" style="max-height: 680px; overflow-y: auto;">
                        @forelse($products as $prod)
                            <div class="col product-card-item" data-category="{{ $prod['type'] }}" data-name="{{ strtolower($prod['name']) }}">
                                <div class="card product-catalog-card h-100 border rounded-3 p-2 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="position-relative mb-2 bg-light rounded-2 overflow-hidden text-center" style="height: 110px;">
                                            @if($prod['image'])
                                                <img src="{{ $prod['image'] }}" alt="{{ $prod['name'] }}" class="w-100 h-100 object-fit-cover">
                                            @else
                                                <div class="w-100 h-100 d-flex align-items-center justify-content-center text-muted">
                                                    <i class="bi bi-image fs-3"></i>
                                                </div>
                                            @endif
                                            <span class="position-absolute top-2 start-2 badge bg-dark bg-opacity-75 text-white" style="font-size: 10px;">
                                                {{ ucfirst($prod['type']) }}
                                            </span>
                                        </div>

                                        <h6 class="fw-bold text-dark mb-1 text-truncate" title="{{ $prod['name'] }}">{{ $prod['name'] }}</h6>
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <span class="text-teal-800 fw-bold small">Rp {{ number_format($prod['price'], 0, ',', '.') }}</span>
                                            @if($prod['stock'] > 0)
                                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size: 11px;">
                                                    Stok: <strong>{{ $prod['stock'] }}</strong>
                                                </span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle" style="font-size: 11px;">
                                                    Habis di Cabang Ini
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <button type="button" 
                                        class="btn btn-sm w-100 fw-semibold {{ $prod['stock'] > 0 ? 'btn-teal text-white btn-add-to-cart' : 'btn-secondary disabled' }}"
                                        data-id="{{ $prod['id'] }}"
                                        data-type="{{ $prod['type'] }}"
                                        data-name="{{ $prod['name'] }}"
                                        data-price="{{ $prod['price'] }}"
                                        data-stock="{{ $prod['stock'] }}"
                                        {{ $prod['stock'] <= 0 ? 'disabled' : '' }}>
                                        <i class="bi bi-plus-lg me-1"></i> Tambah Tagihan
                                    </button>
                                </div>
                            </div>
                        @empty
                            <div class="col-12 py-5 text-center text-muted">
                                <i class="bi bi-box-seam fs-1 d-block mb-2 text-secondary"></i>
                                Belum ada data produk tersedia di cabang ini.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== KOLOM KANAN: DATA PEMBELI & TAGIHAN KASIR ==================== -->
        <div class="col-lg-5">
            <form action="{{ route('cashier.checkout') }}" method="POST" id="cashierCheckoutForm">
                @csrf
                <input type="hidden" name="branch_id" value="{{ $activeBranch->id }}">

                <!-- Card 1: Data Pembeli Walk-in -->
                <div class="card shadow-sm border-0 rounded-3 mb-3">
                    <div class="card-header bg-teal-800 text-white py-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small"><i class="bi bi-person-fill me-1"></i> 1. Identitas Pembeli (Walk-in)</span>
                        <span class="badge bg-light text-teal-800" style="font-size: 10px;">Kasir: {{ Auth::user()->name }}</span>
                    </div>
                    <div class="card-body p-3">
                        <!-- Opsi Pilih Member Terdaftar (Opsional) -->
                        <div class="mb-2">
                            <label class="form-label small fw-bold text-muted mb-1">Cari Akun Pelanggan (Jika sudah member):</label>
                            <select id="selectRegisteredCustomer" class="form-select form-select-sm">
                                <option value="">-- Tamu Walk-in Baru (Ketik manual di bawah) --</option>
                                @foreach($registeredCustomers as $cust)
                                    <option value="{{ $cust->id }}" 
                                        data-name="{{ $cust->name }}" 
                                        data-phone="{{ $cust->phone }}" 
                                        data-address="{{ $cust->address }}">
                                        {{ $cust->name }} ({{ $cust->phone ?: $cust->email }})
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="user_id" id="inputUserId" value="">
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-md-7">
                                <label class="form-label small fw-bold text-dark mb-1">Nama Pembeli <span class="text-danger">*</span></label>
                                <input type="text" name="customer_name" id="inputCustomerName" class="form-control form-control-sm" placeholder="Contoh: Bpk. Budi Santoso" required>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold text-dark mb-1">No. WhatsApp / HP</label>
                                <input type="text" name="customer_phone" id="inputCustomerPhone" class="form-control form-control-sm" placeholder="08xxxxxxxxxx">
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-bold text-dark mb-1">Alamat Domisili (Opsional)</label>
                            <input type="text" name="customer_address" id="inputCustomerAddress" class="form-control form-control-sm" placeholder="Contoh: Jl. Raya Cinunuk No. 12">
                        </div>

                        <!-- Accordion Resep Kacamata Optik (Opsional) -->
                        <div class="accordion accordion-flush mt-2 border rounded-2" id="accordionPrescription">
                            <div class="accordion-item">
                                <h2 class="accordion-header">
                                    <button class="accordion-button collapsed py-2 px-3 text-secondary small fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePrescription">
                                        <i class="bi bi-eyeglasses me-2 text-primary"></i> + Tambah Data Resep Kacamata (Opsional)
                                    </button>
                                </h2>
                                <div id="collapsePrescription" class="accordion-collapse collapse" data-bs-parent="#accordionPrescription">
                                    <div class="accordion-body p-2 bg-light">
                                        <div class="table-responsive">
                                            <table class="table table-sm table-bordered text-center mb-0 bg-white" style="font-size: 11px;">
                                                <thead class="table-light">
                                                    <tr>
                                                        <th>Mata</th>
                                                        <th>SPH (Minus/Plus)</th>
                                                        <th>CYL (Silinder)</th>
                                                        <th>AX (Axis)</th>
                                                        <th>PD</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr>
                                                        <th class="text-primary">OD (Kanan)</th>
                                                        <td><input type="text" name="prescription[od][sph]" class="form-control form-control-sm text-center p-1" placeholder="-1.50"></td>
                                                        <td><input type="text" name="prescription[od][cyl]" class="form-control form-control-sm text-center p-1" placeholder="-0.50"></td>
                                                        <td><input type="text" name="prescription[od][ax]" class="form-control form-control-sm text-center p-1" placeholder="180"></td>
                                                        <td><input type="text" name="prescription[od][pd]" class="form-control form-control-sm text-center p-1" placeholder="62"></td>
                                                    </tr>
                                                    <tr>
                                                        <th class="text-primary">OS (Kiri)</th>
                                                        <td><input type="text" name="prescription[os][sph]" class="form-control form-control-sm text-center p-1" placeholder="-1.75"></td>
                                                        <td><input type="text" name="prescription[os][cyl]" class="form-control form-control-sm text-center p-1" placeholder="-0.25"></td>
                                                        <td><input type="text" name="prescription[os][ax]" class="form-control form-control-sm text-center p-1" placeholder="175"></td>
                                                        <td><input type="text" name="prescription[os][pd]" class="form-control form-control-sm text-center p-1" placeholder="62"></td>
                                                    </tr>
                                                    <tr>
                                                        <th class="text-secondary">ADD</th>
                                                        <td colspan="4"><input type="text" name="prescription[add]" class="form-control form-control-sm text-center p-1" placeholder="+1.25"></td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card 2: Keranjang Tagihan Kasir -->
                <div class="card shadow-sm border-0 rounded-3 mb-3">
                    <div class="card-header bg-teal-800 text-white py-2 px-3 d-flex justify-content-between align-items-center">
                        <span class="fw-bold small"><i class="bi bi-cart3 me-1"></i> 2. Rincian Tagihan Belanja</span>
                        <span class="badge bg-warning text-dark font-bold" id="badgeCartCount">0 Item</span>
                    </div>
                    <div class="card-body p-3">
                        <div class="table-responsive" style="max-height: 260px; overflow-y: auto;">
                            <table class="table table-sm align-middle mb-0" id="cartTable">
                                <thead class="table-light">
                                    <tr style="font-size: 11px;">
                                        <th>Produk</th>
                                        <th width="30%" class="text-center">Qty</th>
                                        <th class="text-end">Subtotal</th>
                                        <th width="5%"></th>
                                    </tr>
                                </thead>
                                <tbody id="cartTableBody">
                                    <tr id="emptyCartRow">
                                        <td colspan="4" class="text-center py-4 text-muted small">
                                            <i class="bi bi-cart-x fs-2 d-block mb-1 text-secondary"></i>
                                            Keranjang masih kosong. Klik tombol <strong>+ Tambah</strong> pada produk di sebelah kiri.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Card 3: Pembayaran & Selesai -->
                <div class="card shadow-sm border-0 rounded-3">
                    <div class="card-header bg-teal-800 text-white py-2 px-3">
                        <span class="fw-bold small"><i class="bi bi-cash-coin me-1"></i> 3. Metode Pembayaran & Total</span>
                    </div>
                    <div class="card-body p-3 bg-light">
                        <!-- Total Display -->
                        <div class="d-flex justify-content-between align-items-center p-3 mb-3 rounded-3 bg-white border shadow-xs">
                            <span class="fw-bold text-dark">TOTAL TAGIHAN:</span>
                            <span class="fs-4 fw-extrabold text-teal-800" id="textGrandTotal">Rp 0</span>
                        </div>

                        <!-- Pilihan Metode Pembayaran -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-dark mb-1">Metode Pembayaran</label>
                            <div class="d-grid gap-2 d-sm-flex" role="group">
                                <input type="radio" class="btn-check" name="payment_method" id="pay_tunai" value="tunai" checked autocomplete="off">
                                <label class="btn btn-outline-teal btn-sm flex-fill fw-bold" for="pay_tunai">
                                    <i class="bi bi-cash-stack me-1"></i> Tunai (Cash)
                                </label>

                                <input type="radio" class="btn-check" name="payment_method" id="pay_qris" value="qris" autocomplete="off">
                                <label class="btn btn-outline-teal btn-sm flex-fill fw-bold" for="pay_qris">
                                    <i class="bi bi-qr-code-scan me-1"></i> QRIS
                                </label>

                                <input type="radio" class="btn-check" name="payment_method" id="pay_transfer" value="transfer" autocomplete="off">
                                <label class="btn btn-outline-teal btn-sm flex-fill fw-bold" for="pay_transfer">
                                    <i class="bi bi-bank me-1"></i> Transfer Bank
                                </label>
                            </div>
                        </div>

                        <!-- Blok Kalkulator Tunai (Hanya Tampil Jika Tunai) -->
                        <div id="cashCalculationBox" class="p-3 mb-3 rounded-2 border bg-white">
                            <div class="mb-2">
                                <label class="form-label small fw-bold text-dark mb-1">Uang Diterima dari Pembeli (Rp)</label>
                                <input type="number" name="cash_received" id="inputCashReceived" class="form-control form-control-sm text-end fw-bold" placeholder="0" min="0">
                            </div>
                            <div class="d-flex gap-1 mb-2 flex-wrap">
                                <button type="button" class="btn btn-quick-cash" data-mode="exact">Uang Pas</button>
                                <button type="button" class="btn btn-quick-cash" data-value="50000">50.000</button>
                                <button type="button" class="btn btn-quick-cash" data-value="100000">100.000</button>
                                <button type="button" class="btn btn-quick-cash" data-value="200000">200.000</button>
                                <button type="button" class="btn btn-quick-cash" data-value="500000">500.000</button>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="small text-muted fw-bold">Kembalian:</span>
                                <span class="fw-bold text-success" id="textCashChange">Rp 0</span>
                            </div>
                        </div>

                        <!-- Catatan Transaksi -->
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-muted mb-1">Catatan Tambahan (Opsional)</label>
                            <input type="text" name="notes" class="form-control form-control-sm" placeholder="Contoh: Lunas tunai, bonus lap kacamata">
                        </div>

                        <!-- Tombol Submit Checkout Kasir -->
                        <button type="submit" id="btnSubmitCashier" class="btn btn-teal text-white w-100 py-2 fw-bold shadow-sm rounded-pill" disabled>
                            <i class="bi bi-printer-fill me-1"></i> Selesaikan Transaksi & Cetak Struk
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // State Keranjang Kasir
    const cart = new Map();
    let grandTotal = 0;

    // 1. Filter Kategori Produk di Kolom Kiri
    $('#categoryFilterGroup button').on('click', function () {
        $('#categoryFilterGroup button').removeClass('active');
        $(this).addClass('active');

        const cat = $(this).data('category');
        applyProductFilters(cat, $('#productSearchInput').val());
    });

    $('#productSearchInput').on('input', function () {
        const cat = $('#categoryFilterGroup button.active').data('category');
        applyProductFilters(cat, $(this).val());
    });

    function applyProductFilters(category, searchQuery) {
        const query = searchQuery.trim().toLowerCase();
        $('.product-card-item').each(function () {
            const itemCat = $(this).data('category');
            const itemName = $(this).data('name');

            const matchCat = (category === 'all' || itemCat === category);
            const matchQuery = (query === '' || itemName.includes(query));

            if (matchCat && matchQuery) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    }

    // 2. Tambah Produk ke Keranjang
    $(document).on('click', '.btn-add-to-cart', function () {
        const id = $(this).data('id');
        const type = $(this).data('type');
        const name = $(this).data('name');
        const price = parseFloat($(this).data('price')) || 0;
        const maxStock = parseInt($(this).data('stock')) || 0;

        const key = `${type}_${id}`;

        if (cart.has(key)) {
            const existing = cart.get(key);
            if (existing.qty < maxStock) {
                existing.qty += 1;
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Batas Stok Tercapai',
                    text: `Maksimal stok tersedia di cabang ini adalah ${maxStock} unit.`,
                    timer: 2000,
                    showConfirmButton: false,
                });
            }
        } else {
            if (maxStock > 0) {
                cart.set(key, {
                    id: id,
                    type: type,
                    name: name,
                    price: price,
                    qty: 1,
                    maxStock: maxStock
                });
            }
        }

        renderCart();
    });

    // 3. Render Keranjang Kasir
    function renderCart() {
        const tbody = $('#cartTableBody');
        tbody.empty();
        grandTotal = 0;
        let totalItemsCount = 0;

        if (cart.size === 0) {
            tbody.append(`
                <tr id="emptyCartRow">
                    <td colspan="4" class="text-center py-4 text-muted small">
                        <i class="bi bi-cart-x fs-2 d-block mb-1 text-secondary"></i>
                        Keranjang masih kosong. Klik tombol <strong>+ Tambah</strong> pada produk di sebelah kiri.
                    </td>
                </tr>
            `);
            $('#btnSubmitCashier').prop('disabled', true);
        } else {
            let index = 0;
            cart.forEach((item, key) => {
                const subtotal = item.price * item.qty;
                grandTotal += subtotal;
                totalItemsCount += item.qty;

                tbody.append(`
                    <tr>
                        <td>
                            <strong class="d-block text-dark small text-truncate" style="max-width: 140px;" title="${item.name}">${item.name}</strong>
                            <small class="text-muted">@ Rp ${formatRupiah(item.price)}</small>
                            <input type="hidden" name="items[${index}][product_type]" value="${item.type}">
                            <input type="hidden" name="items[${index}][product_id]" value="${item.id}">
                            <input type="hidden" name="items[${index}][quantity]" value="${item.qty}">
                        </td>
                        <td class="text-center">
                            <div class="input-group input-group-sm justify-content-center" style="width: 85px; margin: 0 auto;">
                                <button type="button" class="btn btn-cart-dec px-2" data-key="${key}">-</button>
                                <span class="input-group-text bg-white px-2 fw-bold text-dark border-secondary-subtle">${item.qty}</span>
                                <button type="button" class="btn btn-cart-inc px-2" data-key="${key}">+</button>
                            </div>
                        </td>
                        <td class="text-end fw-bold text-teal-800 small text-nowrap">
                            Rp ${formatRupiah(subtotal)}
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-cart-del text-danger p-0" data-key="${key}" title="Hapus">
                                <i class="bi bi-trash fs-6"></i>
                            </button>
                        </td>
                    </tr>
                `);
                index++;
            });

            $('#btnSubmitCashier').prop('disabled', false);
        }

        $('#badgeCartCount').text(`${totalItemsCount} Item`);
        $('#textGrandTotal').text(`Rp ${formatRupiah(grandTotal)}`);
        updateCashChange();
    }

    // 4. Kurangi, Tambah, dan Hapus Item di Keranjang
    $(document).on('click', '.btn-cart-dec', function () {
        const key = $(this).data('key');
        if (cart.has(key)) {
            const item = cart.get(key);
            if (item.qty > 1) {
                item.qty -= 1;
            } else {
                cart.delete(key);
            }
            renderCart();
        }
    });

    $(document).on('click', '.btn-cart-inc', function () {
        const key = $(this).data('key');
        if (cart.has(key)) {
            const item = cart.get(key);
            if (item.qty < item.maxStock) {
                item.qty += 1;
                renderCart();
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Batas Stok',
                    text: `Maksimal stok produk ini di cabang adalah ${item.maxStock} unit.`,
                    timer: 2000,
                    showConfirmButton: false,
                });
            }
        }
    });

    $(document).on('click', '.btn-cart-del', function () {
        const key = $(this).data('key');
        cart.delete(key);
        renderCart();
    });

    // 5. Kalkulator Pembayaran Tunai & Kembalian
    $('input[name="payment_method"]').on('change', function () {
        if ($(this).val() === 'tunai') {
            $('#cashCalculationBox').slideDown();
        } else {
            $('#cashCalculationBox').slideUp();
        }
    });

    $('#inputCashReceived').on('input', function () {
        updateCashChange();
    });

    $('.btn-quick-cash').on('click', function () {
        const mode = $(this).data('mode');
        if (mode === 'exact') {
            $('#inputCashReceived').val(grandTotal);
        } else {
            const val = parseFloat($(this).data('value')) || 0;
            $('#inputCashReceived').val(val);
        }
        updateCashChange();
    });

    function updateCashChange() {
        const received = parseFloat($('#inputCashReceived').val()) || 0;
        const change = received - grandTotal;

        if (change >= 0) {
            $('#textCashChange').removeClass('text-danger').addClass('text-success').text(`Rp ${formatRupiah(change)}`);
        } else {
            $('#textCashChange').removeClass('text-success').addClass('text-danger').text(`Kurang: Rp ${formatRupiah(Math.abs(change))}`);
        }
    }

    // 6. Autocomplete Data Pelanggan Terdaftar
    $('#selectRegisteredCustomer').on('change', function () {
        const selected = $(this).find('option:selected');
        const id = selected.val();
        if (id) {
            $('#inputUserId').val(id);
            $('#inputCustomerName').val(selected.data('name'));
            $('#inputCustomerPhone').val(selected.data('phone') || '');
            $('#inputCustomerAddress').val(selected.data('address') || '');
        } else {
            $('#inputUserId').val('');
            $('#inputCustomerName').val('');
            $('#inputCustomerPhone').val('');
            $('#inputCustomerAddress').val('');
        }
    });

    // Format Number Helper
    function formatRupiah(num) {
        return new Intl.NumberFormat('id-ID').format(num);
    }

    // Validasi Sebelum Submit Checkout
    $('#cashierCheckoutForm').on('submit', function (e) {
        if (cart.size === 0) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Keranjang Kosong',
                text: 'Silakan pilih setidaknya 1 produk sebelum menyelesaikan transaksi kasir.',
            });
            return false;
        }

        const method = $('input[name="payment_method"]:checked').val();
        if (method === 'tunai') {
            const received = parseFloat($('#inputCashReceived').val()) || 0;
            if (received < grandTotal) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Uang Diterima Kurang',
                    text: `Total tagihan Rp ${formatRupiah(grandTotal)}, sedangkan uang yang diterima baru Rp ${formatRupiah(received)}.`,
                });
                return false;
            }
        }

        $('#btnSubmitCashier').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan Transaksi...');
    });
</script>
@endpush
@endsection


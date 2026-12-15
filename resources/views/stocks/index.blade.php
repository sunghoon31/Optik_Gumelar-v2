@extends('layouts.app')

@section('title', 'Manajemen Stok & Mutasi Cabang')

@section('content')
<div class="container-fluid px-2 px-md-4">
    <!-- Header Page -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h4 class="fw-bold text-dark mb-1">
                <i class="bi bi-boxes me-2 text-primary"></i>Manajemen Stok & Mutasi Cabang
            </h4>
            <p class="text-muted small mb-0">Kelola kuantitas persediaan produk, catat riwayat mutasi masuk/keluar, dan unduh laporan Excel.</p>
        </div>

        <!-- Tombol Export Excel -->
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('stocks.export', ['branch_id' => $activeBranch->id, 'mode' => 'stocks', 'type' => $selectedType, 'q' => $search]) }}" class="btn btn-outline-success btn-sm fw-bold shadow-sm" title="Unduh data stok dalam format Microsoft Excel (.xlsx) rapi">
                <i class="bi bi-file-earmark-excel me-1 text-success"></i> Export Stok (.xlsx)
            </a>
            <a href="{{ route('stocks.export', ['branch_id' => $activeBranch->id, 'mode' => 'mutations', 'type' => $selectedType, 'q' => $search]) }}" class="btn btn-outline-primary btn-sm fw-bold shadow-sm" title="Unduh riwayat mutasi masuk/keluar dalam format Microsoft Excel (.xlsx) rapi">
                <i class="bi bi-clock-history me-1 text-primary"></i> Export Mutasi (.xlsx)
            </a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Pemilihan Cabang (Khusus Admin, Karyawan terkunci di cabangnya) -->
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body p-3">
            <div class="row align-items-center g-3">
                <div class="col-md-6">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary p-2 fs-6"><i class="bi bi-geo-alt-fill"></i></span>
                        <div>
                            <span class="text-muted small d-block">Cabang Terpilih</span>
                            <span class="fw-bold text-dark fs-5">{{ $activeBranch->name }}</span>
                            <small class="text-muted d-block">{{ $activeBranch->address }}</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 text-md-end">
                    @if(Auth::user()->role === 'ADMIN')
                        <form action="{{ route('stocks.index') }}" method="GET" class="d-inline-flex align-items-center gap-2">
                            <label for="branch_select" class="small fw-bold text-muted text-nowrap">Ganti Cabang:</label>
                            <select name="branch_id" id="branch_select" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" {{ $activeBranch->id == $b->id ? 'selected' : '' }}>
                                        {{ $b->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @else
                        <span class="badge bg-secondary">Cabang Tempat Kerja Anda</span>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Nav Tabs: Daftar Stok Cabang vs Riwayat Mutasi -->
    <ul class="nav nav-pills mb-3" id="stockTab" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active fw-bold" id="stok-tab" data-bs-toggle="tab" data-bs-target="#stok-content" type="button" role="tab">
                <i class="bi bi-grid-3x3-gap me-1"></i> Stok Produk Cabang ({{ count($items) }})
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link fw-bold" id="mutasi-tab" data-bs-toggle="tab" data-bs-target="#mutasi-content" type="button" role="tab">
                <i class="bi bi-arrow-left-right me-1"></i> Riwayat Mutasi Masuk & Keluar ({{ count($logs) }})
            </button>
        </li>
    </ul>

    <div class="tab-content" id="stockTabContent">
        <!-- TAB 1: DAFTAR STOK CABANG -->
        <div class="tab-pane fade show active" id="stok-content" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-3">
                    <!-- Filter Kategori & Search -->
                    <form action="{{ route('stocks.index') }}" method="GET" class="row g-2 mb-3 align-items-center">
                        <input type="hidden" name="branch_id" value="{{ $activeBranch->id }}">
                        <div class="col-sm-4 col-md-3">
                            <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="all" {{ $selectedType === 'all' ? 'selected' : '' }}>Semua Tipe Produk</option>
                                <option value="frame" {{ $selectedType === 'frame' ? 'selected' : '' }}>Frame Kacamata</option>
                                <option value="lens" {{ $selectedType === 'lens' ? 'selected' : '' }}>Lensa</option>
                                <option value="accessory" {{ $selectedType === 'accessory' ? 'selected' : '' }}>Aksesoris</option>
                            </select>
                        </div>
                        <div class="col-sm-8 col-md-4">
                            <div class="input-group input-group-sm">
                                <input type="text" name="q" value="{{ $search }}" class="form-control" placeholder="Cari nama atau kategori produk...">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
                                @if($search)
                                    <a href="{{ route('stocks.index', ['branch_id' => $activeBranch->id, 'type' => $selectedType]) }}" class="btn btn-outline-secondary">Reset</a>
                                @endif
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Kategori</th>
                                    <th>Nama Produk</th>
                                    <th>Harga Satuan</th>
                                    <th class="text-center">Stok di {{ str_replace('Optik Gumelar ', '', $activeBranch->name) }}</th>
                                    <th class="text-center">Total 4 Cabang</th>
                                    <th class="text-center">Aksi Mutasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($items as $item)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                {{ $item['category'] }}
                                            </span>
                                        </td>
                                        <td class="fw-bold text-dark">{{ $item['product_name'] }}</td>
                                        <td>Rp {{ number_format($item['price'], 0, ',', '.') }}</td>
                                        <td class="text-center">
                                            <span class="badge fs-6 {{ $item['stock'] > 0 ? 'bg-success' : 'bg-danger' }}">
                                                {{ $item['stock'] }} unit
                                            </span>
                                        </td>
                                        <td class="text-center text-muted fw-semibold">
                                            {{ $item['total_all_branches'] }} unit
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#updateStockModal"
                                                data-branch-id="{{ $activeBranch->id }}"
                                                data-product-type="{{ $item['product_type'] }}"
                                                data-product-id="{{ $item['product_id'] }}"
                                                data-product-name="{{ $item['product_name'] }}"
                                                data-current-stock="{{ $item['stock'] }}">
                                                <i class="bi bi-pencil-square me-1"></i>Perbarui Stok
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">Tidak ada data produk yang sesuai.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: RIWAYAT MUTASI STOK -->
        <div class="tab-pane fade" id="mutasi-content" role="tabpanel">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-3">
                    <p class="small text-muted mb-3"><i class="bi bi-info-circle me-1"></i>Mencatat otomatis setiap perubahan stok: siapa yang mengubah, kapan, jenis mutasi, dan jumlahnya.</p>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Waktu</th>
                                    <th>Oleh Siapa</th>
                                    <th>Tipe Mutasi</th>
                                    <th>Produk</th>
                                    <th>Jumlah</th>
                                    <th>Perubahan Stok</th>
                                    <th>Catatan / Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                    <tr>
                                        <td>
                                            <span class="d-block fw-semibold text-dark">{{ $log->created_at->format('d/m/Y') }}</span>
                                            <small class="text-muted">{{ $log->created_at->format('H:i:s') }} WIB</small>
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark">{{ $log->user?->name ?? 'Sistem' }}</span>
                                            <small class="text-muted d-block">{{ $log->user?->role ?? '-' }}</small>
                                        </td>
                                        <td>
                                            @if($log->type === 'IN')
                                                <span class="badge bg-success"><i class="bi bi-arrow-down-left me-1"></i>MASUK (IN)</span>
                                            @elseif($log->type === 'OUT')
                                                <span class="badge bg-danger"><i class="bi bi-arrow-up-right me-1"></i>KELUAR (OUT)</span>
                                            @else
                                                <span class="badge bg-warning text-dark"><i class="bi bi-sliders me-1"></i>PENYESUAIAN</span>
                                            @endif
                                        </td>
                                        <td>
                                            <span class="fw-bold text-dark">{{ $log->product_name }}</span>
                                            <small class="text-muted d-block">{{ ucfirst($log->product_type) }}</small>
                                        </td>
                                        <td>
                                            <span class="fw-bold fs-6 {{ $log->type === 'IN' ? 'text-success' : ($log->type === 'OUT' ? 'text-danger' : 'text-primary') }}">
                                                {{ $log->type === 'IN' ? '+' : ($log->type === 'OUT' ? '-' : '') }}{{ $log->quantity }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="text-muted">{{ $log->stock_before }}</span>
                                            <i class="bi bi-arrow-right mx-1 text-secondary"></i>
                                            <span class="fw-bold text-dark">{{ $log->stock_after }}</span>
                                        </td>
                                        <td>
                                            <small class="text-dark">{{ $log->notes ?: '-' }}</small>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-4 text-muted">Belum ada riwayat mutasi pada cabang ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Update / Mutasi Stok -->
<div class="modal fade" id="updateStockModal" tabindex="-1" aria-labelledby="updateStockModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" method="POST" action="{{ route('stocks.update') }}">
            @csrf
            <input type="hidden" name="branch_id" id="modal-stock-branch-id">
            <input type="hidden" name="product_type" id="modal-stock-product-type">
            <input type="hidden" name="product_id" id="modal-stock-product-id">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="updateStockModalLabel"><i class="bi bi-boxes me-2"></i>Pembaruan Stok Produk</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <span class="text-muted small">Nama Produk:</span>
                    <h5 class="fw-bold text-dark" id="modal-stock-product-name">-</h5>
                    <span class="badge bg-light text-dark border">Stok Saat Ini di Cabang Ini: <strong id="modal-stock-current">0</strong> unit</span>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Jenis Tindakan Mutasi</label>
                    <select name="action_type" id="modal-action-type" class="form-select" required>
                        <option value="IN">Stok Masuk (+) - Restock dari Supplier / Gudang</option>
                        <option value="OUT">Stok Keluar (-) - Retur / Rusak / Penjualan Manual</option>
                        <option value="ADJUSTMENT">Koreksi Stok Fisik (=) - Setel Jumlah Persis</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="modal-quantity" class="form-label fw-semibold">Jumlah (Kuantitas)</label>
                    <input type="number" name="quantity" id="modal-quantity" min="1" value="1" class="form-control" required>
                    <small class="text-muted" id="qty-helper">Masukkan jumlah unit yang masuk.</small>
                </div>

                <div class="mb-3">
                    <label for="modal-notes" class="form-label fw-semibold">Catatan / Keterangan</label>
                    <input type="text" name="notes" id="modal-notes" class="form-control" placeholder="Contoh: Penerimaan barang batch nov, opname fisik, dsb." maxlength="255">
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-bold px-4">Simpan Pembaruan</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    const updateStockModal = document.getElementById('updateStockModal');
    if (updateStockModal) {
        updateStockModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) return;

            document.getElementById('modal-stock-branch-id').value = button.dataset.branchId;
            document.getElementById('modal-stock-product-type').value = button.dataset.productType;
            document.getElementById('modal-stock-product-id').value = button.dataset.productId;
            document.getElementById('modal-stock-product-name').textContent = button.dataset.productName;
            document.getElementById('modal-stock-current').textContent = button.dataset.currentStock;
            document.getElementById('modal-quantity').value = 1;
        });

        document.getElementById('modal-action-type').addEventListener('change', function() {
            const helper = document.getElementById('qty-helper');
            if (this.value === 'IN') {
                helper.textContent = 'Masukkan jumlah unit yang masuk (stok bertambah).';
            } else if (this.value === 'OUT') {
                helper.textContent = 'Masukkan jumlah unit yang keluar (stok berkurang).';
            } else {
                helper.textContent = 'Masukkan angka stok akhir hasil opname (stok disetel ke angka ini).';
            }
        });
    }
</script>
@endpush
@endsection


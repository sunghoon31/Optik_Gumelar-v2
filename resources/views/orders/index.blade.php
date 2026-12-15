@extends('layouts.app')

@section('title', 'Data Pesanan & Transaksi')

@section('content')
@php
    $userRole = strtoupper((string) (Auth::user()->role ?? 'PELANGGAN'));
@endphp
<div class="container-fluid px-2 px-md-4 safe-floating-cart-padding">
    <div class="row justify-content-center">
        <div class="col-lg-12">
            <div class="card shadow-sm border-0 mb-4 rounded-3">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
                    <div>
                        <h5 class="mb-0 fw-bold"><i class="bi bi-receipt me-2"></i>Data Pesanan & Transaksi</h5>
                        @if($userRole === 'KARYAWAN')
                            <small class="badge bg-light text-primary mt-1">
                                <i class="bi bi-geo-alt-fill me-1"></i>Cabang Bertugas: {{ Auth::user()->branch?->name ?? 'Semua Cabang' }}
                            </small>
                        @endif
                    </div>
                    <div class="d-flex gap-2">
                        @if(in_array($userRole, ['ADMIN', 'KARYAWAN'], true))
                            <a href="{{ route('cashier.index') }}" class="btn btn-warning text-dark btn-sm fw-bold px-3 shadow-sm rounded-pill">
                                <i class="bi bi-shop-window me-1"></i> Layani Pembelian (Kasir)
                            </a>
                        @endif
                        @if($userRole === 'PELANGGAN')
                            <a href="{{ route('products.index') }}" class="btn btn-light btn-sm text-teal-700 fw-bold px-3 shadow-sm rounded-pill">
                                <i class="bi bi-bag-plus me-1"></i> Belanja Produk
                            </a>
                        @endif
                    </div>
                </div>

                <div class="card-body">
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
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    <!-- Filter & Pencarian Pesanan -->
                    <form method="GET" action="{{ route('orders.index') }}" class="row g-2 mb-4 p-3 bg-light rounded-3 border">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                <input type="text" name="q" value="{{ request('q') }}" class="form-control border-start-0" placeholder="Cari Kode TRX / Pelanggan / Produk...">
                            </div>
                        </div>

                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="">-- Semua Status --</option>
                                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>PENDING (Menunggu)</option>
                                <option value="selesai" {{ request('status') === 'selesai' ? 'selected' : '' }}>SELESAI (Selesai/Lunas)</option>
                                <option value="batal" {{ request('status') === 'batal' ? 'selected' : '' }}>BATAL (Dibatalkan)</option>
                            </select>
                        </div>

                        @if($userRole === 'ADMIN' && isset($branches))
                            <div class="col-md-3">
                                <select name="branch" class="form-select">
                                    <option value="">-- Semua Cabang --</option>
                                    @foreach($branches as $b)
                                        <option value="{{ $b->code }}" {{ request('branch') == $b->code ? 'selected' : '' }}>{{ $b->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-fill fw-semibold">
                                <i class="bi bi-funnel me-1"></i>Filter
                            </button>
                            @if(request()->hasAny(['q', 'status', 'branch']))
                                <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary" title="Reset Filter">
                                    <i class="bi bi-arrow-counterclockwise"></i>
                                </a>
                            @endif
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Transaksi</th>
                                    @if($userRole !== 'PELANGGAN')
                                        <th>Pelanggan</th>
                                    @endif
                                    <th>Produk & Cabang</th>
                                    <th>Total</th>
                                    <th>Jadwal & Pembayaran</th>
                                    <th>Status</th>
                                    <th class="text-center" style="min-width: 190px;">Aksi / Tindak Lanjut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($orders as $order)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            @if($order->order_source === 'offline_pos')
                                                <span class="badge bg-warning-subtle text-dark border border-warning text-[10px] d-inline-block mb-1"><i class="bi bi-shop me-1"></i>Kasir Toko (Offline)</span>
                                            @else
                                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle text-[10px] d-inline-block mb-1"><i class="bi bi-globe me-1"></i>Online Web</span>
                                            @endif
                                            <span class="font-monospace small fw-bold text-dark d-block">{{ $order->transaction_code ?? 'Manual #' . $order->id }}</span>
                                            <span class="text-muted small">{{ $order->created_at->format('d/m/Y H:i') }}</span>
                                            <div class="mt-2">
                                                <a href="{{ route('orders.invoice', $order) }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm py-0 px-2 text-nowrap" style="font-size: 11px;">
                                                    <i class="bi bi-printer me-1"></i>Cetak Faktur
                                                </a>
                                            </div>
                                        </td>

                                        @if($userRole !== 'PELANGGAN')
                                            <td>
                                                <span class="fw-semibold text-dark d-block">{{ $order->customer_name ?: ($order->user->name ?? 'Pelanggan Langsung') }}</span>
                                                <small class="text-muted d-block"><i class="bi bi-telephone me-1"></i>{{ $order->customer_phone ?? ($order->user?->phone ?? '-') }}</small>
                                                @if($order->cashier)
                                                    <small class="text-muted d-block" style="font-size: 11px;"><i class="bi bi-person-badge me-1"></i>Kasir: {{ $order->cashier->name }}</small>
                                                @endif
                                            </td>
                                        @endif

                                        <td>
                                            <div class="fw-bold text-dark">
                                                @if($order->product_name)
                                                    {{ $order->product_name }}
                                                @elseif($order->product_type === 'lens')
                                                    {{ $order->lens?->name ?? 'Lensa' }}
                                                @elseif($order->product_type === 'accessory')
                                                    {{ $order->accessory?->name ?? 'Aksesoris' }}
                                                @else
                                                    {{ $order->frame?->name ?? 'Frame' }}
                                                @endif
                                                <span class="badge bg-light text-dark border ms-1">&times; {{ $order->quantity }}</span>
                                            </div>
                                            <div class="small text-teal-800 mt-1">
                                                <i class="bi bi-geo-alt-fill text-danger me-1"></i>{{ $order->branch_name ?? 'Optik Gumelar' }}
                                            </div>
                                        </td>

                                        <td class="text-nowrap">
                                            <span class="fw-bold text-dark">Rp {{ number_format($order->total_price, 0, ',', '.') }}</span>
                                        </td>

                                        <td>
                                            <div class="small mb-1">
                                                <span class="fw-semibold text-dark d-block"><i class="bi bi-calendar3 me-1"></i>{{ $order->planned_visit_day ? $order->planned_visit_day . ', ' : '' }}{{ $order->planned_visit_date ? \Illuminate\Support\Carbon::parse($order->planned_visit_date)->format('d/m/Y') : '-' }}</span>
                                                @if($order->planned_visit_time)
                                                    <span class="text-muted"><i class="bi bi-clock me-1"></i>{{ substr($order->planned_visit_time, 0, 5) }} WIB</span>
                                                @endif
                                            </div>

                                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                                @if($order->payment_method === 'qris')
                                                    <span class="badge bg-info text-dark"><i class="bi bi-qr-code me-1"></i>QRIS</span>
                                                @elseif($order->payment_method === 'tunai')
                                                    <span class="badge bg-secondary"><i class="bi bi-cash me-1"></i>Tunai</span>
                                                @elseif($order->payment_method === 'transfer')
                                                    <span class="badge bg-secondary"><i class="bi bi-bank me-1"></i>Transfer</span>
                                                @else
                                                    <span class="badge bg-secondary"><i class="bi bi-shop me-1"></i>Bayar di Toko</span>
                                                @endif

                                                @if($order->payment_status === 'paid' || $order->status === 'selesai')
                                                    <span class="badge bg-success"><i class="bi bi-check-circle me-1"></i>Lunas</span>
                                                @elseif($order->payment_status === 'pending')
                                                    <span class="badge bg-warning text-dark"><i class="bi bi-hourglass-split me-1"></i>Verifikasi Bukti</span>
                                                @else
                                                    <span class="badge bg-danger"><i class="bi bi-exclamation-circle me-1"></i>Belum Bayar</span>
                                                @endif
                                            </div>

                                            @if($order->payment_receipt)
                                                <div class="mt-1">
                                                    <a href="{{ asset('storage/' . $order->payment_receipt) }}" target="_blank" class="small text-primary text-decoration-none fw-semibold">
                                                        <i class="bi bi-image me-1"></i>Lihat Bukti
                                                    </a>
                                                </div>
                                            @endif
                                        </td>

                                        <td>
                                            <span class="badge rounded-pill bg-{{ $order->status === 'selesai' ? 'success' : ($order->status === 'batal' ? 'danger' : 'warning text-dark') }} px-3 py-1.5 font-monospace">
                                                {{ strtoupper($order->status) }}
                                            </span>
                                        </td>

                                        <td class="text-center">
                                            @if($userRole === 'PELANGGAN')
                                                <!-- Aksi untuk Pelanggan -->
                                                @if($order->status === 'pending')
                                                    <div class="d-flex flex-wrap justify-content-center gap-1">
                                                        <button type="button" class="btn btn-sm btn-teal text-white fw-bold px-3 shadow-sm" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#payOrderModal"
                                                            data-order-id="{{ $order->id }}"
                                                            data-total="{{ number_format($order->total_price, 0, ',', '.') }}"
                                                            data-method="{{ $order->payment_method }}"
                                                            data-receipt="{{ $order->payment_receipt ? asset('storage/' . $order->payment_receipt) : '' }}">
                                                            <i class="bi bi-credit-card me-1"></i>Bayar
                                                        </button>

                                                        <form action="{{ route('orders.cancel', $order) }}" method="POST" class="d-inline-block js-swal-confirm"
                                                            data-confirm-title="Batalkan Pesanan?"
                                                            data-confirm-text="Apakah Anda yakin ingin membatalkan pesanan ini?"
                                                            data-confirm-icon="warning"
                                                            data-confirm-button="Ya, Batalkan"
                                                            data-confirm-color="#dc2626">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger fw-semibold px-3">
                                                                <i class="bi bi-x-circle me-1"></i>Batal
                                                            </button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <span class="text-muted small">-</span>
                                                @endif
                                            @else
                                                <!-- Aksi untuk Admin & Karyawan Cabang -->
                                                @php
                                                    $rawPhone = $order->customer_phone ?? ($order->user?->phone ?? '');
                                                    $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
                                                    if (str_starts_with($cleanPhone, '0')) {
                                                        $cleanPhone = '62' . substr($cleanPhone, 1);
                                                    }
                                                    $productLabel = $order->product_name ?: ($order->lens?->name ?? ($order->frame?->name ?? 'Produk'));
                                                    $visitSchedule = ($order->planned_visit_day ? $order->planned_visit_day . ', ' : '') . ($order->planned_visit_date ? \Illuminate\Support\Carbon::parse($order->planned_visit_date)->format('d-m-Y') : '-') . ($order->planned_visit_time ? ' jam ' . substr($order->planned_visit_time, 0, 5) . ' WIB' : '');
                                                    $waText = urlencode("Halo kak " . ($order->customer_name ?: ($order->user->name ?? 'Pelanggan')) . ",\n\nKami dari *Optik Gumelar (" . ($order->branch_name ?? 'Pusat') . ")*.\nKami mengonfirmasi pesanan kacamata/lensa Anda:\n- *Kode Pesanan:* " . ($order->transaction_code ?? '#' . $order->id) . "\n- *Produk:* " . $productLabel . " (" . $order->quantity . " pcs)\n- *Jadwal Kedatangan:* " . $visitSchedule . "\n- *Metode Pembayaran:* " . strtoupper($order->payment_method) . " (Rp " . number_format($order->total_price, 0, ',', '.') . ")\n\nSilakan datang sesuai jadwal untuk fitting dan pemeriksaan mata. Jika ada pertanyaan, balas pesan ini ya kak. Terima kasih! 🙏");
                                                @endphp

                                                <div class="d-flex flex-wrap justify-content-center gap-1">
                                                    @if($order->status === 'pending')
                                                        <form action="{{ route('orders.updateStatus', $order) }}" method="POST" class="d-inline-block js-swal-confirm"
                                                            data-confirm-title="ACC &amp; Selesaikan Pesanan?"
                                                            data-confirm-text="Pembayaran akan ditandai Lunas dan stok cabang akan otomatis terpotong."
                                                            data-confirm-icon="question"
                                                            data-confirm-button="Ya, ACC &amp; Selesaikan"
                                                            data-confirm-color="#167b68">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="selesai">
                                                            <button type="submit" class="btn btn-success btn-sm fw-bold">
                                                                <i class="bi bi-check-circle me-1"></i>ACC / Selesai
                                                            </button>
                                                        </form>

                                                        @if($order->payment_status === 'pending')
                                                            <form action="{{ route('orders.verifyPayment', $order) }}" method="POST" class="d-inline-block">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="payment_action" value="approve">
                                                                <button type="submit" class="btn btn-info text-dark btn-sm fw-bold" title="Verifikasi Bukti Bayar QRIS">
                                                                    <i class="bi bi-patch-check me-1"></i>Verifikasi Bayar
                                                                </button>
                                                            </form>
                                                        @endif

                                                        <form action="{{ route('orders.updateStatus', $order) }}" method="POST" class="d-inline-block js-swal-confirm"
                                                            data-confirm-title="Batalkan Pesanan?"
                                                            data-confirm-text="Pesanan akan ditandai Batal dan stok cabang tidak akan dipotong."
                                                            data-confirm-icon="warning"
                                                            data-confirm-button="Ya, Batalkan"
                                                            data-confirm-color="#dc2626">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="status" value="batal">
                                                            <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">
                                                                <i class="bi bi-x-circle me-1"></i>Batal
                                                            </button>
                                                        </form>
                                                    @endif

                                                    @if(!empty($cleanPhone))
                                                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ $waText }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-sm" title="Kirim Konfirmasi WhatsApp">
                                                            <i class="bi bi-whatsapp"></i> WA
                                                        </a>
                                                    @endif

                                                    <button type="button" class="btn btn-outline-primary btn-sm"
                                                        data-bs-toggle="modal"
                                                        data-bs-target="#editOrderModal"
                                                        data-order-id="{{ $order->id }}"
                                                        data-planned-visit-date="{{ $order->planned_visit_date ? \Illuminate\Support\Carbon::parse($order->planned_visit_date)->format('Y-m-d') : '' }}"
                                                        data-customer-address="{{ $order->customer_address ?? $order->user?->address }}"
                                                        data-customer-phone="{{ $order->customer_phone ?? $order->user?->phone }}"
                                                        data-od-sph="{{ data_get($order->prescription, 'od.sph') }}"
                                                        data-od-cyl="{{ data_get($order->prescription, 'od.cyl') }}"
                                                        data-od-ax="{{ data_get($order->prescription, 'od.ax') }}"
                                                        data-od-pd="{{ data_get($order->prescription, 'od.pd') }}"
                                                        data-os-sph="{{ data_get($order->prescription, 'os.sph') }}"
                                                        data-os-cyl="{{ data_get($order->prescription, 'os.cyl') }}"
                                                        data-os-ax="{{ data_get($order->prescription, 'os.ax') }}"
                                                        data-os-pd="{{ data_get($order->prescription, 'os.pd') }}"
                                                        data-prescription-add="{{ data_get($order->prescription, 'add') }}">
                                                        <i class="bi bi-pencil-square me-1"></i>Resep
                                                    </button>

                                                    @if($order->status !== 'pending')
                                                        <form action="{{ route('orders.updateStatus', $order) }}" method="POST" class="d-inline-block">
                                                            @csrf
                                                            @method('PATCH')
                                                            <select name="status" aria-label="Ubah Status Pesanan" class="form-select form-select-sm d-inline-block w-auto js-swal-status-select" data-current-status="{{ $order->status }}">
                                                                <option value="pending" {{ $order->status === 'pending' ? 'selected' : '' }}>Pending</option>
                                                                <option value="selesai" {{ $order->status === 'selesai' ? 'selected' : '' }}>Selesai (ACC)</option>
                                                                <option value="batal" {{ $order->status === 'batal' ? 'selected' : '' }}>Batal</option>
                                                            </select>
                                                        </form>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $userRole === 'PELANGGAN' ? 7 : 8 }}" class="text-center py-5 text-muted">
                                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                            Belum ada data pesanan yang tercatat.
                                        </td>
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

<!-- Modal Bayar / Ubah Pembayaran untuk Pelanggan -->
@if($userRole === 'PELANGGAN')
<div class="modal fade" id="payOrderModal" tabindex="-1" aria-labelledby="payOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" id="payOrderForm" method="POST" enctype="multipart/form-data" action="#">
            @csrf
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold" id="payOrderModalLabel"><i class="bi bi-credit-card me-2"></i>Bayar / Atur Pembayaran</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="text-center mb-4">
                    <span class="text-muted small text-uppercase fw-semibold">Total Tagihan</span>
                    <h3 class="fw-bold text-dark mt-1" id="modal-pay-total">Rp 0</h3>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Pilih Metode Pembayaran</label>
                    <div class="form-check p-3 border rounded-3 mb-2">
                        <input class="form-check-input" type="radio" name="payment_method" id="pay-method-store" value="bayar_di_toko" onchange="toggleModalQRIS(this.value)">
                        <label class="form-check-label fw-bold" for="pay-method-store">
                            <i class="bi bi-shop me-1 text-primary"></i> Bayar di Toko (Tunai)
                            <small class="d-block text-muted fw-normal">Bayar langsung saat Anda berkunjung ke cabang pilihan.</small>
                        </label>
                    </div>

                    <div class="form-check p-3 border rounded-3">
                        <input class="form-check-input" type="radio" name="payment_method" id="pay-method-qris" value="qris" onchange="toggleModalQRIS(this.value)">
                        <label class="form-check-label fw-bold" for="pay-method-qris">
                            <i class="bi bi-qr-code me-1 text-success"></i> Transfer via QRIS
                            <small class="d-block text-muted fw-normal">Scan QRIS dari dompet digital atau m-banking Anda.</small>
                        </label>
                    </div>
                </div>

                <!-- Box QRIS Modal -->
                <div id="modal-qris-box" class="p-3 bg-light rounded-3 border text-center my-3 d-none">
                    <p class="small text-muted mb-2">Scan kode QR di bawah ini dengan aplikasi pembayaran:</p>
                    <img id="modal-qris-image" src="" alt="QRIS Code" class="mx-auto rounded border bg-white p-2 mb-3" style="width: 170px; height: 170px;">
                    <div class="text-start">
                        <label for="modal-payment-receipt" class="form-label fw-bold small">Unggah Bukti Pembayaran:</label>
                        <input type="file" name="payment_receipt" id="modal-payment-receipt" accept="image/*" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="alert alert-info py-2 small mb-0">
                    <i class="bi bi-info-circle me-1"></i> Pesanan tetap berstatus pending sampai dikonfirmasi oleh petugas cabang.
                </div>
            </div>
            <div class="modal-footer bg-light gap-2">
                <button type="button" class="btn btn-secondary fw-semibold px-3" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-teal text-white fw-bold px-4 shadow-sm">
                    <i class="bi bi-check2-circle me-1"></i>Simpan &amp; Konfirmasi
                </button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Modal Edit Resep untuk Admin & Karyawan -->
@if(in_array($userRole, ['ADMIN', 'KARYAWAN'], true))
<div class="modal fade" id="editOrderModal" tabindex="-1" aria-labelledby="editOrderModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form class="modal-content border-0 shadow" id="editOrderForm" method="POST"
            action="{{ old('order_id') ? route('orders.update', old('order_id')) : '#' }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="order_id" id="edit-order-id" value="{{ old('order_id') }}">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="editOrderModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Data Transaksi & Resep</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-4">
                    <label for="edit-planned-visit-date" class="form-label fw-semibold">Tanggal rencana datang</label>
                    <input type="date" class="form-control" id="edit-planned-visit-date" name="planned_visit_date" value="{{ old('planned_visit_date') }}">
                </div>
                <div class="row g-3 mb-4">
                    <div class="col-md-7">
                        <label for="edit-customer-address" class="form-label fw-semibold">Alamat pembeli</label>
                        <textarea class="form-control" id="edit-customer-address" name="customer_address" rows="2" maxlength="500">{{ old('customer_address') }}</textarea>
                    </div>
                    <div class="col-md-5">
                        <label for="edit-customer-phone" class="form-label fw-semibold">No. HP pembeli</label>
                        <input type="tel" class="form-control" id="edit-customer-phone" name="customer_phone"
                            value="{{ old('customer_phone') }}" maxlength="30" autocomplete="tel" inputmode="tel">
                    </div>
                </div>
                <label class="form-label fw-semibold">Data Resep Mata</label>
                <div class="table-responsive">
                    <table class="table table-bordered text-center align-middle">
                        <thead class="table-light">
                            <tr><th></th><th>SPH</th><th>CYL</th><th>AX</th><th>PD</th></tr>
                        </thead>
                        <tbody>
                            @foreach(['od' => 'OD', 'os' => 'OS'] as $eye => $label)
                                <tr>
                                    <th>{{ $label }}</th>
                                    @foreach(['sph' => ['SPH', '-30', '30', '0.25'], 'cyl' => ['CYL', '-30', '30', '0.25'], 'ax' => ['AX', '0', '180', '1'], 'pd' => ['PD', '0', '100', '0.5']] as $field => [$fieldLabel, $min, $max, $step])
                                        <td>
                                            <input type="number" class="form-control form-control-sm text-center"
                                                id="edit-{{ $eye }}-{{ $field }}"
                                                name="prescription[{{ $eye }}][{{ $field }}]"
                                                aria-label="{{ $label }} {{ $fieldLabel }}"
                                                value="{{ old("prescription.$eye.$field") }}"
                                                min="{{ $min }}" max="{{ $max }}" step="{{ $step }}">
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                            <tr>
                                <th>ADD</th>
                                <td colspan="4">
                                    <input type="number" class="form-control form-control-sm text-center mx-auto"
                                        id="edit-prescription-add" name="prescription[add]" aria-label="ADD"
                                        value="{{ old('prescription.add') }}"
                                        min="-30" max="30" step="0.25" style="max-width: 12rem">
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="small text-muted mb-0">Kolom resep boleh dikosongkan jika belum ada nilainya.</p>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endif

@push('scripts')
<script>
    function toggleModalQRIS(method) {
        const box = document.getElementById('modal-qris-box');
        if (!box) return;
        if (method === 'qris') {
            box.classList.remove('d-none');
        } else {
            box.classList.add('d-none');
        }
    }

    const payOrderModal = document.getElementById('payOrderModal');
    if (payOrderModal) {
        payOrderModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) return;

            const orderId = button.dataset.orderId;
            const total = button.dataset.total;
            const method = button.dataset.method || 'bayar_di_toko';

            document.getElementById('payOrderForm').action = `/orders/${orderId}/pay`;
            document.getElementById('modal-pay-total').textContent = 'Rp ' + total;

            document.getElementById('modal-qris-image').src = `https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=OptikGumelar-ORDER-${orderId}-${total.replace(/\D/g, '')}`;

            if (method === 'qris') {
                document.getElementById('pay-method-qris').checked = true;
                toggleModalQRIS('qris');
            } else {
                document.getElementById('pay-method-store').checked = true;
                toggleModalQRIS('bayar_di_toko');
            }
        });
    }

    const editOrderModal = document.getElementById('editOrderModal');
    if (editOrderModal) {
        editOrderModal.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            if (!button) return;

            const orderId = button.dataset.orderId;
            document.getElementById('editOrderForm').action = `/orders/${orderId}`;
            document.getElementById('edit-order-id').value = orderId;
            document.getElementById('edit-planned-visit-date').value = button.dataset.plannedVisitDate || '';
            document.getElementById('edit-customer-address').value = button.dataset.customerAddress || '';
            document.getElementById('edit-customer-phone').value = button.dataset.customerPhone || '';

            ['od', 'os'].forEach((eye) => {
                ['sph', 'cyl', 'ax', 'pd'].forEach((field) => {
                    document.getElementById(`edit-${eye}-${field}`).value = button.dataset[`${eye}${field[0].toUpperCase()}${field.slice(1)}`] || '';
                });
            });
            document.getElementById('edit-prescription-add').value = button.dataset.prescriptionAdd || '';
        });
    }
</script>
@endpush
@endsection

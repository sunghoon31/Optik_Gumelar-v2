@extends('layouts.app')

@section('title', 'Manajemen Aksesoris')

@section('content')
<div class="container-fluid px-4">
    <div class="row justify-content-center">
        <div class="col-lg-12 content">
            <!-- Branch Context Alert -->
            @if(auth()->user()->role === 'KARYAWAN')
                <div class="alert alert-info py-2 px-3 mb-3 d-flex align-items-center justify-content-between shadow-sm border-0">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-geo-alt-fill text-primary fs-5 me-2"></i>
                        <span>Anda mengelola stok untuk cabang: <strong>{{ $activeBranch->name ?? 'Cabang Tidak Ditentukan' }}</strong> ({{ $activeBranch->address ?? '' }})</span>
                    </div>
                    <span class="badge bg-primary px-3 py-2">Karyawan Cabang</span>
                </div>
            @else
                <div class="card border-0 shadow-sm mb-3 bg-light">
                    <div class="card-body py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center">
                            <i class="bi bi-shop text-primary fs-5 me-2"></i>
                            <span class="fw-semibold text-dark">Fokus Cabang Aktif: <span class="text-primary">{{ $activeBranch->name ?? 'Semua Cabang' }}</span></span>
                        </div>
                        <form method="GET" action="{{ route('accessories.index') }}" class="d-flex align-items-center gap-2 m-0">
                            <label class="form-label mb-0 small fw-bold text-muted text-nowrap">Ganti Cabang Kelola:</label>
                            <select name="branch_id" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()">
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" {{ $activeBranch && $activeBranch->id == $b->id ? 'selected' : '' }}>
                                        {{ $b->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-box-seam me-2"></i>Data Aksesoris</h5>
                    <div class="d-flex gap-2">
                        <a href="{{ config('products.inventory_spreadsheet_url') }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-light btn-sm fw-semibold px-2" title="Google Spreadsheet Backup">
                            <i class="bi bi-file-earmark-spreadsheet me-1"></i> Spreadsheet
                        </a>
                        <a href="{{ route('stocks.index', ['type' => 'accessory', 'branch_id' => $activeBranch->id ?? null]) }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                            <i class="bi bi-boxes me-1"></i> Detail Stok Cabang
                        </a>
                        <button class="btn btn-light btn-sm text-primary fw-semibold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#createAccessoryModal">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Aksesoris
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle me-1"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">#</th>
                                    <th>Foto</th>
                                    <th>Nama Aksesoris</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th class="text-center bg-primary bg-opacity-10 text-primary">Stok {{ $activeBranch->name ?? 'Cabang' }}</th>
                                    <th class="text-center">Total (4 Cabang)</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($accessories as $accessory)
                                    @php
                                        $currentBranchStock = $accessory->getStockForBranch($activeBranch->id ?? 0);
                                    @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            @if($accessory->image)
                                                <img src="{{ asset('storage/' . $accessory->image) }}" alt="{{ $accessory->name }}" class="rounded border object-fit-cover" style="width: 45px; height: 45px;">
                                            @elseif($img = \App\Services\ProductImageCatalog::pathFor('accessory', $accessory->name))
                                                <img src="{{ asset($img) }}" alt="{{ $accessory->name }}" class="rounded border object-fit-cover" style="width: 45px; height: 45px;">
                                            @else
                                                <div class="rounded border bg-light d-flex align-items-center justify-content-center text-muted" style="width: 45px; height: 45px;"><i class="bi bi-image"></i></div>
                                            @endif
                                        </td>
                                        <td class="fw-semibold text-dark">{{ $accessory->name }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ $accessory->category }}</span></td>
                                        <td>Rp {{ number_format($accessory->price, 0, ',', '.') }}</td>
                                        <td class="text-center bg-primary bg-opacity-10">
                                            <span class="badge {{ $currentBranchStock > 0 ? 'bg-success' : 'bg-danger' }} fs-6">
                                                {{ $currentBranchStock }} unit
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary fs-6">{{ $accessory->stock }} unit</span>
                                            <div class="small mt-1">
                                                <a href="{{ route('stocks.index', ['type' => 'accessory', 'q' => $accessory->name]) }}" class="text-decoration-none">
                                                    <i class="bi bi-box-arrow-up-right me-1"></i>Rincian 4 Cabang
                                                </a>
                                            </div>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-edit-accessory me-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editAccessoryModal" 
                                                data-id="{{ $accessory->id }}" 
                                                data-name="{{ $accessory->name }}" 
                                                data-category="{{ $accessory->category }}" 
                                                data-description="{{ $accessory->description }}" 
                                                data-price="{{ $accessory->price }}" 
                                                data-stock="{{ $currentBranchStock }}"
                                                data-branch-id="{{ $activeBranch->id ?? '' }}"
                                                data-branch-name="{{ $activeBranch->name ?? '' }}">
                                                <i class="bi bi-pencil-square me-1"></i>Edit
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm btn-delete-accessory" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#deleteAccessoryModal" 
                                                data-id="{{ $accessory->id }}" 
                                                data-name="{{ $accessory->name }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <p class="mb-0">Belum ada data aksesoris tersedia.</p>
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

<!-- Modal Tambah Aksesoris -->
<div class="modal fade" id="createAccessoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Data Aksesoris</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('accessories.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="branch_id" value="{{ $activeBranch->id ?? '' }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Aksesoris</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Kotak Kacamata Hardcase" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori</label>
                        <input type="text" name="category" class="form-control" placeholder="Contoh: Kotak, Pembersih, Tali Kacamata" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Produk</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Format gambar: JPG, PNG, WEBP (Maksimal 3MB). Foto akan langsung tampil di katalog pembeli.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Ukuran, bahan, cara pemakaian, dll."></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Harga (Rp)</label>
                            <input type="number" name="price" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Stok Awal Cabang ({{ $activeBranch->name ?? 'Cabang' }})</label>
                            <input type="number" name="stock" class="form-control" min="0" value="10" required>
                            <small class="text-muted d-block mt-1"><i class="bi bi-info-circle me-1"></i>Stok awal ini disimpan di cabang <strong>{{ $activeBranch->name ?? '-' }}</strong>. Total stok produk akan diakumulasikan otomatis.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-success fw-bold px-4">Simpan Aksesoris</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Aksesoris -->
<div class="modal fade" id="editAccessoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Data Aksesoris</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editAccessoryForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="branch_id" id="edit-accessory-branch-id" value="{{ $activeBranch->id ?? '' }}">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Aksesoris</label>
                        <input type="text" name="name" id="edit-accessory-name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori</label>
                        <input type="text" name="category" id="edit-accessory-category" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ubah Foto Produk (Opsional)</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto produk.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea name="description" id="edit-accessory-description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Harga (Rp)</label>
                            <input type="number" name="price" id="edit-accessory-price" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Stok di Cabang <span id="edit-accessory-branch-name-label" class="text-primary fw-bold">{{ $activeBranch->name ?? '' }}</span></label>
                            <input type="number" name="stock" id="edit-accessory-stock" class="form-control" min="0" required>
                            <small class="text-muted d-block mt-1"><i class="bi bi-shield-check me-1"></i>Hanya memperbarui stok fisik cabang ini. Total produk dihitung otomatis dari akumulasi seluruh cabang.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-warning text-dark fw-bold px-4">Update Aksesoris</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus Aksesoris -->
<div class="modal fade" id="deleteAccessoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" id="deleteAccessoryForm" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-4">
                <p class="mb-0">Apakah Anda yakin ingin menghapus data aksesoris <strong id="delete-accessory-name"></strong>? Data stok cabang terkait juga akan dihapus.</p>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger fw-bold">Hapus</button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    $(document).on('click', '.btn-edit-accessory', function () {
        const id = $(this).data('id');
        const branchId = $(this).data('branch-id');
        const branchName = $(this).data('branch-name');

        $('#editAccessoryForm').attr('action', `/accessories/${id}`);
        $('#edit-accessory-name').val($(this).data('name'));
        $('#edit-accessory-category').val($(this).data('category'));
        $('#edit-accessory-description').val($(this).data('description'));
        $('#edit-accessory-price').val($(this).data('price'));
        $('#edit-accessory-stock').val($(this).data('stock'));
        if (branchId) {
            $('#edit-accessory-branch-id').val(branchId);
        }
        if (branchName) {
            $('#edit-accessory-branch-name-label').text(branchName);
        }
    });

    $(document).on('click', '.btn-delete-accessory', function () {
        const id = $(this).data('id');
        $('#deleteAccessoryForm').attr('action', `/accessories/${id}`);
        $('#delete-accessory-name').text($(this).data('name'));
    });
</script>
@endpush
@endsection

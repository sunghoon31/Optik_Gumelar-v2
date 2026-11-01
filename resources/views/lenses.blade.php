@extends('layouts.app')

@section('title', 'Manajemen Lensa')

@section('content')
<div class="container-fluid px-4">
    <div class="row justify-content-center">
        <div class="col-lg-12 content">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-circle-square me-2"></i>Data Lensa</h5>
                    <div class="d-flex gap-2">
                        <a href="{{ route('stocks.index', ['type' => 'lens']) }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                            <i class="bi bi-boxes me-1"></i> Detail Stok Cabang
                        </a>
                        <button class="btn btn-light btn-sm text-primary fw-semibold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#createLensModal">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Lensa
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
                                    <th>Nama Lensa</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Total Stok</th>
                                    <th>Stok Cabang</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($lenses as $lens)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            @if($lens->image)
                                                <img src="{{ asset('storage/' . $lens->image) }}" alt="{{ $lens->name }}" class="rounded border object-fit-cover" style="width: 45px; height: 45px;">
                                            @elseif($img = \App\Services\ProductImageCatalog::pathFor('lens', $lens->name))
                                                <img src="{{ asset($img) }}" alt="{{ $lens->name }}" class="rounded border object-fit-cover" style="width: 45px; height: 45px;">
                                            @else
                                                <div class="rounded border bg-light d-flex align-items-center justify-center text-muted" style="width: 45px; height: 45px;"><i class="bi bi-image"></i></div>
                                            @endif
                                        </td>
                                        <td class="fw-semibold text-dark">{{ $lens->name }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ $lens->category }}</span></td>
                                        <td>Rp {{ number_format($lens->price, 0, ',', '.') }}</td>
                                        <td><span class="badge bg-primary fs-6">{{ $lens->stock }}</span></td>
                                        <td>
                                            <a href="{{ route('stocks.index', ['type' => 'lens', 'q' => $lens->name]) }}" class="btn btn-outline-info btn-sm text-dark">
                                                <i class="bi bi-boxes me-1"></i>Lihat Stok
                                            </a>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-edit-lens me-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editLensModal" 
                                                data-id="{{ $lens->id }}" 
                                                data-name="{{ $lens->name }}" 
                                                data-category="{{ $lens->category }}" 
                                                data-description="{{ $lens->description }}" 
                                                data-price="{{ $lens->price }}" 
                                                data-stock="{{ $lens->stock }}">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm btn-delete-lens" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#deleteLensModal" 
                                                data-id="{{ $lens->id }}" 
                                                data-name="{{ $lens->name }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <p class="mb-0">Belum ada data lensa tersedia.</p>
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

<!-- Modal Tambah Lensa -->
<div class="modal fade" id="createLensModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Data Lensa</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('lenses.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lensa</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Single Vision Standard" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori</label>
                        <input type="text" name="category" class="form-control" placeholder="Contoh: Standard, Anti Radiasi, Progresif" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Produk</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Format gambar: JPG, PNG, WEBP (Maksimal 3MB). Foto akan langsung tampil di katalog pembeli.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Fitur lensa, lapisan anti refleksi, dll."></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Harga (Rp)</label>
                            <input type="number" name="price" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Jumlah Stok Awal</label>
                            <input type="number" name="stock" class="form-control" min="0" value="10" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-success fw-bold px-4">Simpan Lensa</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Lensa -->
<div class="modal fade" id="editLensModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Data Lensa</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editLensForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Lensa</label>
                        <input type="text" name="name" id="edit-lens-name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori</label>
                        <input type="text" name="category" id="edit-lens-category" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ubah Foto Produk (Opsional)</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto produk.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea name="description" id="edit-lens-description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Harga (Rp)</label>
                            <input type="number" name="price" id="edit-lens-price" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Stok</label>
                            <input type="number" name="stock" id="edit-lens-stock" class="form-control" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-warning text-dark fw-bold px-4">Update Lensa</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus Lensa -->
<div class="modal fade" id="deleteLensModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" id="deleteLensForm" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-4">
                <p class="mb-0">Apakah Anda yakin ingin menghapus data lensa <strong id="delete-lens-name"></strong>? Data stok cabang terkait juga akan dihapus.</p>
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
    $(document).on('click', '.btn-edit-lens', function () {
        const id = $(this).data('id');
        $('#editLensForm').attr('action', `/lenses/${id}`);
        $('#edit-lens-name').val($(this).data('name'));
        $('#edit-lens-category').val($(this).data('category'));
        $('#edit-lens-description').val($(this).data('description'));
        $('#edit-lens-price').val($(this).data('price'));
        $('#edit-lens-stock').val($(this).data('stock'));
    });

    $(document).on('click', '.btn-delete-lens', function () {
        const id = $(this).data('id');
        $('#deleteLensForm').attr('action', `/lenses/${id}`);
        $('#delete-lens-name').text($(this).data('name'));
    });
</script>
@endpush
@endsection

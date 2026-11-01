@extends('layouts.app')

@section('title', 'Manajemen Frame')

@section('content')
<div class="container-fluid px-4">
    <div class="row justify-content-center">
        <div class="col-lg-12 content">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-eyeglasses me-2"></i>Data Frame Kacamata</h5>
                    <div class="d-flex gap-2">
                        <a href="{{ route('stocks.index', ['type' => 'frame']) }}" class="btn btn-outline-light btn-sm fw-semibold px-3">
                            <i class="bi bi-boxes me-1"></i> Detail Stok Cabang
                        </a>
                        <button class="btn btn-light btn-sm text-primary fw-semibold px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#createFrameModal">
                            <i class="bi bi-plus-lg me-1"></i> Tambah Frame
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
                                    <th>Nama Frame</th>
                                    <th>Kategori</th>
                                    <th>Harga</th>
                                    <th>Total Stok</th>
                                    <th>Stok Cabang</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($frames as $frame)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>
                                            @if($frame->image)
                                                <img src="{{ asset('storage/' . $frame->image) }}" alt="{{ $frame->name }}" class="rounded border object-fit-cover" style="width: 45px; height: 45px;">
                                            @elseif($img = \App\Services\ProductImageCatalog::pathFor('frame', $frame->name))
                                                <img src="{{ asset($img) }}" alt="{{ $frame->name }}" class="rounded border object-fit-cover" style="width: 45px; height: 45px;">
                                            @else
                                                <div class="rounded border bg-light d-flex align-items-center justify-center text-muted" style="width: 45px; height: 45px;"><i class="bi bi-image"></i></div>
                                            @endif
                                        </td>
                                        <td class="fw-semibold text-dark">{{ $frame->name }}</td>
                                        <td><span class="badge bg-light text-dark border">{{ $frame->category }}</span></td>
                                        <td>Rp {{ number_format($frame->price, 0, ',', '.') }}</td>
                                        <td><span class="badge bg-primary fs-6">{{ $frame->stock }}</span></td>
                                        <td>
                                            <a href="{{ route('stocks.index', ['type' => 'frame', 'q' => $frame->name]) }}" class="btn btn-outline-info btn-sm text-dark">
                                                <i class="bi bi-boxes me-1"></i>Lihat Stok
                                            </a>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-edit-frame me-1" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editFrameModal" 
                                                data-id="{{ $frame->id }}" 
                                                data-name="{{ $frame->name }}" 
                                                data-category="{{ $frame->category }}" 
                                                data-description="{{ $frame->description }}" 
                                                data-price="{{ $frame->price }}" 
                                                data-stock="{{ $frame->stock }}">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger btn-sm btn-delete-frame" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#deleteFrameModal" 
                                                data-id="{{ $frame->id }}" 
                                                data-name="{{ $frame->name }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center py-4 text-muted">
                                            <p class="mb-0">Belum ada data frame tersedia.</p>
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

<!-- Modal Tambah Frame -->
<div class="modal fade" id="createFrameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Tambah Data Frame</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('frames.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Frame</label>
                        <input type="text" name="name" class="form-control" placeholder="Contoh: Classic Round TR90" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori</label>
                        <input type="text" name="category" class="form-control" placeholder="Contoh: Pria, Wanita, Anak" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Foto Produk</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Format gambar: JPG, PNG, WEBP (Maksimal 3MB). Foto akan langsung tampil di katalog pembeli.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea name="description" class="form-control" rows="3" placeholder="Keterangan bahan, kelengkapan, dll."></textarea>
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
                    <button type="submit" class="btn btn-success fw-bold px-4">Simpan Frame</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Frame -->
<div class="modal fade" id="editFrameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-pencil-square me-2"></i>Edit Data Frame</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editFrameForm" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Frame</label>
                        <input type="text" name="name" id="edit-frame-name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori</label>
                        <input type="text" name="category" id="edit-frame-category" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Ubah Foto Produk (Opsional)</label>
                        <input type="file" name="image" class="form-control" accept="image/*">
                        <small class="text-muted">Biarkan kosong jika tidak ingin mengubah foto produk.</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Deskripsi</label>
                        <textarea name="description" id="edit-frame-description" class="form-control" rows="3"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Harga (Rp)</label>
                            <input type="number" name="price" id="edit-frame-price" class="form-control" min="0" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">Stok</label>
                            <input type="number" name="stock" id="edit-frame-stock" class="form-control" min="0" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-warning text-dark fw-bold px-4">Update Frame</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus Frame -->
<div class="modal fade" id="deleteFrameModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" id="deleteFrameForm" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-4">
                <p class="mb-0">Apakah Anda yakin ingin menghapus data frame <strong id="delete-frame-name"></strong>? Data stok cabang terkait juga akan dihapus.</p>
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
    $(document).on('click', '.btn-edit-frame', function () {
        const id = $(this).data('id');
        $('#editFrameForm').attr('action', `/frames/${id}`);
        $('#edit-frame-name').val($(this).data('name'));
        $('#edit-frame-category').val($(this).data('category'));
        $('#edit-frame-description').val($(this).data('description'));
        $('#edit-frame-price').val($(this).data('price'));
        $('#edit-frame-stock').val($(this).data('stock'));
    });

    $(document).on('click', '.btn-delete-frame', function () {
        const id = $(this).data('id');
        $('#deleteFrameForm').attr('action', `/frames/${id}`);
        $('#delete-frame-name').text($(this).data('name'));
    });
</script>
@endpush
@endsection

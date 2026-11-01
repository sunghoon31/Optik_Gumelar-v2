@extends('layouts.app')

@section('title', 'Manajemen User')

@section('content')
<div class="container-fluid px-4">
    <div class="row justify-content-center">
        <div class="col-lg-12 content">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-people-fill me-2"></i>Data Pengguna</h5>
                    <button class="btn btn-light btn-sm text-primary fw-semibold px-3 shadow-sm" data-bs-toggle="modal"
                        data-bs-target="#createModal">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Pengguna
                    </button>
                </div>
                <div class="card-body">
                    @if (session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('success') }}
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

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th width="5%">#</th>
                                    <th>Nama Lengkap</th>
                                    <th>Email</th>
                                    <th width="15%">Role</th>
                                    <th>Cabang Bertugas</th>
                                    <th width="15%" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($users as $index => $user)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="fw-semibold text-dark">{{ $user->name }}</td>
                                        <td>{{ $user->email }}</td>
                                        <td>
                                            <span class="badge bg-{{ $user->role == 'ADMIN' ? 'danger' : ($user->role == 'KARYAWAN' ? 'warning text-dark' : 'success') }} px-2 py-1">
                                                {{ $user->role }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($user->role === 'KARYAWAN')
                                                <span class="badge bg-info text-dark">
                                                    <i class="bi bi-geo-alt-fill me-1"></i>{{ $user->branch?->name ?? 'Belum Ditentukan' }}
                                                </span>
                                            @elseif($user->role === 'ADMIN')
                                                <span class="text-muted small">Semua Cabang</span>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-edit me-1"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editModal"
                                                data-id="{{ $user->id }}"
                                                data-name="{{ $user->name }}"
                                                data-email="{{ $user->email }}"
                                                data-role="{{ $user->role }}"
                                                data-branch-id="{{ $user->branch_id }}">
                                                <i class="bi bi-pencil-square"></i>
                                            </button>

                                            <button type="button" class="btn btn-outline-danger btn-sm btn-delete"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#deleteModal"
                                                data-id="{{ $user->id }}"
                                                data-name="{{ $user->name }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-4 text-muted">
                                            <i class="bi bi-folder-x fs-2 d-mb-2"></i>
                                            <p class="mb-0">Belum ada data pengguna tersedia.</p>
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

<!-- Modal Tambah Pengguna -->
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="createModalLabel"><i class="bi bi-person-plus me-2"></i>Tambah Data Pengguna</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">Nama Lengkap:</label>
                        <input type="text" name="name" id="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name') }}" placeholder="Masukkan nama lengkap..." required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">Email:</label>
                        <input type="email" name="email" id="email"
                            class="form-control @error('email') is-invalid @enderror"
                            value="{{ old('email') }}" placeholder="nama@example.com" required>
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="role" class="form-label fw-semibold">Role:</label>
                        <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" onchange="toggleBranchField(this.value, 'create-branch-box')" required>
                            <option value="">Pilih Role...</option>
                            <option value="ADMIN" {{ old('role') == 'ADMIN' ? 'selected' : '' }}>ADMIN</option>
                            <option value="KARYAWAN" {{ old('role') == 'KARYAWAN' ? 'selected' : '' }}>KARYAWAN</option>
                            <option value="PELANGGAN" {{ old('role') == 'PELANGGAN' ? 'selected' : '' }}>PELANGGAN</option>
                        </select>
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Dropdown Cabang untuk Karyawan -->
                    <div class="mb-3 d-none" id="create-branch-box">
                        <label for="branch_id" class="form-label fw-semibold">Cabang Tempat Kerja:</label>
                        <select name="branch_id" id="branch_id" class="form-select">
                            <option value="">Pilih Cabang Tempat Kerja...</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ old('branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }} ({{ $b->address }})</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Karyawan hanya akan dapat mengelola data stok, produk, dan pesanan pada cabang ini.</small>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">Password:</label>
                        <input type="password" name="password" id="password"
                            class="form-control @error('password') is-invalid @enderror" placeholder="••••••••" required>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-success px-4 fw-bold">
                        <i class="bi bi-save me-1"></i> Simpan Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Edit Pengguna -->
<div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold" id="editModalLabel"><i class="bi bi-pencil-square me-2"></i>Edit Data Pengguna</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="editForm" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body">
                    <input type="hidden" id="edit-id" name="id">
                    <div class="mb-3">
                        <label for="edit-name" class="form-label fw-semibold">Nama Lengkap:</label>
                        <input type="text" name="name" id="edit-name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-email" class="form-label fw-semibold">Email:</label>
                        <input type="email" name="email" id="edit-email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit-role" class="form-label fw-semibold">Role:</label>
                        <select name="role" id="edit-role" class="form-select" onchange="toggleBranchField(this.value, 'edit-branch-box')" required>
                            <option value="ADMIN">ADMIN</option>
                            <option value="KARYAWAN">KARYAWAN</option>
                            <option value="PELANGGAN">PELANGGAN</option>
                        </select>
                    </div>

                    <!-- Dropdown Cabang untuk Karyawan -->
                    <div class="mb-3 d-none" id="edit-branch-box">
                        <label for="edit-branch-id" class="form-label fw-semibold">Cabang Tempat Kerja:</label>
                        <select name="branch_id" id="edit-branch-id" class="form-select">
                            <option value="">Pilih Cabang Tempat Kerja...</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="edit-password" class="form-label fw-semibold">Ganti Password (Opsional):</label>
                        <input type="password" name="password" id="edit-password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Tutup</button>
                    <button type="submit" class="btn btn-warning px-4 text-dark fw-bold">
                        <i class="bi bi-check-circle me-1"></i> Update Pengguna
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Hapus Pengguna -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" id="deleteForm" method="POST">
            @csrf
            @method('DELETE')
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fw-bold" id="deleteModalLabel"><i class="bi bi-exclamation-triangle-fill me-2"></i>Konfirmasi Hapus</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body py-4">
                <p class="mb-0">Apakah Anda yakin ingin menghapus pengguna <strong id="delete-name"></strong>?</p>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary px-4" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger px-4 fw-bold">
                    <i class="bi bi-trash me-1"></i> Ya, Hapus
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
    function toggleBranchField(role, boxId) {
        const box = document.getElementById(boxId);
        if (role === 'KARYAWAN') {
            box.classList.remove('d-none');
        } else {
            box.classList.add('d-none');
        }
    }

    $(document).on('click', '.btn-edit', function () {
        const id = $(this).data('id');
        const role = $(this).data('role');
        const branchId = $(this).data('branch-id');

        $('#editForm').attr('action', `/users/${id}`);
        $('#edit-id').val(id);
        $('#edit-name').val($(this).data('name'));
        $('#edit-email').val($(this).data('email'));
        $('#edit-role').val(role);
        $('#edit-branch-id').val(branchId);

        toggleBranchField(role, 'edit-branch-box');
    });

    $(document).on('click', '.btn-delete', function () {
        const id = $(this).data('id');
        $('#deleteForm').attr('action', `/users/${id}`);
        $('#delete-name').text($(this).data('name'));
    });
</script>
@endpush
@endsection

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') | Optik Gumelar</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body class="admin-page bg-slate-50 text-slate-800">

    <!-- Slim Navbar -->
    <nav class="admin-topbar bg-white/95 backdrop-blur-md border-b border-slate-200/80 fixed top-0 w-full z-50 h-16 flex items-center justify-between px-5 md:px-8 shadow-sm">
        <div class="flex items-center gap-4">
            <a href="/" class="no-underline flex items-center gap-2"><img src="{{ asset('logo.png') }}" alt="Logo Optik Gumelar" class="h-10 w-10 object-contain"><span class="font-bold text-slate-900 text-lg">Optik <span class="text-teal-700">Gumelar</span></span></a>
            <span class="hidden sm:inline text-slate-300">/</span>
            <span class="hidden sm:inline rounded-full bg-[#e3f3ef] px-3 py-1 text-[10px] text-teal-700 font-bold tracking-widest">RUANG KERJA</span>
        </div>
        
        <div class="flex items-center gap-4">
            <a href="{{ route('settings.profile.edit') }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-slate-500 hover:bg-[#e3f3ef] hover:text-teal-700 transition">
                <i class="bi bi-gear mr-1" aria-hidden="true"></i> Pengaturan
            </a>
            <a href="{{ route('logout') }}" class="rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-[#e4f2ed] hover:text-teal-700 transition">
                <i class="bi bi-box-arrow-right mr-1" aria-hidden="true"></i> Logout
            </a>
            <div class="w-9 h-9 rounded-xl bg-[#dff4ef] flex items-center justify-center text-teal-800 font-bold text-xs">
                {{ strtoupper(substr(Auth::user()->name ?? 'AD', 0, 2)) }}
            </div>
        </div>
    </nav>

    @include('components.floating-cart')

    <!-- Main Wrapper -->
    <div class="admin-layout flex pt-16 min-h-screen">

        <!-- Sidebar -->
        <aside class="admin-sidebar w-60 shrink-0 bg-[#132f3d] text-slate-300 p-4 space-y-8">
            <div class="space-y-1">
                <p class="px-3 text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-2">Menu</p>
                
                @php
                    $role = Auth::user()->role ?? 'PELANGGAN';
                    $menu = [
                        ['url' => '/dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
                    ];

                    if (in_array($role, ['ADMIN', 'KARYAWAN'])) {
                        $menu[] = ['url' => '/kasir', 'icon' => 'bi-shop-window', 'label' => 'Kasir Offline'];
                        $menu[] = ['url' => '/stocks', 'icon' => 'bi-boxes', 'label' => 'Detail Stok & Mutasi'];
                        $menu[] = ['url' => '/lenses', 'icon' => 'bi-circle-square', 'label' => 'Manajemen Lensa'];
                        $menu[] = ['url' => '/frames', 'icon' => 'bi-eyeglasses', 'label' => 'Manajemen Frame'];
                        $menu[] = ['url' => '/accessories', 'icon' => 'bi-box-seam', 'label' => 'Manajemen Aksesoris'];
                    }

                    if ($role === 'ADMIN') {
                        $menu[] = ['url' => '/users', 'icon' => 'bi-people', 'label' => 'Users'];
                    }

                    $menu[] = ['url' => '/orders', 'icon' => 'bi-receipt', 'label' => 'Transaksi'];
                @endphp

                @foreach($menu as $item)
                    <a href="{{ $item['url'] }}" class="flex items-center gap-3 px-3 py-3 rounded-xl text-sm transition hover:bg-teal-700 hover:text-white {{ request()->is(ltrim($item['url'], '/')) ? 'bg-teal-700 text-white shadow-lg shadow-teal-950/20' : '' }}">
                        <i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}
                    </a>
                @endforeach
            </div>
        </aside>

        <!-- Main Content -->
        <main class="admin-main flex-1 overflow-y-auto p-4 md:p-8">
            <div class="max-w-7xl mx-auto">

                <!-- Main Card -->
                <div class="admin-content-card bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 md:p-8">
                    @yield('content')
                </div>

            </div>
        </main>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const hasSwal = typeof window.Swal !== 'undefined';

            @if (session('success'))
                if (hasSwal) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: @json(session('success')),
                        showConfirmButton: false,
                        timer: 4200,
                        timerProgressBar: true,
                        background: '#ffffff',
                        color: '#14352f',
                        iconColor: '#167b68',
                        customClass: { popup: 'rounded-4 shadow-lg border border-success-subtle' },
                        didOpen: (toast) => {
                            toast.onmouseenter = Swal.stopTimer;
                            toast.onmouseleave = Swal.resumeTimer;
                        }
                    });
                }
            @endif

            @if (session('error'))
                if (hasSwal) {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'error',
                        title: @json(session('error')),
                        showConfirmButton: false,
                        timer: 5000,
                        timerProgressBar: true,
                        background: '#ffffff',
                        color: '#7f1d1d',
                        customClass: { popup: 'rounded-4 shadow-lg border border-danger-subtle' },
                        didOpen: (toast) => {
                            toast.onmouseenter = Swal.stopTimer;
                            toast.onmouseleave = Swal.resumeTimer;
                        }
                    });
                }
            @endif

            document.addEventListener('submit', function (event) {
                const form = event.target.closest('form.js-swal-confirm');
                if (!form || form.dataset.swalConfirmed === 'true') {
                    return;
                }

                event.preventDefault();

                const title = form.dataset.confirmTitle || 'Konfirmasi Tindakan';
                const text = form.dataset.confirmText || 'Apakah Anda yakin ingin melanjutkan?';
                const icon = form.dataset.confirmIcon || 'question';
                const confirmText = form.dataset.confirmButton || 'Ya, Lanjutkan';
                const confirmColor = form.dataset.confirmColor || '#167b68';

                if (!hasSwal) {
                    if (window.confirm(text)) {
                        form.dataset.swalConfirmed = 'true';
                        HTMLFormElement.prototype.submit.call(form);
                    }
                    return;
                }

                Swal.fire({
                    title: title,
                    text: text,
                    icon: icon,
                    showCancelButton: true,
                    confirmButtonColor: confirmColor,
                    cancelButtonColor: '#64748b',
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    focusCancel: icon === 'warning',
                    customClass: {
                        popup: 'rounded-4 shadow-lg',
                        confirmButton: 'px-4 py-2 fw-bold rounded-3',
                        cancelButton: 'px-4 py-2 fw-semibold rounded-3'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.dataset.swalConfirmed = 'true';
                        HTMLFormElement.prototype.submit.call(form);
                    }
                });
            });

            document.addEventListener('change', function (event) {
                const select = event.target.closest('select.js-swal-status-select');
                if (!select) {
                    return;
                }

                const form = select.closest('form');
                const previousValue = select.dataset.currentStatus || 'pending';
                const selectedValue = select.value;

                if (!form || selectedValue === previousValue) {
                    return;
                }

                const statusLabel = selectedValue.toUpperCase();
                const isComplete = selectedValue === 'selesai';
                const text = isComplete
                    ? 'Status pesanan akan diubah menjadi SELESAI (Lunas) dan stok cabang akan terpotong.'
                    : `Ubah status pesanan menjadi ${statusLabel}?`;

                if (!hasSwal) {
                    if (window.confirm(text)) {
                        HTMLFormElement.prototype.submit.call(form);
                    } else {
                        select.value = previousValue;
                    }
                    return;
                }

                Swal.fire({
                    title: `Ubah Status ke ${statusLabel}?`,
                    text: text,
                    icon: isComplete ? 'question' : 'warning',
                    showCancelButton: true,
                    confirmButtonColor: isComplete ? '#167b68' : '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: `Ya, Ubah ke ${statusLabel}`,
                    cancelButtonText: 'Batal',
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-4 shadow-lg',
                        confirmButton: 'px-4 py-2 fw-bold rounded-3',
                        cancelButton: 'px-4 py-2 fw-semibold rounded-3'
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        HTMLFormElement.prototype.submit.call(form);
                    } else {
                        select.value = previousValue;
                    }
                });
            });
        });
    </script>
    @stack('scripts')

</body>
</html>
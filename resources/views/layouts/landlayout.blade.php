<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Optik Gumelar</title>

    <!-- Tailwind CSS & Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
</head>
<body class="bg-slate-50 min-h-screen flex flex-col">

    <!-- NAVBAR -->
    <nav class="store-nav fixed top-0 w-full z-50 bg-white/95 backdrop-blur-md border-b border-slate-200/80">
        <div class="store-nav-inner flex justify-between items-center px-4 sm:px-6 lg:px-10">
            <div>
                <a href="/" class="flex items-center gap-3 no-underline group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600 rounded-lg py-1" aria-label="Halaman Utama Optik Gumelar">
                    <img src="{{ asset('logo.png') }}" alt="Logo Optik Gumelar" class="h-11 w-11 object-contain transition group-hover:scale-105">
                    <span class="text-xl sm:text-2xl font-bold tracking-tight text-slate-900">Optik <span class="text-teal-700">Gumelar</span></span>
                </a>
            </div>

            <!-- Desktop Menu -->
            <div class="store-nav-links hidden md:flex items-center">
                <a href="/" class="{{ request()->is('/') ? 'is-active' : '' }}">Beranda</a>
                <a href="{{ route('products.index') }}" class="{{ (request()->is('produk*') || request()->routeIs('products.*')) ? 'is-active' : '' }}">Produk</a>
                <a href="/tentang-kami" class="{{ request()->is('tentang-kami*') ? 'is-active' : '' }}">Tentang Kami</a>
                <a href="{{ route('info-lensa') }}" class="{{ (request()->is('info-lensa*') || request()->routeIs('info-lensa')) ? 'is-active' : '' }}">Info Lensa</a>
                <a href="/cabang" class="{{ request()->is('cabang*') ? 'is-active' : '' }}">Cabang</a>

                @auth
                    <a href="/orders" class="{{ request()->is('orders*') ? 'is-active' : '' }}">Pesanan Saya</a>
                    <a href="/dashboard" class="{{ request()->is('dashboard*') ? 'is-active' : '' }}">Dashboard</a>
                    <a href="{{ route('settings.profile.edit') }}" class="{{ request()->is('pengaturan*') ? 'is-active' : '' }}">Pengaturan</a>
                @else
                    <a href="/login" class="btn-nav-action btn-nav-secondary">
                        Masuk
                    </a>
                @endauth

                <a href="https://wa.me/6281313293991" target="_blank" rel="noopener noreferrer" class="btn-nav-action btn-nav-whatsapp" aria-label="Konsultasi WhatsApp Optik Gumelar">
                    <i class="bi bi-whatsapp"></i><span>WhatsApp</span>
                </a>
            </div>

            <!-- Hamburger Button for Mobile -->
            <button type="button" id="mobile-menu-toggle" class="md:hidden flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 transition active:scale-95 focus-visible:ring-2 focus-visible:ring-teal-600 focus-visible:outline-none" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="mobile-menu">
                <i class="bi bi-list text-2xl"></i>
            </button>
        </div>

        <!-- Mobile Drawer Navigation -->
        <div id="mobile-menu" class="store-mobile-menu hidden border-t border-slate-100 bg-white px-5 py-4 md:hidden">
            <div class="grid gap-1 text-sm font-semibold">
                <a href="/" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-slate-700 hover:bg-[#e4f2ed] hover:text-teal-700 transition {{ request()->is('/') ? 'is-active' : '' }}">
                    <i class="bi bi-house-door text-base"></i><span>Beranda</span>
                </a>
                <a href="{{ route('products.index') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-slate-700 hover:bg-[#e4f2ed] hover:text-teal-700 transition {{ (request()->is('produk*') || request()->routeIs('products.*')) ? 'is-active' : '' }}">
                    <i class="bi bi-grid text-base"></i><span>Katalog Produk</span>
                </a>
                <a href="/tentang-kami" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-slate-700 hover:bg-[#e4f2ed] hover:text-teal-700 transition {{ request()->is('tentang-kami*') ? 'is-active' : '' }}">
                    <i class="bi bi-info-circle text-base"></i><span>Tentang Kami</span>
                </a>
                <a href="{{ route('info-lensa') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-slate-700 hover:bg-[#e4f2ed] hover:text-teal-700 transition {{ (request()->is('info-lensa*') || request()->routeIs('info-lensa')) ? 'is-active' : '' }}">
                    <i class="bi bi-eyeglasses text-base"></i><span>Info Lensa</span>
                </a>
                <a href="/cabang" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-slate-700 hover:bg-[#e4f2ed] hover:text-teal-700 transition {{ request()->is('cabang*') ? 'is-active' : '' }}">
                    <i class="bi bi-geo-alt text-base"></i><span>Cabang Toko</span>
                </a>

                @auth
                    <div class="my-2 border-t border-slate-100"></div>
                    <a href="/orders" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-slate-700 hover:bg-[#e4f2ed] hover:text-teal-700 transition {{ request()->is('orders*') ? 'is-active' : '' }}">
                        <i class="bi bi-receipt text-base"></i><span>Pesanan Saya</span>
                    </a>
                    <a href="/dashboard" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-slate-700 hover:bg-[#e4f2ed] hover:text-teal-700 transition {{ request()->is('dashboard*') ? 'is-active' : '' }}">
                        <i class="bi bi-speedometer2 text-base"></i><span>Dashboard</span>
                    </a>
                    <a href="{{ route('settings.profile.edit') }}" class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-slate-700 hover:bg-[#e4f2ed] hover:text-teal-700 transition {{ request()->is('pengaturan*') ? 'is-active' : '' }}">
                        <i class="bi bi-gear text-base"></i><span>Pengaturan Akun</span>
                    </a>
                @endauth
            </div>

            <div class="mt-4 pt-3 border-t border-slate-100 flex flex-col sm:flex-row gap-2.5">
                @guest
                    <a href="/login" class="flex items-center justify-center gap-2 rounded-xl border border-teal-700 px-4 py-2.5 text-sm font-bold text-teal-700 hover:bg-teal-50 transition w-full no-underline">
                        <i class="bi bi-box-arrow-in-right"></i><span>Masuk ke Akun</span>
                    </a>
                @endguest
                <a href="https://wa.me/6281313293991" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-teal-800 transition w-full no-underline shadow-sm">
                    <i class="bi bi-whatsapp"></i><span>Chat WhatsApp</span>
                </a>
            </div>
        </div>
    </nav>

    @include('components.floating-cart')

    <!-- CONTENT SECTION -->
    <main class="grow pt-[72px]">
        @yield('content')
    </main>

    <!-- FOOTER -->
    <footer class="store-footer bg-[#132f3d] text-slate-300 pt-16 pb-8 mt-auto">
        <div class="max-w-7xl mx-auto px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-16">
                <div class="space-y-6">
                    <h2 class="text-2xl font-bold text-white tracking-tighter">Optik Gumelar</h2>
                    <p class="text-sm leading-relaxed text-slate-400">
                        Menyediakan kacamata resep, lensa kontak, dan pemeriksaan mata berkualitas dengan pilihan frame stylish dan perawatan ahli.
                    </p>
                </div>
                <div>
                    <h3 class="text-white font-semibold mb-6">Navigasi</h3>
                    <ul class="space-y-4 text-sm">
                        <li><a href="/" class="hover:text-sky-400 transition">Beranda</a></li>
                        <li><a href="/tentang-kami" class="hover:text-sky-400 transition">Tentang Kami</a></li>
                        <li><a href="{{ route('info-lensa') }}" class="hover:text-sky-400 transition">Info Lensa</a></li>
                        @auth
                        <li><a href="/dashboard" class="hover:text-sky-400 transition">Dashboard</a></li>
                        @else
                        <li><a href="/login" class="hover:text-sky-400 transition">Login</a></li>
                        @endauth
                        <li><a href="/cabang" class="hover:text-sky-400 transition">Cabang</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-white font-semibold mb-6">Layanan Kami</h3>
                    <ul class="space-y-4 text-sm text-slate-400">
                        <li>Pemeriksaan Mata</li>
                        <li>Kacamata Resep</li>
                        <li>Lensa Kontak</li>
                        <li>Servis dan Perawatan</li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-white font-semibold mb-6">Hubungi Kami</h3>
                    <ul class="space-y-4 text-sm text-slate-400">
                        <li>📍 Jl. Raya Cipadung No.115, Cipadung Wetan, Kec. Cibiru, Kota Bandung, Jawa Barat 40614</li>
                        <li>📞 +62 813-1384-2963</li>
                        <li>✉️ info@optikgumelar.com</li>
                    </ul>
                </div>
            </div>
            <div class="pt-8 border-t border-slate-800 flex flex-col md:flex-row justify-between items-center gap-4 text-xs text-slate-500 uppercase tracking-widest">
                <p>© 2026 Optik Gumelar. All rights reserved.</p>
            </div>
        </div>
    </footer>
<script>
    document.querySelectorAll('.ajax-cart-form').forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                if (!response.ok) {
                    throw new Error('Keranjang gagal diperbarui.');
                }

                const result = await response.json();
                const count = document.getElementById('cart-count');
                count.textContent = result.cart_count;
                count.classList.remove('hidden');
                window.showCartMessage(result.message);
            } catch (error) {
                window.showCartMessage(error.message, true);
            } finally {
                button.disabled = false;
            }
        });
    });

    window.showCartMessage = function (message, isError = false) {
        let feedback = document.getElementById('cart-feedback');
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.id = 'cart-feedback';
            feedback.setAttribute('role', 'status');
            feedback.setAttribute('aria-live', 'polite');
            feedback.className = 'fixed right-5 top-20 z-[60] flex items-center gap-3 rounded-2xl px-5 py-3.5 text-sm font-semibold shadow-2xl transition-all duration-300 transform translate-y-0';
            document.body.appendChild(feedback);
        }
        const iconHtml = isError 
            ? '<i class="bi bi-exclamation-triangle-fill text-lg"></i>' 
            : '<i class="bi bi-check-circle-fill text-lg"></i>';
        feedback.innerHTML = `${iconHtml}<span>${message}</span>`;
        feedback.className = `fixed right-5 top-20 z-[60] flex items-center gap-3 rounded-2xl px-5 py-3.5 text-sm font-semibold shadow-2xl transition-all duration-300 transform ${
            isError ? 'bg-rose-700 text-white' : 'bg-teal-700 text-white'
        }`;
        clearTimeout(window.cartMessageTimer);
        window.cartMessageTimer = setTimeout(function () {
            feedback.classList.add('opacity-0', 'translate-y-[-10px]');
            setTimeout(() => feedback.remove(), 300);
        }, 3000);
    };

    function toggleProdukDropdown() {
        document.getElementById('produk-dropdown').classList.toggle('hidden');
        document.getElementById('produk-chevron').classList.toggle('rotate-180');
    }

    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const mobileMenu = document.getElementById('mobile-menu');
    if (mobileMenuToggle && mobileMenu) {
        mobileMenuToggle.addEventListener('click', function () {
            const isOpen = !mobileMenu.classList.contains('hidden');
            mobileMenu.classList.toggle('hidden', isOpen);
            mobileMenuToggle.setAttribute('aria-expanded', String(!isOpen));
            mobileMenuToggle.innerHTML = isOpen ? '<i class="bi bi-list text-xl"></i>' : '<i class="bi bi-x-lg text-lg"></i>';
        });
    }

    document.addEventListener('click', function (e) {
        const toggle = document.getElementById('produk-toggle');
        const dropdown = document.getElementById('produk-dropdown');
        if (toggle && dropdown && !toggle.contains(e.target) && !dropdown.contains(e.target)) {
            dropdown.classList.add('hidden');
            document.getElementById('produk-chevron').classList.remove('rotate-180');
        }
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
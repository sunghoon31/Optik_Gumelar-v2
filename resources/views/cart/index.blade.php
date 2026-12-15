@extends('layouts.landlayout')

@section('content')
<div class="mx-auto max-w-6xl px-4 sm:px-6 py-10 lg:px-8 safe-floating-cart-padding">
    <div class="mb-8">
        <p class="mb-2 text-xs sm:text-sm font-bold uppercase tracking-[.18em] text-teal-700">Belanja Anda</p>
        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900 md:text-4xl">Keranjang Belanja</h1>
        <p class="mt-2 text-sm sm:text-base text-slate-600">Periksa kembali pilihan produk Anda sebelum melanjutkan ke checkout.</p>
    </div>

    @if(session('success'))
        <div class="mb-6 rounded-xl border border-teal-200 bg-teal-50 px-4 py-3 text-sm font-semibold text-teal-800">
            <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700">
            <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
        </div>
    @endif

    @if(count($cart) === 0)
        <div class="flex min-h-[360px] flex-col items-center justify-center rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-10 text-center shadow-sm">
            <div class="mb-5 flex h-20 w-20 items-center justify-center rounded-full bg-[#e4f2ed] text-4xl text-teal-700">
                <i class="bi bi-bag"></i>
            </div>
            <h2 class="text-xl sm:text-2xl font-bold text-slate-900">Silahkan berbelanja untuk menambahkan produk anda</h2>
            <p class="mt-2 max-w-md text-sm sm:text-base text-slate-600">Keranjang Anda masih kosong. Temukan frame, lensa, atau aksesoris yang paling sesuai untuk kebutuhan Anda.</p>
            <a href="{{ route('products.index') }}" class="mt-7 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl bg-teal-700 px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-teal-800 no-underline transition">
                <span>Lanjutkan Belanja</span> <i class="bi bi-arrow-right"></i>
            </a>
        </div>
    @else
        <div class="grid gap-8 lg:grid-cols-[1fr_360px]">
            <div class="space-y-4">
                @foreach($cart as $key => $item)
                    <div class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex items-center gap-4">
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-[#f0f8f5] border border-teal-100 text-2xl text-teal-700">
                                @if (!empty($item['image']))
                                    <img
                                        src="{{ asset($item['image']) }}"
                                        alt="{{ $item['name'] }}"
                                        class="h-full w-full object-contain p-2"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                @else
                                    <i class="bi {{ $item['product_type'] === 'lens' ? 'bi-circle' : ($item['product_type'] === 'frame' ? 'bi-eyeglasses' : 'bi-box-seam') }}" aria-hidden="true"></i>
                                @endif
                            </div>
                            <div>
                                <span class="text-xs font-bold uppercase tracking-wider text-teal-700">{{ $item['category'] ?: ucfirst($item['product_type']) }}</span>
                                <h2 class="mt-1 font-bold text-slate-900 text-base">{{ $item['name'] }}</h2>
                                <p class="mt-1 text-sm font-semibold text-slate-600">Rp {{ number_format($item['price'], 0, ',', '.') }}</p>
                                @if (auth()->check() && in_array(auth()->user()->role, ['ADMIN', 'KARYAWAN'], true))
                                    <a href="{{ config('products.inventory_spreadsheet_url') }}" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:text-teal-900 no-underline">
                                        <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Lihat detail stok
                                    </a>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-4 sm:justify-end">
                            <form action="{{ route('cart.update', $key) }}" method="POST" class="flex items-center gap-1.5" id="cart-form-{{ $key }}">
                                @csrf
                                @method('PATCH')
                                <div class="flex items-center rounded-xl border border-slate-300 bg-slate-50 p-1 shadow-inner">
                                    <button type="button" onclick="decrementQty('{{ $key }}')" class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-800 shadow-sm transition hover:bg-teal-50 hover:text-teal-700 active:scale-95" aria-label="Kurangi jumlah">
                                        <i class="bi bi-dash font-bold text-base"></i>
                                    </button>
                                    <input id="quantity-{{ $key }}" type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="99" class="w-12 bg-transparent text-center text-sm font-bold text-slate-900 focus:outline-none" readonly>
                                    <button type="button" onclick="incrementQty('{{ $key }}')" class="flex h-10 w-10 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-800 shadow-sm transition hover:bg-teal-50 hover:text-teal-700 active:scale-95" aria-label="Tambah jumlah">
                                        <i class="bi bi-plus font-bold text-base"></i>
                                    </button>
                                </div>
                            </form>
                            <div class="text-right">
                                <p class="font-bold text-slate-900 text-base">Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</p>
                                <form action="{{ route('cart.remove', $key) }}" method="POST" class="mt-1.5">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-700 hover:bg-rose-100 transition">
                                        <i class="bi bi-trash3"></i> Hapus
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-6 shadow-md">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                    <p class="text-sm font-bold uppercase tracking-wider text-teal-700 mb-0">Ringkasan Pesanan</p>
                    <span class="rounded-full bg-[#e4f2ed] px-2.5 py-0.5 text-xs font-bold text-teal-800">{{ collect($cart)->sum('quantity') }} item</span>
                </div>
                <div class="mt-5 flex items-end justify-between border-b border-slate-100 pb-5">
                    <span class="text-sm font-semibold text-slate-600">Total Tagihan</span>
                    <span class="text-2xl font-extrabold text-slate-900">Rp {{ number_format($total, 0, ',', '.') }}</span>
                </div>

                <div class="mt-6 space-y-3">
                    @guest
                        <p class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-center text-xs font-medium leading-relaxed text-amber-800">
                            <i class="bi bi-info-circle me-1"></i>Login diperlukan untuk melanjutkan proses pembelian dan memilih cabang.
                        </p>
                        <a href="{{ route('login') }}" class="flex min-h-[46px] w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-teal-800 transition no-underline">
                            <i class="bi bi-box-arrow-in-right"></i> <span>Login untuk Membeli</span>
                        </a>
                    @else
                        <a href="{{ route('checkout.index') }}" class="flex min-h-[46px] w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-4 py-3 text-sm font-bold text-white shadow-sm hover:bg-teal-800 transition no-underline">
                            <i class="bi bi-bag-check-fill"></i> <span>Checkout Semua Produk</span>
                        </a>
                    @endguest

                    <a href="{{ route('products.index') }}" class="flex min-h-[44px] w-full items-center justify-center gap-2 rounded-xl border-2 border-teal-700 bg-white px-4 py-2.5 text-sm font-bold text-teal-700 hover:bg-teal-50 transition no-underline">
                        <i class="bi bi-arrow-left"></i> <span>Lanjutkan Belanja</span>
                    </a>
                </div>
            </aside>
        </div>
    @endif
</div>

<script>
    function decrementQty(key) {
        const input = document.getElementById('quantity-' + key);
        let val = parseInt(input.value) || 1;
        if (val > 1) {
            input.value = val - 1;
            document.getElementById('cart-form-' + key).submit();
        }
    }

    function incrementQty(key) {
        const input = document.getElementById('quantity-' + key);
        let val = parseInt(input.value) || 1;
        if (val < 99) {
            input.value = val + 1;
            document.getElementById('cart-form-' + key).submit();
        }
    }
</script>
@endsection

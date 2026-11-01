@extends('layouts.landlayout')

@section('content')
<div class="max-w-7xl mx-auto px-6 lg:px-8 py-12">
    <nav class="text-sm text-slate-500 mb-6"><a href="/" class="hover:text-slate-900">Beranda</a><span class="mx-2">/</span><span class="text-slate-900 font-medium">Lensa</span></nav>
    <div class="mb-10 flex items-start justify-between gap-4"><div><h1 class="text-3xl md:text-4xl font-bold text-slate-900">Pilihan Lensa</h1><p class="text-slate-500 mt-2">Daftar lensa yang tersedia di database Optik Gumelar.</p></div>@auth @if(Auth::user()->role === 'PELANGGAN')<a href="{{ route('cart.index') }}" class="btn btn-primary whitespace-nowrap"><i class="bi bi-cart3 me-1"></i> Keranjang</a>@endif @endauth</div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse ($lenses as $lens)
            <div class="group bg-white border border-slate-200 rounded-xl overflow-hidden hover:shadow-lg transition">
                <div class="aspect-[4/3] bg-slate-100 flex items-center justify-center">
                    @if ($image = \App\Services\ProductImageCatalog::pathFor('lens', $lens->name))
                        <img
                            src="{{ asset($image) }}"
                            alt="{{ $lens->name }}"
                            class="h-full w-full object-contain p-4"
                            loading="lazy"
                            decoding="async"
                        >
                    @else
                        <svg class="w-14 h-14 text-slate-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="4"/></svg>
                    @endif
                </div>
                <div class="p-5">
                    <span class="text-xs font-medium text-sky-600 bg-sky-50 px-2 py-1 rounded-full">{{ $lens->category }}</span>
                    <h2 class="font-semibold text-slate-900 mt-3">{{ $lens->name }}</h2>
                    <p class="text-sm text-slate-500 mt-1">{{ $lens->description ?: 'Lensa berkualitas untuk kebutuhan penglihatan Anda.' }}</p>
                    @if (auth()->check() && in_array(auth()->user()->role, ['ADMIN', 'KARYAWAN'], true))
                        <p class="text-xs text-slate-400 mt-2">Stok: {{ $lens->stock }}</p>
                        <a href="{{ config('products.inventory_spreadsheet_url') }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex items-center gap-1 text-xs font-semibold text-teal-700 hover:text-teal-900">
                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Lihat detail stok
                        </a>
                    @else
                        <p class="text-xs text-slate-400 mt-2">{{ $lens->stock > 0 ? 'Tersedia' : 'Stok habis' }}</p>
                    @endif
                    <div class="flex items-center justify-between gap-2 mt-4"><span class="font-bold text-slate-900">Rp {{ number_format($lens->price, 0, ',', '.') }}</span>
                        @auth
                            @if(Auth::user()->role === 'PELANGGAN' && $lens->stock > 0)
                                <div class="flex gap-2">
                                    <form method="POST" action="{{ route('cart.add') }}" class="ajax-cart-form">
                                        @csrf
                                        <input type="hidden" name="product_type" value="lens">
                                        <input type="hidden" name="product_key" value="{{ $lens->catalog_key ?: 'db-' . $lens->id }}">
                                        <input type="hidden" name="quantity" value="1">
                                        <button type="submit" class="text-sm font-medium text-white bg-slate-600 hover:bg-slate-700 px-3 py-1.5 rounded-lg">Keranjang</button>
                                    </form>
                                    <button type="button" data-bs-toggle="modal" data-bs-target="#orderLens{{ $lens->id }}" class="text-sm font-medium text-white bg-sky-600 hover:bg-sky-700 px-3 py-1.5 rounded-lg">Pesan Langsung</button>
                                </div>
                            @else
                                <span class="text-xs text-slate-400">{{ $lens->stock > 0 ? 'Hubungi toko' : 'Stok habis' }}</span>
                            @endif
                        @else
                            <a href="{{ route('login') }}" class="text-sm font-medium text-white bg-sky-600 hover:bg-sky-700 px-3 py-1.5 rounded-lg">Login untuk pesan</a>
                        @endauth
                    </div>
                </div>
            </div>
        @empty
            <p class="col-span-full text-center text-slate-500 py-10">Belum ada data lensa.</p>
        @endforelse
    </div>
</div>

@auth
@if(Auth::user()->role === 'PELANGGAN')
@foreach($lenses as $lens)
@if($lens->stock > 0)
<div class="modal fade" id="orderLens{{ $lens->id }}" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><div class="modal-content border-0 shadow"><div class="modal-header bg-primary text-white"><h5 class="modal-title">Pesan {{ $lens->name }}</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button></div><form method="POST" action="{{ route('orders.store') }}">@csrf<input type="hidden" name="product_type" value="lens"><input type="hidden" name="product_id" value="{{ $lens->id }}"><div class="modal-body"><p class="text-sm text-slate-600">Pesanan berstatus pending sampai dikonfirmasi di toko.</p><label for="quantity-lens-{{ $lens->id }}" class="form-label">Jumlah</label><input id="quantity-lens-{{ $lens->id }}" type="number" name="quantity" min="1" max="{{ $lens->stock }}" value="1" class="form-control" required><label for="date-lens-{{ $lens->id }}" class="form-label mt-3">Tanggal rencana datang</label><input id="date-lens-{{ $lens->id }}" type="date" name="planned_visit_date" min="{{ now()->toDateString() }}" class="form-control" required><label for="notes-lens-{{ $lens->id }}" class="form-label mt-3">Keterangan</label><textarea id="notes-lens-{{ $lens->id }}" name="notes" class="form-control" rows="3" placeholder="Keterangan pesanan (opsional)"></textarea></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button><button type="submit" class="btn btn-primary">Kirim Pesanan</button></div></form></div></div></div>
@endif
@endforeach
@endif
@endauth
@endsection

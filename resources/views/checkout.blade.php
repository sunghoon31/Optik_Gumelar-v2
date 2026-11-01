@extends('layouts.landlayout')

@section('content')
<div class="mx-auto max-w-4xl px-6 py-12 lg:px-8">
    <div class="mb-8">
        <p class="mb-2 text-sm font-bold uppercase tracking-[.18em] text-teal-700">Checkout Pesanan</p>
        <h1 class="text-3xl font-bold text-slate-900">Konfirmasi & Pembayaran</h1>
        <p class="mt-2 text-slate-500">Pilih cabang, atur jadwal kunjungan, dan tentukan metode pembayaran yang Anda inginkan.</p>
    </div>

    @if($errors->any())
        <div class="mb-6 rounded-xl border border-rose-100 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <ul class="list-disc list-inside">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rounded-2xl border border-slate-200 bg-white p-6 md:p-8 shadow-sm">
        <!-- Rincian Produk -->
        <div class="border-b border-slate-100 pb-6">
            <h2 class="text-base font-bold text-slate-900 mb-4 flex items-center gap-2">
                <i class="bi bi-bag-check text-teal-700"></i> Ringkasan Produk Dibeli
            </h2>
            <div class="divide-y divide-slate-100">
                @foreach($items as $item)
                    <div class="flex items-start justify-between gap-4 py-3">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-teal-700 bg-teal-50 px-2 py-0.5 rounded">{{ $item['category'] }}</span>
                            <h3 class="mt-1 text-base font-bold text-slate-900">{{ $item['name'] }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Jumlah: <span class="font-bold text-slate-700">{{ $item['quantity'] }} pcs</span> &times; Rp {{ number_format($item['price'], 0, ',', '.') }}</p>
                        </div>
                        <p class="text-right font-bold text-slate-900">Rp {{ number_format($item['price'] * $item['quantity'], 0, ',', '.') }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4 bg-slate-50 p-4 rounded-xl">
                <span class="font-bold text-slate-700">Total Tagihan</span>
                <span class="text-2xl font-extrabold text-teal-800">Rp {{ number_format($total, 0, ',', '.') }}</span>
            </div>
        </div>

        <form action="{{ route('checkout.confirm') }}" method="POST" enctype="multipart/form-data" class="mt-6" id="checkout-form">
            @csrf

            <!-- 1. Pemilihan Cabang -->
            <section class="mb-8 border-b border-slate-100 pb-8" aria-labelledby="branch-selection-title">
                <h2 id="branch-selection-title" class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <i class="bi bi-geo-alt text-teal-700"></i> 1. Pilih Cabang Pengambilan / Kunjungan
                </h2>
                <p class="mt-1 text-sm text-slate-500">Pilih cabang Optik Gumelar yang ingin Anda tuju. Anda juga dapat menggunakan lokasi otomatis untuk melihat cabang terdekat.</p>
                <input type="hidden" name="buyer_latitude" id="buyer-latitude" value="{{ old('buyer_latitude', '-6.934') }}">
                <input type="hidden" name="buyer_longitude" id="buyer-longitude" value="{{ old('buyer_longitude', '107.72') }}">

                <div class="mt-4 flex items-center gap-3">
                    <button type="button" id="locate-button" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-slate-50 px-4 py-2 text-xs font-bold text-slate-700 hover:bg-teal-50 hover:text-teal-700 hover:border-teal-600 transition">
                        <i class="bi bi-crosshair"></i>
                        <span>Deteksi Jarak Otomatis (GPS)</span>
                    </button>
                    <span id="location-status" class="text-xs text-slate-500">Atau langsung klik salah satu cabang di bawah.</span>
                </div>

                <div id="branch-options" class="mt-4 grid gap-3 sm:grid-cols-2">
                    @foreach($branches as $id => $branch)
                        <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-teal-600 has-[:checked]:border-teal-700 has-[:checked]:bg-teal-50/50">
                            <input type="radio" name="branch_id" value="{{ $id }}" class="mt-1 h-4 w-4 accent-teal-700" {{ old('branch_id') == $id ? 'checked' : '' }} required>
                            <div>
                                <span class="block font-bold text-slate-900">{{ $branch['name'] }}</span>
                                <span class="mt-1 block text-xs text-slate-500">{{ $branch['address'] }}</span>
                                <span class="mt-1 block text-xs font-semibold text-teal-700"><i class="bi bi-telephone me-1"></i>{{ $branch['phone'] }}</span>
                            </div>
                        </label>
                    @endforeach
                </div>
            </section>

            <!-- 2. Rencana Kunjungan ke Toko -->
            <section class="mb-8 border-b border-slate-100 pb-8">
                <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <i class="bi bi-calendar-event text-teal-700"></i> 2. Rencana Kedatangan ke Toko
                </h2>
                <p class="mt-1 text-sm text-slate-500">Beritahu kami hari, tanggal, dan jam perkiraan Anda akan berkunjung ke toko kami untuk fitting frame / pemeriksaan mata.</p>

                <div class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="planned_visit_day" class="block text-xs font-bold text-slate-700 uppercase mb-1">Hari Kunjungan</label>
                        <select name="planned_visit_day" id="planned_visit_day" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-teal-600 focus:outline-none" required>
                            <option value="">Pilih Hari</option>
                            @foreach(['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'] as $day)
                                <option value="{{ $day }}" {{ old('planned_visit_day') == $day ? 'selected' : '' }}>{{ $day }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="planned_visit_date" class="block text-xs font-bold text-slate-700 uppercase mb-1">Tanggal Kunjungan</label>
                        <input type="date" name="planned_visit_date" id="planned_visit_date" min="{{ date('Y-m-d') }}" value="{{ old('planned_visit_date', date('Y-m-d')) }}" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-teal-600 focus:outline-none" required>
                    </div>

                    <div>
                        <label for="planned_visit_time" class="block text-xs font-bold text-slate-700 uppercase mb-1">Jam Kedatangan</label>
                        <input type="time" name="planned_visit_time" id="planned_visit_time" value="{{ old('planned_visit_time', '10:00') }}" class="w-full rounded-xl border border-slate-200 px-3 py-2.5 text-sm focus:border-teal-600 focus:outline-none" required>
                    </div>
                </div>
            </section>

            <!-- 3. Metode Pembayaran -->
            <section class="mb-8 border-b border-slate-100 pb-8">
                <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <i class="bi bi-credit-card text-teal-700"></i> 3. Metode Pembayaran
                </h2>
                <p class="mt-1 text-sm text-slate-500">Pilih bagaimana Anda ingin menyelesaikan transaksi pesanan ini.</p>

                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <!-- Opsi Bayar di Toko -->
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-teal-600 has-[:checked]:border-teal-700 has-[:checked]:bg-teal-50/50">
                        <input type="radio" name="payment_method" value="bayar_di_toko" class="mt-1 h-4 w-4 accent-teal-700" {{ old('payment_method', 'bayar_di_toko') === 'bayar_di_toko' ? 'checked' : '' }} onchange="togglePaymentSection(this.value)">
                        <div>
                            <span class="block font-bold text-slate-900 flex items-center gap-1.5"><i class="bi bi-shop text-teal-700"></i> Bayar di Toko (Tunai)</span>
                            <span class="mt-1 block text-xs text-slate-500">Bayar langsung saat Anda datang ke cabang pilihan. Pesanan berstatus pending dan dapat di-ACC kasir saat kedatangan.</span>
                        </div>
                    </label>

                    <!-- Opsi Transfer QRIS -->
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-teal-600 has-[:checked]:border-teal-700 has-[:checked]:bg-teal-50/50">
                        <input type="radio" name="payment_method" value="qris" class="mt-1 h-4 w-4 accent-teal-700" {{ old('payment_method') === 'qris' ? 'checked' : '' }} onchange="togglePaymentSection(this.value)">
                        <div>
                            <span class="block font-bold text-slate-900 flex items-center gap-1.5"><i class="bi bi-qr-code text-teal-700"></i> Transfer via QRIS</span>
                            <span class="mt-1 block text-xs text-slate-500">Scan QRIS instan dari GoPay, OVO, Dana, BCA, Mandiri, dll. Unggah bukti pembayaran di sini atau nanti.</span>
                        </div>
                    </label>
                </div>

                <!-- Bagian Detail QRIS (Tampil jika QRIS dipilih) -->
                <div id="qris-box" class="{{ old('payment_method') === 'qris' ? '' : 'hidden' }} mt-6 rounded-2xl border border-teal-200 bg-teal-50/40 p-6">
                    <div class="flex flex-col sm:flex-row items-center gap-6">
                        <!-- QR Code Dummy / Mockup -->
                        <div class="w-48 h-48 bg-white p-3 rounded-2xl shadow-sm border border-slate-200 flex flex-col items-center justify-center text-center shrink-0">
                            <!-- SVG QR Pattern -->
                            <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=OptikGumelar-TRX-{{ $total }}" alt="QRIS Optik Gumelar" class="w-36 h-36 object-contain">
                            <span class="mt-2 text-[10px] font-bold text-slate-500 tracking-wider">QRIS GUMELAR</span>
                        </div>

                        <div class="space-y-3">
                            <div>
                                <span class="text-xs font-bold text-teal-700 uppercase">Transfer Tepat Sesuai Nominal</span>
                                <h3 class="text-2xl font-black text-slate-900">Rp {{ number_format($total, 0, ',', '.') }}</h3>
                                <p class="text-xs text-slate-600 mt-1">Scan kode QR di atas menggunakan aplikasi M-Banking atau E-Wallet apa pun yang mendukung QRIS nasional.</p>
                            </div>

                            <div class="pt-2">
                                <label for="payment_receipt" class="block text-xs font-bold text-slate-800 uppercase mb-1">
                                    Upload Bukti Pembayaran <span class="text-slate-400 font-normal">(Bisa sekarang atau nanti di menu pesanan)</span>
                                </label>
                                <input type="file" name="payment_receipt" id="payment_receipt" accept="image/*" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-teal-700 file:text-white hover:file:bg-teal-800 file:cursor-pointer">
                            </div>

                            <p class="text-[11px] text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-2.5">
                                <i class="bi bi-info-circle me-1"></i> Catatan: Jika saat ini belum menyelesaikan pembayaran, pesanan Anda tetap tersimpan dengan status <strong>Pending</strong> dan dapat dibayar nanti atau diubah metodenya saat di toko.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 4. Catatan Tambahan & Persetujuan -->
            <div class="mb-6">
                <label for="notes" class="block text-sm font-semibold text-slate-700">Catatan Pesanan <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="notes" name="notes" rows="3" maxlength="500" class="mt-2 w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-teal-600 focus:outline-none" placeholder="Tuliskan ukuran resep kacamata atau catatan khusus lainnya...">{{ old('notes') }}</textarea>
            </div>

            <label class="flex items-start gap-3 text-sm text-slate-600 bg-slate-50 p-4 rounded-xl border border-slate-200">
                <input type="checkbox" name="terms" value="1" required class="mt-1 h-4 w-4 rounded border-slate-300 text-teal-700 focus:ring-teal-500" {{ old('terms') ? 'checked' : '' }}>
                <span>Saya memastikan data pesanan dan jadwal kunjungan sudah benar serta siap datang ke toko untuk fitting atau konfirmasi lebih lanjut.</span>
            </label>

            <button type="submit" id="confirm-order" class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-teal-700 px-5 py-3.5 text-base font-bold text-white hover:bg-teal-800 transition shadow-md">
                <i class="bi bi-check2-circle text-lg"></i> Konfirmasi dan Buat Pesanan
            </button>
        </form>
    </div>
</div>

<script>
    function togglePaymentSection(val) {
        const box = document.getElementById('qris-box');
        if (val === 'qris') {
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    // Mengisi hari otomatis jika tanggal diubah
    const dateInput = document.getElementById('planned_visit_date');
    const daySelect = document.getElementById('planned_visit_day');
    const indonesianDays = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    dateInput.addEventListener('change', function() {
        if (this.value) {
            const date = new Date(this.value);
            const dayName = indonesianDays[date.getDay()];
            if (dayName) {
                daySelect.value = dayName;
            }
        }
    });

    // Inisialisasi otomatis jika belum ada hari
    if (!daySelect.value && dateInput.value) {
        const initialDate = new Date(dateInput.value);
        const dayName = indonesianDays[initialDate.getDay()];
        if (dayName) daySelect.value = dayName;
    }
</script>
@endsection

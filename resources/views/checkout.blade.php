@extends('layouts.landlayout')

@section('content')
<div class="mx-auto max-w-4xl px-4 sm:px-6 py-10 lg:px-8 safe-floating-cart-padding">
    <div class="mb-8">
        <p class="mb-2 text-xs sm:text-sm font-bold uppercase tracking-[.18em] text-teal-700">Checkout Pesanan</p>
        <h1 class="text-2xl sm:text-3xl font-bold text-slate-900">Konfirmasi & Pembayaran</h1>
        <p class="mt-2 text-sm sm:text-base text-slate-600">Pilih cabang terdekat, atur jadwal kunjungan, dan tentukan metode pembayaran yang Anda inginkan.</p>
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
                <p class="mt-1 text-sm text-slate-600">Pilih cabang Optik Gumelar yang ingin Anda tuju. Gunakan deteksi lokasi untuk mengurutkan cabang dari yang terdekat dengan posisi Anda.</p>
                <input type="hidden" name="buyer_latitude" id="buyer-latitude" value="{{ old('buyer_latitude', '-6.934') }}">
                <input type="hidden" name="buyer_longitude" id="buyer-longitude" value="{{ old('buyer_longitude', '107.72') }}">

                <div class="mt-4 flex flex-col sm:flex-row sm:items-center gap-3">
                    <button type="button" id="locate-button" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border-2 border-teal-700 bg-[#f0f8f5] px-4 py-2.5 text-xs sm:text-sm font-bold text-teal-800 hover:bg-teal-700 hover:text-white transition shadow-sm">
                        <i class="bi bi-crosshair"></i>
                        <span>Deteksi Lokasi &amp; Cabang Terdekat (GPS)</span>
                    </button>
                    <p id="location-status" class="text-xs sm:text-sm text-slate-600 mb-0" role="status" aria-live="polite">
                        Klik tombol di samping untuk menampilkan jarak ke setiap cabang, atau pilih manual di bawah.
                    </p>
                </div>

                <div id="branch-options" class="mt-4 grid gap-3 sm:grid-cols-2" role="radiogroup" aria-labelledby="branch-selection-title">
                    @foreach($branches as $id => $branch)
                        <label
                            class="branch-card relative flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-white p-4 transition hover:border-teal-600 has-[:checked]:border-teal-700 has-[:checked]:bg-teal-50/50"
                            data-branch-code="{{ $id }}"
                            data-branch-name="{{ $branch['name'] }}"
                            data-latitude="{{ $branch['latitude'] ?? '' }}"
                            data-longitude="{{ $branch['longitude'] ?? '' }}"
                        >
                            <input type="radio" name="branch_id" value="{{ $id }}" class="mt-1 h-4 w-4 shrink-0 accent-teal-700" {{ old('branch_id') == $id ? 'checked' : '' }} required>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-bold text-slate-900">{{ $branch['name'] }}</span>
                                    <span class="nearest-branch-badge hidden items-center gap-1 rounded-full bg-teal-700 px-2.5 py-0.5 text-[11px] font-bold text-white shadow-xs" hidden>
                                        <i class="bi bi-stars"></i> <span class="nearest-branch-text">Terdekat</span>
                                    </span>
                                </div>
                                <span class="mt-1 block text-xs text-slate-600">{{ $branch['address'] }}</span>
                                <span class="mt-1 block text-xs font-semibold text-teal-700"><i class="bi bi-telephone me-1"></i>{{ $branch['phone'] }}</span>
                                <span class="branch-distance-badge hidden mt-2 items-center gap-1 rounded-lg bg-[#e4f2ed] px-2.5 py-1 text-xs font-bold text-teal-800" hidden>
                                    <i class="bi bi-signpost-2"></i> <span class="branch-distance-text"></span>
                                </span>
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

            <div class="mt-6 flex flex-col sm:flex-row gap-3">
                <a href="{{ route('cart.index') }}" class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-xl border-2 border-teal-700 bg-white px-5 py-3 text-sm font-bold text-teal-700 hover:bg-teal-50 transition no-underline sm:w-auto">
                    <i class="bi bi-arrow-left"></i> <span>Kembali ke Keranjang</span>
                </a>
                <button type="submit" id="confirm-order" class="inline-flex min-h-[48px] flex-1 items-center justify-center gap-2 rounded-xl bg-teal-700 px-5 py-3.5 text-base font-bold text-white hover:bg-teal-800 transition shadow-md">
                    <i class="bi bi-check2-circle text-lg"></i> <span>Konfirmasi dan Buat Pesanan</span>
                </button>
            </div>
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

    // Deteksi Lokasi & Cabang Terdekat (Haversine)
    (function () {
        const locateButton = document.getElementById('locate-button');
        const locationStatus = document.getElementById('location-status');
        const branchOptions = document.getElementById('branch-options');
        const latitudeInput = document.getElementById('buyer-latitude');
        const longitudeInput = document.getElementById('buyer-longitude');

        if (!locateButton || !branchOptions) return;

        function calculateDistanceKm(userLat, userLng, branchLat, branchLng) {
            const toRad = (deg) => (deg * Math.PI) / 180;
            const dLat = toRad(branchLat - userLat);
            const dLng = toRad(branchLng - userLng);
            const a =
                Math.sin(dLat / 2) ** 2 +
                Math.cos(toRad(userLat)) * Math.cos(toRad(branchLat)) * Math.sin(dLng / 2) ** 2;
            return 6371 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        }

        function formatDistanceShort(distanceKm) {
            if (!Number.isFinite(distanceKm)) return '';
            if (distanceKm < 1) {
                const meters = Math.round(distanceKm * 1000);
                return `${meters.toLocaleString('id-ID')} m`;
            }
            return `${distanceKm.toFixed(2).replace('.', ',')} km`;
        }

        function formatDistanceLabel(distanceKm) {
            if (!Number.isFinite(distanceKm)) return '';
            if (distanceKm < 1) {
                const meters = Math.round(distanceKm * 1000);
                return `${meters.toLocaleString('id-ID')} m (${distanceKm.toFixed(2).replace('.', ',')} km)`;
            }
            return `${distanceKm.toFixed(2).replace('.', ',')} km`;
        }

        function showBadge(el) {
            if (!el) return;
            el.hidden = false;
            el.classList.remove('hidden');
            el.classList.add('inline-flex');
        }

        function hideBadge(el) {
            if (!el) return;
            el.hidden = true;
            el.classList.add('hidden');
            el.classList.remove('inline-flex');
        }

        function updateBranchDistances(userLat, userLng) {
            const cards = Array.from(branchOptions.querySelectorAll('.branch-card'));
            const scored = cards.map((card) => {
                const bLat = parseFloat(card.dataset.latitude);
                const bLng = parseFloat(card.dataset.longitude);
                const distance = Number.isFinite(bLat) && Number.isFinite(bLng)
                    ? calculateDistanceKm(userLat, userLng, bLat, bLng)
                    : Number.POSITIVE_INFINITY;
                return { card, distance };
            });

            scored.sort((a, b) => a.distance - b.distance);

            const hasUserSelection = Boolean(branchOptions.querySelector('input[name="branch_id"]:checked'));

            scored.forEach(({ card, distance }, index) => {
                const nearestBadge = card.querySelector('.nearest-branch-badge');
                const nearestText = card.querySelector('.nearest-branch-text');
                const distanceBadge = card.querySelector('.branch-distance-badge');
                const distanceText = card.querySelector('.branch-distance-text');
                const radio = card.querySelector('input[name="branch_id"]');

                if (Number.isFinite(distance) && distanceBadge && distanceText) {
                    distanceText.textContent = `${formatDistanceLabel(distance)} dari lokasi Anda`;
                    showBadge(distanceBadge);
                } else {
                    hideBadge(distanceBadge);
                }

                if (index === 0 && Number.isFinite(distance)) {
                    if (nearestText) {
                        nearestText.textContent = `Terdekat · ${formatDistanceShort(distance)}`;
                    }
                    showBadge(nearestBadge);
                    card.classList.add('ring-2', 'ring-teal-600/30', 'border-teal-600');
                    if (!hasUserSelection && radio) {
                        radio.checked = true;
                    }
                } else {
                    hideBadge(nearestBadge);
                    card.classList.remove('ring-2', 'ring-teal-600/30');
                }

                branchOptions.appendChild(card);
            });

            const closest = scored[0];
            if (closest && Number.isFinite(closest.distance)) {
                const closestName = closest.card.dataset.branchName || 'Cabang terdekat';
                locationStatus.innerHTML = `<span class="font-semibold text-teal-800"><i class="bi bi-check-circle-fill me-1"></i>Lokasi ditemukan! Cabang terdekat: <strong>${closestName}</strong> (${formatDistanceLabel(closest.distance)}).</span>`;
            }
        }

        function requestGeolocation(isSilent) {
            if (!navigator.geolocation) {
                locationStatus.innerHTML = '<span class="text-rose-700 font-semibold"><i class="bi bi-exclamation-circle me-1"></i>Browser Anda tidak mendukung deteksi lokasi otomatis. Silakan pilih cabang secara manual.</span>';
                return;
            }

            if (!isSilent) {
                locateButton.disabled = true;
                locateButton.innerHTML = '<i class="bi bi-arrow-repeat animate-spin"></i><span>Mendeteksi lokasi...</span>';
                locationStatus.innerHTML = '<span class="text-slate-600">Meminta izin lokasi perangkat Anda...</span>';
            } else {
                locationStatus.innerHTML = '<span class="text-slate-600"><i class="bi bi-geo-alt me-1"></i>Mendeteksi lokasi terdekat dari posisi Anda...</span>';
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const { latitude, longitude } = position.coords;
                    latitudeInput.value = latitude;
                    longitudeInput.value = longitude;
                    updateBranchDistances(latitude, longitude);
                    locateButton.disabled = false;
                    locateButton.innerHTML = '<i class="bi bi-crosshair"></i><span>Perbarui Lokasi Terdekat</span>';
                },
                (error) => {
                    if (isSilent) {
                        locationStatus.innerHTML = '<span class="text-slate-600"><i class="bi bi-info-circle me-1"></i>Klik <strong>Deteksi Lokasi &amp; Cabang Terdekat (GPS)</strong> untuk melihat jarak dalam km/m, atau pilih cabang secara manual.</span>';
                    } else {
                        const message = error.code === error.PERMISSION_DENIED
                            ? 'Akses lokasi ditolak. Izinkan lokasi di browser jika ingin menghitung jarak, atau pilih cabang secara manual.'
                            : 'Lokasi tidak dapat ditemukan. Periksa GPS atau koneksi, lalu coba lagi atau pilih cabang manual.';
                        locationStatus.innerHTML = `<span class="text-rose-700 font-semibold"><i class="bi bi-exclamation-triangle me-1"></i>${message}</span>`;
                    }
                    locateButton.disabled = false;
                    locateButton.innerHTML = '<i class="bi bi-crosshair"></i><span>Deteksi Lokasi &amp; Cabang Terdekat (GPS)</span>';
                },
                { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 }
            );
        }

        locateButton.addEventListener('click', () => requestGeolocation(false));

        // Langsung deteksi lokasi saat halaman Checkout dibuka
        requestGeolocation(true);
    })();
</script>
@endsection

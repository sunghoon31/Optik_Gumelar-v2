<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Frame;
use App\Models\Order;
use App\Models\StockLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchStockOrderFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_checkout_records_schedule_and_payment_method_without_early_stock_deduction(): void
    {
        $branch = Branch::create([
            'code' => 'ciburaleng',
            'name' => 'Cabang Ciburaleng',
            'address' => 'Jl. Ciburaleng No. 12',
            'phone' => '081234567890',
            'latitude' => -6.9341,
            'longitude' => 107.7214,
        ]);

        $frame = Frame::create([
            'name' => 'Frame Uji Cabang',
            'category' => 'Premium',
            'brand' => 'Gumelar Eyewear',
            'model' => 'GM-01',
            'price' => 250000,
            'stock' => 20,
        ]);

        $branchStock = BranchStock::create([
            'branch_id' => $branch->id,
            'product_type' => 'frame',
            'product_id' => $frame->id,
            'stock' => 15,
        ]);

        $customer = User::factory()->create(['role' => 'PELANGGAN']);

        // 1. Pelanggan melakukan checkout dengan jadwal dan metode bayar QRIS
        $response = $this->actingAs($customer)
            ->withSession([
                'cart' => [
                    'frame_' . $frame->id => [
                        'product_type' => 'frame',
                        'product_id' => $frame->id,
                        'product_key' => 'frame-uji-cabang',
                        'name' => 'Frame Uji Cabang',
                        'category' => 'Frame',
                        'price' => 250000,
                        'quantity' => 2,
                    ]
                ]
            ])
            ->post('/checkout', [
                'terms' => '1',
                'branch_id' => 'ciburaleng',
                'buyer_latitude' => -6.9340,
                'buyer_longitude' => 107.7210,
                'planned_visit_day' => 'Senin',
                'planned_visit_date' => now()->addDays(2)->toDateString(),
                'planned_visit_time' => '14:30',
                'payment_method' => 'qris',
                'notes' => 'Fitting lensa anti radiasi',
            ]);

        // Sesi checkout berhasil dan pesanan terbentuk
        $this->assertDatabaseHas('orders', [
            'user_id' => $customer->id,
            'branch_id' => 'ciburaleng',
            'status' => 'pending',
            'payment_method' => 'qris',
            'stock_deducted' => false,
        ]);

        // Verifikasi stok fisik BELUM berkurang selama status masih pending
        $this->assertSame(15, $branchStock->fresh()->stock);
        $this->assertSame(20, $frame->fresh()->stock);
    }

    public function test_customer_can_cancel_pending_order_and_stock_remains_safe(): void
    {
        $branch = Branch::create([
            'code' => 'cinunuk',
            'name' => 'Cabang Cinunuk',
            'address' => 'Jl. Cinunuk No. 88',
            'phone' => '081234567891',
            'latitude' => -6.9394,
            'longitude' => 107.7386,
        ]);

        $customer = User::factory()->create(['role' => 'PELANGGAN']);

        $order = Order::create([
            'user_id' => $customer->id,
            'product_type' => 'frame',
            'product_id' => 1,
            'quantity' => 1,
            'total_price' => 150000,
            'branch_id' => 'cinunuk',
            'status' => 'pending',
            'stock_deducted' => false,
        ]);

        // Pelanggan membatalkan pesanan mandiri
        $response = $this->actingAs($customer)->patch('/orders/' . $order->id . '/cancel');

        $response->assertRedirect('/orders');
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'batal',
            'stock_deducted' => false,
        ]);
    }

    public function test_employee_completing_order_deducts_branch_stock_and_logs_audit(): void
    {
        $branch = Branch::create([
            'code' => 'cibiru',
            'name' => 'Cabang Cibiru',
            'address' => 'Jl. Raya Cibiru No. 45',
            'phone' => '081234567892',
            'latitude' => -6.9288,
            'longitude' => 107.7155,
        ]);

        $employee = User::factory()->create([
            'role' => 'KARYAWAN',
            'branch_id' => $branch->id,
        ]);

        $frame = Frame::create([
            'name' => 'Frame Pilot Titanium',
            'category' => 'Premium',
            'brand' => 'Gumelar',
            'price' => 300000,
            'stock' => 8,
        ]);

        $branchStock = BranchStock::create([
            'branch_id' => $branch->id,
            'product_type' => 'frame',
            'product_id' => $frame->id,
            'stock' => 8,
        ]);

        $order = Order::create([
            'user_id' => $employee->id,
            'product_type' => 'frame',
            'product_id' => $frame->id,
            'quantity' => 2,
            'total_price' => 600000,
            'branch_id' => 'cibiru',
            'status' => 'pending',
            'stock_deducted' => false,
            'transaction_code' => 'TRX-TEST-001',
        ]);

        // Karyawan mengubah status pesanan ke 'selesai'
        $response = $this->actingAs($employee)->patch('/orders/' . $order->id . '/status', [
            'status' => 'selesai',
        ]);

        $response->assertRedirect('/orders');

        // 1. Status pesanan menjadi selesai dan stock_deducted menjadi true
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'selesai',
            'payment_status' => 'paid',
            'stock_deducted' => true,
        ]);

        // 2. Stok cabang Cibiru terpotong dari 8 menjadi 6 (8 - 2)
        $this->assertSame(6, $branchStock->fresh()->stock);

        // 3. Stok agregat produk induk tersinkron dari 8 menjadi 6
        $this->assertSame(6, $frame->fresh()->stock);

        // 4. Riwayat mutasi stok tercatat rapi di tabel stock_logs
        $this->assertDatabaseHas('stock_logs', [
            'branch_id' => $branch->id,
            'product_type' => 'frame',
            'product_id' => $frame->id,
            'type' => 'OUT',
            'quantity' => 2,
            'stock_before' => 8,
            'stock_after' => 6,
            'user_id' => $employee->id,
        ]);
    }

    public function test_branch_employee_only_sees_and_manages_own_branch_orders_while_admin_manages_all(): void
    {
        $cinunuk = Branch::create([
            'code' => 'cinunuk',
            'name' => 'Optik Gumelar Cinunuk',
            'address' => 'Jl. Cinunuk',
            'phone' => '0811111111',
            'latitude' => -6.9394,
            'longitude' => 107.7386,
        ]);
        $cibiru = Branch::create([
            'code' => 'cibiru',
            'name' => 'Optik Gumelar Cibiru',
            'address' => 'Jl. Cibiru',
            'phone' => '0822222222',
            'latitude' => -6.9288,
            'longitude' => 107.7155,
        ]);

        $frame = Frame::create([
            'name' => 'Frame Uji Isolasi',
            'category' => 'Umum',
            'price' => 200000,
            'stock' => 10,
        ]);
        BranchStock::create(['branch_id' => $cinunuk->id, 'product_type' => 'frame', 'product_id' => $frame->id, 'stock' => 5]);
        BranchStock::create(['branch_id' => $cibiru->id, 'product_type' => 'frame', 'product_id' => $frame->id, 'stock' => 5]);

        $admin = User::factory()->create(['role' => 'ADMIN']);
        $empCinunuk = User::factory()->create(['role' => 'KARYAWAN', 'branch_id' => $cinunuk->id]);
        $customer = User::factory()->create(['role' => 'PELANGGAN']);

        $orderCinunuk = Order::create([
            'user_id' => $customer->id,
            'product_type' => 'frame',
            'product_id' => $frame->id,
            'product_name' => 'Frame Uji Isolasi',
            'quantity' => 1,
            'total_price' => 200000,
            'branch_id' => 'cinunuk',
            'branch_name' => $cinunuk->name,
            'transaction_code' => 'TRX-CINUNUK-01',
            'status' => 'pending',
            'stock_deducted' => false,
        ]);
        $orderCibiru = Order::create([
            'user_id' => $customer->id,
            'product_type' => 'frame',
            'product_id' => $frame->id,
            'product_name' => 'Frame Uji Isolasi',
            'quantity' => 1,
            'total_price' => 200000,
            'branch_id' => 'cibiru',
            'branch_name' => $cibiru->name,
            'transaction_code' => 'TRX-CIBIRU-01',
            'status' => 'pending',
            'stock_deducted' => false,
        ]);

        // Karyawan Cinunuk hanya melihat pesanan Cinunuk di /orders, /kasir, dan /dashboard
        $this->actingAs($empCinunuk)->get('/orders')
            ->assertOk()
            ->assertSee('TRX-CINUNUK-01')
            ->assertDontSee('TRX-CIBIRU-01');

        $this->actingAs($empCinunuk)->get('/kasir?tab=pesanan')
            ->assertOk()
            ->assertSee('TRX-CINUNUK-01')
            ->assertDontSee('TRX-CIBIRU-01');

        $this->actingAs($empCinunuk)->get('/dashboard')
            ->assertOk()
            ->assertSee('TRX-CINUNUK-01')
            ->assertSee('ACC')
            ->assertDontSee('TRX-CIBIRU-01');

        // Karyawan Cinunuk ditolak (403) jika mencoba memproses atau mengakses faktur pesanan Cibiru
        $this->actingAs($empCinunuk)->patch("/orders/{$orderCibiru->id}/status", ['status' => 'selesai'])->assertForbidden();
        $this->actingAs($empCinunuk)->patch("/orders/{$orderCibiru->id}/verify-payment", ['payment_action' => 'approve'])->assertForbidden();
        $this->actingAs($empCinunuk)->get("/orders/{$orderCibiru->id}/invoice")->assertForbidden();

        // Admin dapat melihat kedua cabang dan meng-ACC pesanan Cibiru dari dashboard
        $this->actingAs($admin)->get('/orders')
            ->assertOk()
            ->assertSee('TRX-CINUNUK-01')
            ->assertSee('TRX-CIBIRU-01');

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('TRX-CINUNUK-01')
            ->assertSee('TRX-CIBIRU-01');

        $this->actingAs($admin)->patch("/orders/{$orderCibiru->id}/status", [
            'status' => 'selesai',
            'redirect_to' => '/dashboard',
        ])->assertRedirect('/dashboard');

        $this->assertDatabaseHas('orders', [
            'id' => $orderCibiru->id,
            'status' => 'selesai',
            'payment_status' => 'paid',
            'stock_deducted' => true,
        ]);
    }

    public function test_staff_can_verify_qris_payment_and_customer_cannot_update_order_status(): void
    {
        $branch = Branch::create([
            'code' => 'ciburaleng',
            'name' => 'Optik Gumelar Ciburaleng',
            'address' => 'Jl. Ciburaleng',
            'phone' => '0833333333',
            'latitude' => -6.9662,
            'longitude' => 107.8181,
        ]);

        $frame = Frame::create([
            'name' => 'Frame QRIS',
            'category' => 'Premium',
            'price' => 250000,
            'stock' => 4,
        ]);
        BranchStock::create(['branch_id' => $branch->id, 'product_type' => 'frame', 'product_id' => $frame->id, 'stock' => 4]);

        $employee = User::factory()->create(['role' => 'KARYAWAN', 'branch_id' => $branch->id]);
        $customer = User::factory()->create(['role' => 'PELANGGAN']);

        $order = Order::create([
            'user_id' => $customer->id,
            'product_type' => 'frame',
            'product_id' => $frame->id,
            'product_name' => 'Frame QRIS',
            'quantity' => 1,
            'total_price' => 250000,
            'branch_id' => 'ciburaleng',
            'transaction_code' => 'TRX-QRIS-01',
            'status' => 'pending',
            'payment_method' => 'qris',
            'payment_status' => 'pending',
            'stock_deducted' => false,
        ]);

        // Pelanggan dilarang mengubah status pesanan atau memverifikasi pembayaran sendiri
        $this->actingAs($customer)->patch("/orders/{$order->id}/status", ['status' => 'selesai'])->assertForbidden();
        $this->actingAs($customer)->patch("/orders/{$order->id}/verify-payment", ['payment_action' => 'approve'])->assertForbidden();

        // Karyawan cabang memverifikasi pembayaran QRIS dari tab Pesanan di Kasir
        $redirectTarget = route('cashier.index', ['branch_id' => $branch->id, 'tab' => 'pesanan'], false);
        $this->actingAs($employee)->patch("/orders/{$order->id}/verify-payment", [
            'payment_action' => 'approve',
            'redirect_to' => $redirectTarget,
        ])->assertRedirect($redirectTarget);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'pending',
            'payment_status' => 'paid',
            'stock_deducted' => false,
        ]);

        // Karyawan cabang meng-ACC pesanan menjadi selesai dari Kasir
        $this->actingAs($employee)->patch("/orders/{$order->id}/status", [
            'status' => 'selesai',
            'redirect_to' => $redirectTarget,
        ])->assertRedirect($redirectTarget);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'selesai',
            'payment_status' => 'paid',
            'stock_deducted' => true,
        ]);
    }
}

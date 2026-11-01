<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Frame;
use App\Models\Lens;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductStockVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_does_not_see_inventory_details_in_catalog_cart_or_checkout(): void
    {
        $customer = User::factory()->create(['role' => 'PELANGGAN']);
        $this->createCatalogProducts();

        foreach (['/produk/frame', '/produk/lensa', '/produk/aksesoris'] as $url) {
            $this->actingAs($customer)
                ->get($url)
                ->assertOk()
                ->assertDontSee('Lihat detail stok')
                ->assertDontSee('Detail Stok')
                ->assertDontSee('Stok: 10');
        }

        $cartItem = [
            'product_type' => 'frame',
            'product_key' => 'classic-round-tr90',
            'name' => 'Classic Round TR90',
            'category' => 'Pria',
            'price' => 350000,
            'quantity' => 1,
        ];

        $this->actingAs($customer)
            ->withSession(['cart' => ['frame-classic-round-tr90' => $cartItem]])
            ->get(route('cart.index'))
            ->assertOk()
            ->assertDontSee('Lihat detail stok');

        $this->actingAs($customer)
            ->withSession(['direct_buy' => $cartItem])
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertDontSee('Lihat detail stok');
    }

    public function test_admin_and_employee_can_see_inventory_details(): void
    {
        $this->createCatalogProducts();

        foreach (['ADMIN', 'KARYAWAN'] as $role) {
            $staff = User::factory()->create(['role' => $role]);

            foreach (['/produk/frame', '/produk/lensa', '/produk/aksesoris'] as $url) {
                $this->actingAs($staff)
                    ->get($url)
                    ->assertOk()
                    ->assertSee('Lihat detail stok');
            }
        }
    }

    private function createCatalogProducts(): void
    {
        Frame::create([
            'catalog_key' => 'classic-round-tr90',
            'name' => 'Classic Round TR90',
            'category' => 'Pria',
            'price' => 350000,
            'stock' => 10,
        ]);

        Lens::create([
            'catalog_key' => 'single-vision-standard',
            'name' => 'Single Vision Standard',
            'category' => 'Lensa Resep',
            'price' => 150000,
            'stock' => 10,
        ]);

        Accessory::create([
            'catalog_key' => 'hard-case-kacamata',
            'name' => 'Hard Case Kacamata',
            'category' => 'Aksesoris',
            'price' => 75000,
            'stock' => 10,
        ]);
    }
}

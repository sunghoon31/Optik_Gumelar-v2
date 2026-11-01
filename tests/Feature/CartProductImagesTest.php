<?php

namespace Tests\Feature;

use App\Models\Accessory;
use App\Models\Lens;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartProductImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_displays_the_matching_image_for_frames_lenses_and_accessories(): void
    {
        $products = [
            ['type' => 'frame', 'key' => 'classic-round-tr90', 'image' => 'Classic Round TR90.jpeg'],
            ['type' => 'lens', 'key' => 'single-vision-standard', 'image' => 'Single Vision Standard.jpeg'],
            ['type' => 'accessory', 'key' => 'hard-case-kacamata', 'image' => 'Hard Case Kacamata.jpeg'],
        ];

        foreach ($products as $product) {
            $this->post('/keranjang/tambah', [
                'product_type' => $product['type'],
                'product_key' => $product['key'],
                'quantity' => 1,
            ])->assertRedirect();
        }

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee(asset('Classic Round TR90.jpeg'), false)
            ->assertSee(asset('Single Vision Standard.jpeg'), false)
            ->assertSee(asset('Hard Case Kacamata.jpeg'), false);
    }

    public function test_products_with_database_catalog_keys_can_be_added_by_id(): void
    {
        $lens = Lens::create([
            'catalog_key' => 'single-vision-standard',
            'name' => 'Single Vision Standard',
            'category' => 'Lensa Resep',
            'price' => 150000,
            'stock' => 10,
        ]);

        $accessory = Accessory::create([
            'catalog_key' => 'hard-case-kacamata',
            'name' => 'Hard Case Kacamata',
            'category' => 'Aksesoris',
            'price' => 75000,
            'stock' => 10,
        ]);

        $this->withHeaders(['Accept' => 'application/json'])
            ->post('/keranjang/tambah', [
                'product_type' => 'lens',
                'product_id' => $lens->id,
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJson(['cart_count' => 1]);

        $this->withHeaders(['Accept' => 'application/json'])
            ->post('/keranjang/tambah', [
                'product_type' => 'accessory',
                'product_id' => $accessory->id,
                'quantity' => 1,
            ])
            ->assertOk()
            ->assertJson(['cart_count' => 2]);

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee(asset('Single Vision Standard.jpeg'), false)
            ->assertSee(asset('Hard Case Kacamata.jpeg'), false);
    }

    public function test_lens_catalog_cart_form_submits_the_catalog_key(): void
    {
        $lens = Lens::create([
            'catalog_key' => 'single-vision-standard',
            'name' => 'Single Vision Standard',
            'category' => 'Lensa Resep',
            'price' => 150000,
            'stock' => 10,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'PELANGGAN']))
            ->get('/produk/lensa')
            ->assertOk()
            ->assertSee('name="product_key" value="single-vision-standard"', false);
    }
}

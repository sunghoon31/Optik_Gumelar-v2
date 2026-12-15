<?php

namespace Database\Seeders;

use App\Models\Accessory;
use App\Models\Branch;
use App\Models\BranchStock;
use App\Models\Frame;
use App\Models\Lens;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class BranchAndStockSeeder extends Seeder
{
    public function run(): void
    {
        $branchesData = [
            [
                'code' => 'ciburaleng',
                'name' => 'Optik Gumelar Ciburaleng',
                'phone' => '+62 822-1234-5678',
                'address' => 'Jalan Ciburaleng No. 12, Bandung',
                'latitude' => -6.9662878,
                'longitude' => 107.8181306,
            ],
            [
                'code' => 'cinunuk',
                'name' => 'Optik Gumelar Cinunuk',
                'phone' => '+62 822-2345-6789',
                'address' => 'Jalan Cinunuk No. 45, Bandung',
                'latitude' => -6.9394172,
                'longitude' => 107.7386285,
            ],
            [
                'code' => 'cibiru',
                'name' => 'Optik Gumelar Cibiru',
                'phone' => '+62 822-3456-7890',
                'address' => 'Jalan Raya Cibiru No. 88, Bandung',
                'latitude' => -6.9341978,
                'longitude' => 107.7173447,
            ],
            [
                'code' => 'cipacing',
                'name' => 'Optik Gumelar Cipacing',
                'phone' => '+62 822-4567-8901',
                'address' => 'Jalan Cipacing No. 33, Bandung',
                'latitude' => -6.9471867,
                'longitude' => 107.7589176,
            ],
        ];

        $branches = [];
        foreach ($branchesData as $data) {
            $branches[$data['code']] = Branch::updateOrCreate(
                ['code' => $data['code']],
                $data
            );
        }

        // Tautkan karyawan demo ke cabang cinunuk
        $cinunukBranch = $branches['cinunuk'] ?? null;
        if ($cinunukBranch) {
            User::where('email', 'karyawan@gmail.com')->update([
                'branch_id' => $cinunukBranch->id,
            ]);
        }

        // Akun staf khusus untuk masing-masing cabang
        $branchAccounts = [
            'ciburaleng' => [
                'name' => 'Karyawan Ciburaleng',
                'email' => 'ciburaleng@gmail.com',
                'password' => 'ciburaleng123',
            ],
            'cinunuk' => [
                'name' => 'Karyawan Cinunuk',
                'email' => 'cinunuk@gmail.com',
                'password' => 'cinunuk123',
            ],
            'cibiru' => [
                'name' => 'Karyawan Cibiru',
                'email' => 'cibiru@gmail.com',
                'password' => 'cibiru123',
            ],
            'cipacing' => [
                'name' => 'Karyawan Cipacing',
                'email' => 'cipacing@gmail.com',
                'password' => 'cipacing123',
            ],
        ];

        foreach ($branchAccounts as $code => $acc) {
            if (isset($branches[$code])) {
                User::updateOrCreate(
                    ['email' => $acc['email']],
                    [
                        'name' => $acc['name'],
                        'password' => Hash::make($acc['password']),
                        'role' => 'KARYAWAN',
                        'branch_id' => $branches[$code]->id,
                    ]
                );
            }
        }

        // Inisialisasi BranchStock untuk setiap produk
        $productTypes = [
            'frame' => Frame::all(),
            'lens' => Lens::all(),
            'accessory' => Accessory::all(),
        ];

        foreach ($productTypes as $type => $products) {
            foreach ($products as $product) {
                // Berikan variasi stok default realistis per cabang (total sekitar 10-25)
                $stockDistribution = [
                    'ciburaleng' => 5,
                    'cinunuk' => 8,
                    'cibiru' => 6,
                    'cipacing' => 7,
                ];

                $totalStock = 0;
                foreach ($branches as $code => $branch) {
                    $qty = $stockDistribution[$code] ?? 5;
                    BranchStock::updateOrCreate(
                        [
                            'branch_id' => $branch->id,
                            'product_type' => $type,
                            'product_id' => $product->id,
                        ],
                        [
                            'stock' => $qty,
                        ]
                    );
                    $totalStock += $qty;
                }

                // Sinkronkan total stok ke tabel produk induk
                $product->update(['stock' => $totalStock]);
            }
        }
    }
}


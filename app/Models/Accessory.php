<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Accessory extends Model
{
    use HasFactory;

    protected $fillable = [
        'catalog_key',
        'name',
        'category',
        'description',
        'price',
        'stock',
        'image',
    ];

    public function branchStocks(): HasMany
    {
        return $this->hasMany(BranchStock::class, 'product_id')->where('product_type', 'accessory');
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class, 'product_id')->where('product_type', 'accessory');
    }

    public function getStockForBranch(int $branchId): int
    {
        return (int) ($this->branchStocks->firstWhere('branch_id', $branchId)?->stock ?? 0);
    }

    public function syncTotalStock(): int
    {
        $total = (int) BranchStock::where('product_type', 'accessory')
            ->where('product_id', $this->id)
            ->sum('stock');

        $this->updateQuietly(['stock' => $total]);

        return $total;
    }
}

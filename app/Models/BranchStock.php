<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchStock extends Model
{
    use HasFactory;

    protected $fillable = [
        'branch_id',
        'product_type',
        'product_id',
        'stock',
    ];

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function getProductAttribute()
    {
        return match ($this->product_type) {
            'frame' => Frame::find($this->product_id),
            'lens' => Lens::find($this->product_id),
            'accessory' => Accessory::find($this->product_id),
            default => null,
        };
    }
}


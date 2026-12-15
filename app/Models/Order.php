<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'customer_name',
        'order_source',
        'cashier_id',
        'product_type',
        'product_id',
        'product_key',
        'product_name',
        'product_category',
        'transaction_code',
        'branch_id',
        'branch_name',
        'branch_distance_km',
        'buyer_latitude',
        'buyer_longitude',
        'customer_address',
        'customer_phone',
        'quantity',
        'planned_visit_day',
        'planned_visit_date',
        'planned_visit_time',
        'prescription',
        'notes',
        'status',
        'payment_method',
        'payment_status',
        'payment_receipt',
        'stock_deducted',
        'total_price',
    ];

    protected function casts(): array
    {
        return [
            'prescription' => 'array',
            'stock_deducted' => 'boolean',
        ];
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branchRecord()
    {
        return $this->belongsTo(Branch::class, 'branch_id', 'code');
    }

    public function lens()
    {
        return $this->belongsTo(Lens::class, 'product_id');
    }

    public function frame()
    {
        return $this->belongsTo(Frame::class, 'product_id');
    }

    public function accessory()
    {
        return $this->belongsTo(Accessory::class, 'product_id');
    }
}

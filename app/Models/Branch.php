<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'phone',
        'address',
        'latitude',
        'longitude',
    ];

    public function employees(): HasMany
    {
        return $this->hasMany(User::class, 'branch_id');
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(BranchStock::class, 'branch_id');
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class, 'branch_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'branch_id', 'code');
    }
}


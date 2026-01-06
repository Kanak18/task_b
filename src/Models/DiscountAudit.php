<?php

namespace TaskB\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DiscountAudit extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'discount_id',
        'action',
        'amount',
        'timestamp',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'timestamp' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }
}
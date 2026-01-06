<?php

namespace TaskB\UserDiscounts\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class UserDiscount extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'discount_id',
        'assigned_at',
        'revoked_at',
        'usage_count',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class); // assuming standard User model
    }

    public function discount()
    {
        return $this->belongsTo(Discount::class);
    }

    public function audits()
    {
        return $this->hasMany(DiscountAudit::class, 'user_id', 'user_id')
                    ->where('discount_id', $this->discount_id);
    }

    public function isRevoked()
    {
        return !is_null($this->revoked_at);
    }

    public function canUse()
    {
        return !$this->isRevoked() && $this->discount->isActive() &&
               (is_null($this->discount->usage_cap) || $this->usage_count < $this->discount->usage_cap);
    }
}
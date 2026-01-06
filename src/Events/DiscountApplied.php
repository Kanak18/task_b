<?php

namespace TaskB\UserDiscounts\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DiscountApplied
{
    use Dispatchable, SerializesModels;

    public $userId;
    public $discountId;
    public $amount;

    public function __construct($userId, $discountId, $amount)
    {
        $this->userId = $userId;
        $this->discountId = $discountId;
        $this->amount = $amount;
    }
}
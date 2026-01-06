<?php

namespace TaskB\UserDiscounts\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class DiscountAssigned
{
    use Dispatchable, SerializesModels;

    public $userId;
    public $discountId;

    public function __construct($userId, $discountId)
    {
        $this->userId = $userId;
        $this->discountId = $discountId;
    }
}
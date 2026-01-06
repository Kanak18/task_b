<?php

namespace TaskB\UserDiscounts\Tests\Unit;

use TaskB\UserDiscounts\Models\Discount;
use TaskB\UserDiscounts\Models\UserDiscount;
use TaskB\UserDiscounts\Services\DiscountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DiscountServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $discountService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->discountService = new DiscountService();
    }

    /** @test */
    public function it_enforces_usage_cap_when_applying_discount()
    {
        // Create a discount with usage cap of 1
        $discount = Discount::create([
            'name' => 'Test Discount',
            'type' => 'fixed',
            'value' => 10.00,
            'is_active' => true,
            'usage_cap' => 1,
        ]);

        $userId = 1;

        // Assign discount to user
        $this->discountService->assign($userId, $discount->id);

        // Apply discount first time
        $discountAmount1 = $this->discountService->apply($userId, 100.00);
        $this->assertEquals(10.00, $discountAmount1);

        // Check usage count
        $userDiscount = UserDiscount::where('user_id', $userId)->where('discount_id', $discount->id)->first();
        $this->assertEquals(1, $userDiscount->usage_count);

        // Apply again, should not apply since cap reached
        $discountAmount2 = $this->discountService->apply($userId, 100.00);
        $this->assertEquals(0.00, $discountAmount2);

        // Usage count should still be 1
        $userDiscount->refresh();
        $this->assertEquals(1, $userDiscount->usage_count);
    }
}
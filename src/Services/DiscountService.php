<?php

namespace TaskB\UserDiscounts\Services;

use TaskB\UserDiscounts\Models\Discount;
use TaskB\UserDiscounts\Models\UserDiscount;
use TaskB\UserDiscounts\Models\DiscountAudit;
use TaskB\UserDiscounts\Events\DiscountAssigned;
use TaskB\UserDiscounts\Events\DiscountRevoked;
use TaskB\UserDiscounts\Events\DiscountApplied;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;

class DiscountService
{
    public function assign($userId, $discountId)
    {
        $discount = Discount::findOrFail($discountId);

        if (!$discount->isActive()) {
            throw new \Exception('Discount is not active or expired.');
        }

        DB::transaction(function () use ($userId, $discountId) {
            UserDiscount::create([
                'user_id' => $userId,
                'discount_id' => $discountId,
                'assigned_at' => now(),
            ]);

            DiscountAudit::create([
                'user_id' => $userId,
                'discount_id' => $discountId,
                'action' => 'assigned',
                'timestamp' => now(),
            ]);

            event(new DiscountAssigned($userId, $discountId));
        });
    }

    public function revoke($userId, $discountId)
    {
        $userDiscount = UserDiscount::where('user_id', $userId)
            ->where('discount_id', $discountId)
            ->whereNull('revoked_at')
            ->firstOrFail();

        DB::transaction(function () use ($userDiscount) {
            $userDiscount->update(['revoked_at' => now()]);

            DiscountAudit::create([
                'user_id' => $userDiscount->user_id,
                'discount_id' => $userDiscount->discount_id,
                'action' => 'revoked',
                'timestamp' => now(),
            ]);

            event(new DiscountRevoked($userDiscount->user_id, $userDiscount->discount_id));
        });
    }

    public function eligibleFor($userId, $discountId)
    {
        $userDiscount = UserDiscount::where('user_id', $userId)
            ->where('discount_id', $discountId)
            ->whereNull('revoked_at')
            ->first();

        return $userDiscount && $userDiscount->canUse();
    }

    public function apply($userId, $baseAmount)
    {
        $eligibleDiscounts = UserDiscount::where('user_id', $userId)
            ->whereNull('revoked_at')
            ->whereHas('discount', function ($query) {
                $query->where('is_active', true)
                      ->where(function ($q) {
                          $q->whereNull('expires_at')
                            ->orWhere('expires_at', '>', now());
                      });
            })
            ->with('discount')
            ->get()
            ->filter(function ($userDiscount) {
                return $userDiscount->canUse();
            })
            ->sortBy(function ($userDiscount) {
                return array_search($userDiscount->discount->type, Config::get('user_discounts.stacking_order', []));
            });

        $totalDiscount = 0;
        $percentageApplied = 0;

        foreach ($eligibleDiscounts as $userDiscount) {
            $discount = $userDiscount->discount;

            DB::transaction(function () use ($userDiscount, $baseAmount, &$totalDiscount, &$percentageApplied, $discount) {
                $amount = 0;

                if ($discount->type === 'percentage') {
                    $remainingPercentage = Config::get('user_discounts.max_percentage_cap', 100) - $percentageApplied;
                    $applyPercentage = min($discount->value, $remainingPercentage);
                    $amount = round(($baseAmount * $applyPercentage / 100), Config::get('user_discounts.rounding_precision', 2));
                    $percentageApplied += $applyPercentage;
                } elseif ($discount->type === 'fixed') {
                    $amount = min($discount->value, $baseAmount - $totalDiscount);
                }

                if ($amount > 0) {
                    // Use lock to prevent concurrent increments
                    $userDiscount->lockForUpdate()->increment('usage_count');

                    DiscountAudit::create([
                        'user_id' => $userDiscount->user_id,
                        'discount_id' => $userDiscount->discount_id,
                        'action' => 'applied',
                        'amount' => $amount,
                        'timestamp' => now(),
                    ]);

                    event(new DiscountApplied($userDiscount->user_id, $userDiscount->discount_id, $amount));

                    $totalDiscount += $amount;
                }
            });
        }

        return round($totalDiscount, Config::get('user_discounts.rounding_precision', 2));
    }
}
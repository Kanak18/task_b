<?php

namespace TaskB\UserDiscounts;

use Illuminate\Support\ServiceProvider;
use TaskB\UserDiscounts\Events\DiscountAssigned;
use TaskB\UserDiscounts\Events\DiscountRevoked;
use TaskB\UserDiscounts\Events\DiscountApplied;

class UserDiscountsServiceProvider extends ServiceProvider
{
    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $this->publishes([
            __DIR__.'/../config/user_discounts.php' => config_path('user_discounts.php'),
        ], 'config');

        $this->publishes([
            __DIR__.'/../database/migrations/' => database_path('migrations'),
        ], 'migrations');
    }

    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../config/user_discounts.php', 'user_discounts');
    }
}
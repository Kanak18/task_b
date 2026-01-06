<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Discount Stacking Order
    |--------------------------------------------------------------------------
    |
    | Define the order in which discounts are applied. Discounts are applied
    | in the order specified here. Possible types: 'percentage', 'fixed'.
    |
    */
    'stacking_order' => ['percentage', 'fixed'],

    /*
    |--------------------------------------------------------------------------
    | Maximum Percentage Cap
    |--------------------------------------------------------------------------
    |
    | The maximum total percentage discount that can be applied.
    |
    */
    'max_percentage_cap' => 100,

    /*
    |--------------------------------------------------------------------------
    | Rounding Precision
    |--------------------------------------------------------------------------
    |
    | Number of decimal places to round discount amounts to.
    |
    */
    'rounding_precision' => 2,
];
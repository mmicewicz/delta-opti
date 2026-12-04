<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cart Reservation
    |--------------------------------------------------------------------------
    |
    | How many minutes a cart keeps its products reserved after its last
    | change. A cart older than that no longer holds stock for others, and
    | its units are checked again when the order is placed. Keep it shorter
    | than the session lifetime: a buyer whose session is gone can no longer
    | reach the cart, so it should not hold stock either.
    |
    */

    'cart_reservation_minutes' => (int) env('SHOP_CART_RESERVATION_MINUTES', 60),

];

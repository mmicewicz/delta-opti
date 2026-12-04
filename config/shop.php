<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cart Reservation
    |--------------------------------------------------------------------------
    |
    | How many minutes a cart keeps its products reserved after it was
    | created. The time is not renewed by changing the cart, so nobody can
    | hold stock forever by touching the cart now and then. A cart older
    | than that no longer holds stock for others, and its units are checked
    | again when the order is placed. Keep it shorter than the session
    | lifetime: a buyer whose session is gone can no longer reach the cart.
    |
    */

    'cart_reservation_minutes' => (int) env('SHOP_CART_RESERVATION_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Cart Changes Limit
    |--------------------------------------------------------------------------
    |
    | How many times a minute one address may add products, change their
    | quantities or place an order. It keeps scripts from reserving the
    | whole stock through many carts, without getting in a buyer's way.
    |
    */

    'cart_changes_per_minute' => (int) env('SHOP_CART_CHANGES_PER_MINUTE', 30),

];

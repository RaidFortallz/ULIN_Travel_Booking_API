<?php

return [
    'timezone' => 'Asia/Jakarta',
    'currency' => 'IDR',
    'window_days' => 90,
    'max_participants' => 10,
    'min_adults' => 1,
    'hold_minutes' => (int) env('BOOKING_HOLD_MINUTES', 30),
    'default_daily_capacity' => 200,
];
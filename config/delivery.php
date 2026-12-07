<?php

return [
    'service_fee' => (int) env('DELIVERY_SERVICE_FEE', 2000),
    'base_fee' => (int) env('DELIVERY_BASE_FEE', 4000),
    'per_km_fee' => (int) env('DELIVERY_PER_KM_FEE', 2500),
    'max_radius_km' => (float) env('DELIVERY_MAX_RADIUS_KM', 15.0),
    'max_item_quantity' => (int) env('DELIVERY_MAX_ITEM_QTY', 50),
    'max_active_courier_orders' => (int) env('DELIVERY_MAX_COURIER_ACTIVE', 1),
    'enforce_operating_hours' => (bool) env('DELIVERY_ENFORCE_HOURS', false),

    'default_location' => [
        'address' => env('DELIVERY_DEFAULT_ADDRESS', 'Jl. Ahmad Yani No. 12, Pringsewu'),
        'lat' => (float) env('DELIVERY_DEFAULT_LAT', -5.3971400),
        'lng' => (float) env('DELIVERY_DEFAULT_LNG', 105.2667900),
    ],
];

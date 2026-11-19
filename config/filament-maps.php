<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default map position
    |--------------------------------------------------------------------------
    |
    | Used when a field has no value yet. Latitude and longitude in degrees.
    |
    */

    'default_center' => [
        'lat' => 52.2297,
        'lng' => 21.0122,
    ],

    'default_zoom' => 13,

    /*
    |--------------------------------------------------------------------------
    | Tiles
    |--------------------------------------------------------------------------
    |
    | OpenStreetMap tiles work without an API key. Check the usage policy of the
    | tile provider before going to production: https://operations.osmfoundation.org/policies/tiles/
    |
    */

    'tiles' => [
        'url' => 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
        'max_zoom' => 19,
    ],

];

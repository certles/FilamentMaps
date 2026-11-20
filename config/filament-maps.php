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

    /*
    |--------------------------------------------------------------------------
    | Geocoding
    |--------------------------------------------------------------------------
    |
    | Address search and reverse geocoding run on the server, so API keys of
    | paid providers never reach the browser. The default provider is Photon
    | (OpenStreetMap data, no key). The public instance is for fair use only:
    | https://photon.komoot.io — for heavier use, self-host Photon and change
    | the URL, or bind your own Certles\FilamentMapsPro\Geocoding\Geocoder.
    |
    */

    'geocoding' => [

        'photon' => [
            'url' => env('FILAMENT_MAPS_PHOTON_URL', 'https://photon.komoot.io'),

            // Languages the instance supports. Others fall back to "default"
            // (local names). The public instance supports only these.
            'languages' => ['default', 'de', 'en', 'fr'],

            'timeout' => 5,
        ],

        // Sent with every request; identify your application.
        'user_agent' => env('FILAMENT_MAPS_USER_AGENT'),

        'results' => 5,

        // Seconds. Identical queries are answered from the cache.
        'cache_ttl' => [
            'search' => 60 * 60 * 24,
            'reverse' => 60 * 60 * 24 * 30,
        ],

        // Requests per minute per user (or IP for guests).
        'rate_limit' => 30,
    ],

];

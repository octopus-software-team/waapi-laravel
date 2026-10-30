<?php

return [
    /**
     * The base or endpoint URL for the WAAPI service.
     * Supports both 'https://waapi.octopusteam.net/api/create-message' and 'https://waapi.octopusteam.net/api'.
     */
    'app_url' => env('WAAPI_APP_URL', env('WAAPI_URL', 'https://waapi.octopusteam.net/api/create-message')),

    /**
     * Your unique application key provided by WAAPI.
     * Required for app-specific message creation.
     */
    'app_key' => env('WAAPI_APP_KEY', ''),

    /**
     * Your authentication key for the WAAPI service.
     * Required to authorize your requests to the WAAPI service.
     */
    'auth_key' => env('WAAPI_AUTH_KEY', ''),

    /**
     * Optional default device UUID.
     * Can be used as a fallback for device-specific actions (e.g. groups, QR, status).
     */
    'device_id' => env('WAAPI_DEVICE_ID', null),
];

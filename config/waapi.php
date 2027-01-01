<?php

return [
    /**
     * The base or endpoint URL for the WAAPI service.
     * Supports both 'https://waapi.octopusteam.net/api/create-message' and 'https://waapi.octopusteam.net/api'.
     */
    'app_url' => env('WAAPI_APP_URL', env('WAAPI_URL', 'https://waapi.octopusteam.net/api')),

    /**
     * Your unique application key provided by WAAPI.
     * Required for app-specific message creation (/create-message).
     */
    'app_key' => env('WAAPI_APP_KEY', ''),

    /**
     * Your authentication key for the WAAPI service.
     * Required to authorize your requests to the WAAPI service.
     */
    'auth_key' => env('WAAPI_AUTH_KEY', ''),

    /**
     * Optional default device UUID.
     * Automatically used as a fallback for device-specific actions (groups, QR, status, presence, voice, sticker, etc.).
     */
    'device_id' => env('WAAPI_DEVICE_ID', null),

    /**
     * Default HTTP request timeout in seconds.
     */
    'timeout' => (int) env('WAAPI_TIMEOUT', 30),

    /**
     * Default SSL certificate verification flag.
     */
    'verify_ssl' => filter_var(env('WAAPI_VERIFY_SSL', false), FILTER_VALIDATE_BOOLEAN),
];

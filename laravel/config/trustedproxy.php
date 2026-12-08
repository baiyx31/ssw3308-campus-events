<?php

// Lab 8: which reverse proxies / load balancers may set X-Forwarded-* headers.
// Empty (default) = trust none. Production example: TRUSTED_PROXIES=10.0.0.10
return [
    'proxies' => env('TRUSTED_PROXIES') ?: null,
];

<?php

// Lab 8: hosts this app answers to in production (Host header check).
// Comma separated regular expressions, for example: ^events\.example\.edu$
return [
    'trusted_hosts' => array_values(array_filter(array_map('trim', explode(',', (string) env('TRUSTED_HOSTS', ''))))),
];

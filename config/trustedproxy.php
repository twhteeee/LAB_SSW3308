<?php

return [

    /*
    | Read by Laravel's TrustProxies middleware. Empty means no proxy is trusted, so a client
    | cannot fake its IP address (and dodge rate limits) with an X-Forwarded-For header.
    | In production, list the load balancer addresses, separated by commas. Avoid "*".
    */

    'proxies' => env('TRUSTED_PROXIES') ?: null,

];

<?php

return [

    /*
    | Addresses of the proxies in front of this app, separated by commas. Without
    | this, everyone behind a CDN shares one rate limit. Avoid "*": it lets any
    | client that reaches the server directly fake its IP address.
    */
    'proxies' => env('TRUSTED_PROXIES'),

];

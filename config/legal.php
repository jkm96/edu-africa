<?php

/*
 * Who runs this site. Whoever runs a copy is responsible for the personal data it collects, so these are settings.
 * The privacy page and the terms stay hidden until all three are set (see App\Support\Legal).
 */
return [
    // Full legal name of the person or company.
    'operator' => env('LEGAL_OPERATOR'),

    // Public address for privacy, correction and takedown requests. Someone must read it.
    'email' => env('LEGAL_EMAIL'),

    // The hosting provider, and the country of the server. For example: Example Cloud (Germany)
    'host' => env('LEGAL_HOST'),

    // Change this whenever the text of either page changes.
    'updated' => '2026-12-27',
];

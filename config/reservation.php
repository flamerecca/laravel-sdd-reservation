<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Public API rate limits
    |--------------------------------------------------------------------------
    |
    | Requests per minute per source address. The values are provisional until
    | the open decision in docs/architecture.md is settled.
    |
    */
    'rate_limits' => [
        'lookup' => (int) env('RESERVATION_RATE_LIMIT_LOOKUP', 10),
    ],
];

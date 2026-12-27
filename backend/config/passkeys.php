<?php

/*
 * Only what differs from the defaults of laravel/passkeys. A passkey belongs to one domain: after a move to another
 * domain every passkey has to be added again.
 */

$website = env('FRONTEND_URL', 'http://localhost:5173');

return [
    'relying_party_id' => parse_url($website, PHP_URL_HOST),
    'allowed_origins' => [$website],
];

<?php

return [

    'stateful' => [],

    'guard' => ['api'],

    'expiration' => null,

    'middleware' => [
        'verify_csrf_token' => null,
        'encrypt_cookies' => null,
    ],
];

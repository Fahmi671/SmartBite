<?php

return [

    'driver' => 'bcrypt',

    'bcrypt' => [
        'rounds' => env('BCRYPT_ROUNDS', 12),
        // The seeded test hashes use the $2b$ prefix (from a JS bcrypt
        // library) instead of PHP's default $2y$. password_verify() handles
        // both identically, but Laravel's extra algoName check only accepts
        // $2y$ — disable it so $2a$/$2b$ hashes verify correctly too.
        'verify' => false,
    ],

    'argon' => [
        'memory' => 65536,
        'threads' => 1,
        'time' => 4,
        'verify' => true,
    ],

];

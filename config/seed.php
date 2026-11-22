<?php

// Login details for the first Super Admin, used by database/seeders/SuperAdminSeeder.php.
// They live in .env (which is never committed), not in the code.
return [
    'admin' => [
        'name' => env('SEED_ADMIN_NAME', 'Super Admin'),
        'email' => env('SEED_ADMIN_EMAIL'),
        'password' => env('SEED_ADMIN_PASSWORD'),
        'reset_password' => (bool) env('SEED_ADMIN_RESET_PASSWORD', false),
    ],
];

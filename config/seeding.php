<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Seeder Passwords
    |--------------------------------------------------------------------------
    |
    | The seeder never replaces the password of an existing account. When it
    | creates the demo accounts on a fresh database (such as Render's
    | ephemeral demo filesystem) it uses the hashes below. Because these are
    | read through the config repository, they keep working after
    | `php artisan config:cache`.
    |
    */

    'default_password' => env('SEED_DEFAULT_PASSWORD', 'password'),

    'password_hashes' => [
        'admin' => env('SEED_ADMIN_PASSWORD_HASH'),
        'student_1' => env('SEED_STUDENT_1_PASSWORD_HASH'),
        'student_2' => env('SEED_STUDENT_2_PASSWORD_HASH'),
    ],

];

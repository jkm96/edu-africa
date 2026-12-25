<?php

use Laravel\Fortify\Features;

/*
| Fortify signs in staff only, under /admin. Contributors use emailed links (see SignInService).
*/

return [
    'guard' => 'admin',
    'passwords' => 'admins',
    'username' => 'email',
    'email' => 'email',
    'lowercase_usernames' => true,
    'home' => '/admin',
    'prefix' => 'admin',
    'domain' => null,
    'middleware' => ['web', 'panel', 'throttle:password-reset'],
    'auth_middleware' => 'auth',
    'limiters' => [
        'login' => 'login',
        'two-factor' => 'two-factor',
    ],
    'views' => true,
    'features' => [
        Features::resetPasswords(),
        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]),
    ],
];

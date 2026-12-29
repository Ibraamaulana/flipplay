<?php

return [
    'secret' => env('JWT_SECRET', env('APP_KEY')),
    'lifetime_minutes' => (int) env('JWT_LIFETIME_MINUTES', 60),
];

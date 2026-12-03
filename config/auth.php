<?php

use App\Models\Administrator;

return [
    'defaults' => ['guard' => 'web'],
    'guards' => [
        'web' => ['driver' => 'session', 'provider' => 'administrators'],
    ],
    'providers' => [
        'administrators' => ['driver' => 'eloquent', 'model' => Administrator::class],
    ],
];

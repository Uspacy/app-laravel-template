<?php

use App\Support\IdeHelper\ConnectionSettingsHook;

// Merged over the package defaults (barryvdh/laravel-ide-helper, dev only)
return [
    'model_hooks' => [
        ConnectionSettingsHook::class,
    ],
];

<?php

namespace App\Support\IdeHelper;

use App\Models\IntegrationConnection;
use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * ide-helper types `settings` from the shared cast; this narrows it to each STI model's settings class.
 */
class ConnectionSettingsHook implements ModelHookInterface
{
    public function run(ModelsCommand $command, Model $model): void
    {
        if ($model instanceof IntegrationConnection) {
            $command->setProperty('settings', '\\'.$model::settingsClass(), true, true);
        }
    }
}

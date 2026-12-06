<?php

namespace Maize\AccessLogs;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Maize\AccessLogs\Support\Config;

/** @phpstan-ignore trait.unused */
trait InteractsWithAccessLogs
{
    public static function bootInteractsWithAccessLogs(): void
    {
        static::deleted(function (Model $model): void {
            if (! Config::shouldDeleteLogsOnModelDeletion()) {
                return;
            }

            if (method_exists($model, 'isForceDeleting') && ! $model->isForceDeleting()) {
                return;
            }

            $model->accessLogs()->delete();
        });
    }

    public function accessLogs(): MorphMany
    {
        return $this->morphMany(Config::getModel()::class, 'user');
    }
}

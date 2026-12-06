<?php

namespace Maize\AccessLogs\Support;

use Maize\AccessLogs\Actions\GetCacheKeyAction;
use Maize\AccessLogs\Models\AccessLog;

class Config
{
    public static function getModel(): AccessLog
    {
        $model = config('access-logs.model')
            ?? AccessLog::class;

        return new $model;
    }

    public static function getCacheTtl(): int
    {
        return config('access-logs.cache_ttl')
            ?? 3600; // 1 hour
    }

    public static function shouldDeleteLogsOnModelDeletion(): bool
    {
        return config('access-logs.delete_logs_on_model_deletion')
            ?? true;
    }

    public static function getPruneAfterDays(): ?int
    {
        return config('access-logs.prune_after_days');
    }

    public static function getGetCacheKeyAction(): GetCacheKeyAction
    {
        $action = config('access-logs.cache_key_action')
            ?? GetCacheKeyAction::class;

        return app($action);
    }
}

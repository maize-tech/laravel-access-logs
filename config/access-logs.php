<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Access Log model
    |--------------------------------------------------------------------------
    |
    | Here you may specify the fully qualified class name of the access log
    | model.
    | By default, the value is Maize\AccessLogs\Models\AccessLog::class
    |
    */
    'model' => null,

    /*
    |--------------------------------------------------------------------------
    | Cache ttl
    |--------------------------------------------------------------------------
    |
    | Here you may specify cache time to live in seconds.
    | By default, the value is 3600
    |
    */
    'cache_ttl' => null,

    /*
    |--------------------------------------------------------------------------
    | Get Cache Key Action
    |--------------------------------------------------------------------------
    |
    | Here you can specify the fully qualified class name of a custom action
    | used to get the cache key.
    | By default, the value is Maize\AccessLogs\Actions\GetCacheKeyAction::class
    |
    */
    'cache_key_action' => null,

    /*
    |--------------------------------------------------------------------------
    | Delete logs on model deletion
    |--------------------------------------------------------------------------
    |
    | Here you may specify whether the access logs of a model should be deleted
    | when the model is deleted. Set it to false to keep them, for example
    | when they feed historical reports.
    | By default, the value is true
    |
    */
    'delete_logs_on_model_deletion' => null,

    /*
    |--------------------------------------------------------------------------
    | Prune after days
    |--------------------------------------------------------------------------
    |
    | Here you may specify the number of days after which access logs can be
    | pruned with the model:prune command.
    | By default, the value is null and access logs are never pruned
    |
    */
    'prune_after_days' => null,
];

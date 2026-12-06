# Laravel Access Logs

[![Latest Version on Packagist](https://img.shields.io/packagist/v/maize-tech/laravel-access-logs.svg?style=flat-square)](https://packagist.org/packages/maize-tech/laravel-access-logs)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/maize-tech/laravel-access-logs/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/maize-tech/laravel-access-logs/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/maize-tech/laravel-access-logs/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/maize-tech/laravel-access-logs/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/maize-tech/laravel-access-logs.svg?style=flat-square)](https://packagist.org/packages/maize-tech/laravel-access-logs)

Easily log daily user access to your application.

## Installation

You can install the package via composer:

```bash
composer require maize-tech/laravel-access-logs
```

You can publish the config and migration files and run the migrations with:

```bash
php artisan access-logs:install
```

This is the contents of the published config file:

```php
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
```

## Usage

### Basic

To log users' access, your authenticatable model must implement the `HasAccessLogs` interface and use the `InteractsWithAccessLogs` trait:

```php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Maize\AccessLogs\HasAccessLogs;
use Maize\AccessLogs\InteractsWithAccessLogs;

class User extends Authenticatable implements HasAccessLogs
{
    use InteractsWithAccessLogs;
}
```

Once done, add the `LogAccess` middleware to the routes you want to track:

```php
use Maize\AccessLogs\Http\Middleware\LogAccess;

Route::middleware(['auth', LogAccess::class])->group(function () {
    // ...
});
```

That's it! The middleware will store at most one access log per user per day.
Requests made by guests, or by users whose model does not implement `HasAccessLogs`, are ignored.

To avoid querying the database on every request, the last access of each user is cached (see the `cache_ttl` option).

### Retrieving access logs

The `InteractsWithAccessLogs` trait adds an `accessLogs` relationship to your model:

```php
$user->accessLogs()->count(); // number of days the user accessed the application

$user->accessLogs()
    ->where('accessed_at', '>=', now()->subMonth())
    ->get();
```

You can also retrieve the last access of a given user:

```php
use Maize\AccessLogs\Models\AccessLog;

AccessLog::lastAccess($user)?->accessed_at;
```

If you need to register an access manually (e.g. outside of an HTTP request), you can use the `registerAccess` method.
It will only create a new record if the user has not accessed the application yet today:

```php
AccessLog::registerAccess($user);
```

A unique index on the user and the day of the access guarantees a single access log per user per day, even when several requests arrive at the same time.

When a model using the `InteractsWithAccessLogs` trait is deleted, all its access logs are deleted as well.
If the model uses soft deletes, its access logs are kept until the model is force deleted.

If you want to keep the access logs of deleted models, for example because they feed historical reports, set the `delete_logs_on_model_deletion` option to `false` in `config/access-logs.php`:

```php
'delete_logs_on_model_deletion' => false,
```

### Pruning old access logs

The `AccessLog` model is [prunable](https://laravel.com/docs/eloquent#pruning-models). To delete the access logs older than a given number of days, set the `prune_after_days` option in `config/access-logs.php`:

```php
'prune_after_days' => 365,
```

Then schedule the `model:prune` command, passing the model since it does not live in your `app/Models` directory:

```php
use Illuminate\Support\Facades\Schedule;
use Maize\AccessLogs\Models\AccessLog;

Schedule::command('model:prune', ['--model' => [AccessLog::class]])->daily();
```

When the option is `null`, which is the default, no access log is ever pruned.

### Listening to new accesses

Every time a new access log is created, the `Maize\AccessLogs\Events\NewAccess` event is dispatched.
You can listen to it to perform any custom action, like updating a `last_login_at` column or sending a notification:

```php
use Illuminate\Support\Facades\Event;
use Maize\AccessLogs\Events\NewAccess;

Event::listen(function (NewAccess $event) {
    $user = $event->accessLog->user;

    // ...
});
```

### Custom model

If you need to customize the access log model, you can extend the default one and set its fully qualified class name in the `model` option of the config file:

```php
use Maize\AccessLogs\Models\AccessLog as BaseAccessLog;

class AccessLog extends BaseAccessLog
{
    // ...
}
```

```php
'model' => \App\Models\AccessLog::class,
```

### Cache

By default, the last access of each user is cached for one hour. You can change the duration (in seconds) using the `cache_ttl` option:

```php
'cache_ttl' => 600, // 10 minutes
```

You can also customize how the cache key is generated by extending the `GetCacheKeyAction` class and setting it in the `cache_key_action` option:

```php
use Illuminate\Database\Eloquent\Model;
use Maize\AccessLogs\Actions\GetCacheKeyAction as BaseGetCacheKeyAction;
use Maize\AccessLogs\HasAccessLogs;

class GetCacheKeyAction extends BaseGetCacheKeyAction
{
    public function __invoke(Model&HasAccessLogs $model): string
    {
        return "my-app.access-logs.{$model->getMorphClass()}.{$model->getKey()}";
    }
}
```

```php
'cache_key_action' => \App\Actions\GetCacheKeyAction::class,
```

## Upgrading

Please see [UPGRADING](UPGRADING.md) for details on how to upgrade between major versions.

## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](https://github.com/maize-tech/.github/blob/main/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](https://github.com/maize-tech/.github/security/policy) on how to report security vulnerabilities.

## Credits

- [Enrico De Lazzari](https://github.com/enricodelazzari)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.

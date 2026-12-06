<?php

namespace Maize\AccessLogs\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Maize\AccessLogs\Events\NewAccess;
use Maize\AccessLogs\HasAccessLogs;
use Maize\AccessLogs\Support\Config;

/**
 * @property string $user_type
 * @property int $user_id
 * @property Carbon $accessed_at
 * @property string $accessed_on
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class AccessLog extends Model
{
    use Prunable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_type',
        'user_id',
        'accessed_at',
        'accessed_on',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'accessed_at' => 'datetime',
    ];

    /**
     * The event map for the model.
     *
     * Allows for object-based events for native Eloquent events.
     *
     * @var array<string, class-string>
     */
    protected $dispatchesEvents = [
        'created' => NewAccess::class,
    ];

    /**
     * Fill the day of the access from its date and time when missing.
     */
    protected static function booted(): void
    {
        static::creating(function (self $accessLog): void {
            $accessLog->accessed_on ??= $accessLog->accessed_at->toDateString();
        });
    }

    /**
     * Get the access logs older than the configured retention.
     * Nothing is prunable when no retention is set.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        $days = Config::getPruneAfterDays();

        if ($days === null) {
            return static::query()->whereRaw('1 = 0');
        }

        return static::query()->where('accessed_at', '<', now()->subDays($days));
    }

    public function user(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Register the access of the day, once per user: the unique index on the
     * day makes concurrent requests end up on the same access log.
     */
    public static function registerAccess(
        Model&HasAccessLogs $user
    ): self {
        $now = now();

        $attributes = [
            'user_id' => $user->getKey(),
            'user_type' => $user->getMorphClass(),
            'accessed_on' => $now->toDateString(),
        ];

        try {
            return static::query()->firstOrCreate($attributes, [
                'accessed_at' => $now,
            ]);
        } catch (QueryException $exception) {
            return static::query()->where($attributes)->first()
                ?? throw $exception;
        }
    }

    public static function lastAccess(
        Model&HasAccessLogs $user
    ): ?self {
        return static::query()
            ->where('user_id', $user->getKey())
            ->where('user_type', $user->getMorphClass())
            ->latest('accessed_at')
            ->first();
    }
}

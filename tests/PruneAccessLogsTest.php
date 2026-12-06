<?php

use Illuminate\Database\Events\ModelsPruned;
use Illuminate\Support\Facades\Event;
use Maize\AccessLogs\Models\AccessLog;
use Maize\AccessLogs\Tests\Support\Models\CustomAccessLog;
use Maize\AccessLogs\Tests\Support\Models\User;

use function Pest\Laravel\artisan;
use function Pest\Laravel\assertDatabaseCount;
use function Spatie\PestPluginTestTime\testTime;

beforeEach(function () {
    testTime()->freeze('2025-07-29 10:00:00');

    $user = User::factory()->create();

    foreach (['2025-06-28 09:59:59', '2025-06-29 10:00:00', '2025-07-29 10:00:00'] as $accessedAt) {
        AccessLog::query()->create([
            'user_id' => $user->getKey(),
            'user_type' => $user->getMorphClass(),
            'accessed_at' => $accessedAt,
        ]);
    }
});

it('does not prune logs by default', function () {
    artisan('model:prune', ['--model' => [AccessLog::class]])->assertSuccessful();

    assertDatabaseCount((new AccessLog)->getTable(), 3);
});

it('can prune logs older than the configured days', function () {
    Event::fake([ModelsPruned::class]);

    config()->set('access-logs.prune_after_days', 30);

    artisan('model:prune', ['--model' => [AccessLog::class]])->assertSuccessful();

    expect(AccessLog::query()->pluck('accessed_at')->map->toDateTimeString()->all())->toBe([
        '2025-06-29 10:00:00',
        '2025-07-29 10:00:00',
    ]);

    Event::assertDispatched(ModelsPruned::class, fn (ModelsPruned $event) => (
        $event->model === AccessLog::class && $event->count === 1
    ));
});

it('can prune logs of a custom model', function () {
    config()->set('access-logs.prune_after_days', 0);

    artisan('model:prune', ['--model' => [CustomAccessLog::class]])->assertSuccessful();

    assertDatabaseCount((new AccessLog)->getTable(), 1);
});

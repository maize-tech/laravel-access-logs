<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Maize\AccessLogs\Events\NewAccess;
use Maize\AccessLogs\Models\AccessLog;
use Maize\AccessLogs\Tests\Support\Models\Admin;
use Maize\AccessLogs\Tests\Support\Models\Guest;
use Maize\AccessLogs\Tests\Support\Models\User;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertDatabaseMissing;
use function Pest\Laravel\getJson;
use function Spatie\PestPluginTestTime\testTime;

it('can register logs', function () {

    /** @var Authenticatable $user */
    $user = User::factory()->create();

    actingAs($user)
        ->getJson(route('route'))
        ->assertStatus(204);

    assertDatabaseHas((new AccessLog)->getTable(), [
        'user_id' => $user->getKey(),
        'user_type' => $user->getMorphClass(),
    ]);
});

it('can not register logs when user is not authenticated', function () {

    /** @var Authenticatable $user */
    $user = User::factory()->create();

    getJson(route('route'))
        ->assertStatus(401);

    assertDatabaseMissing((new AccessLog)->getTable(), [
        'user_id' => $user->getKey(),
        'user_type' => $user->getMorphClass(),
    ]);
});

it('can register logs for many model types', function () {

    /** @var Authenticatable $user */
    $user = User::factory()->create();

    actingAs($user)
        ->getJson(route('route'))
        ->assertStatus(204);

    /** @var Authenticatable $admin */
    $admin = Admin::factory()->create();

    actingAs($admin)
        ->getJson(route('route'))
        ->assertStatus(204);

    assertDatabaseHas((new AccessLog)->getTable(), [
        'user_id' => $user->getKey(),
        'user_type' => $user->getMorphClass(),
    ]);

    assertDatabaseHas((new AccessLog)->getTable(), [
        'user_id' => $admin->getKey(),
        'user_type' => $admin->getMorphClass(),
    ]);

    assertDatabaseCount((new AccessLog)->getTable(), 2);
});

it('can register one log per day per user', function () {

    /** @var Authenticatable $user */
    $user = User::factory()->create();

    actingAs($user)
        ->getJson(route('route'))
        ->assertStatus(204);

    actingAs($user)
        ->getJson(route('route'))
        ->assertStatus(204);

    assertDatabaseHas((new AccessLog)->getTable(), [
        'user_id' => $user->getKey(),
        'user_type' => $user->getMorphClass(),
    ]);

    assertDatabaseCount((new AccessLog)->getTable(), 1);
});

it('can register multiple days', function () {

    Event::fake();

    /** @var Authenticatable $user */
    $user = User::factory()->create();

    testTime()->freeze('2025-07-29 13:05:00');

    actingAs($user)
        ->getJson(route('route'))
        ->assertStatus(204);

    assertDatabaseHas((new AccessLog)->getTable(), [
        'user_id' => $user->getKey(),
        'user_type' => $user->getMorphClass(),
        'accessed_at' => '2025-07-29 13:05:00',
    ]);

    assertDatabaseCount((new AccessLog)->getTable(), 1);

    testTime()->addDay();

    actingAs($user)
        ->getJson(route('route'))
        ->assertStatus(204);

    assertDatabaseHas((new AccessLog)->getTable(), [
        'user_id' => $user->getKey(),
        'user_type' => $user->getMorphClass(),
        'accessed_at' => '2025-07-30 13:05:00',
    ]);

    assertDatabaseCount((new AccessLog)->getTable(), 2);

    Event::assertDispatchedTimes(NewAccess::class, 2);
});

it('can fire an new access event', function () {

    Event::fake();

    /** @var Authenticatable $user */
    $user = User::factory()->create();

    actingAs($user)
        ->getJson(route('route'))
        ->assertStatus(204);

    Event::assertDispatchedTimes(NewAccess::class, 1);
});

it('can not fire an new access event in the same day', function () {

    Event::fake();

    /** @var Authenticatable $user */
    $user = User::factory()->create();

    actingAs($user)
        ->getJson(route('route'))
        ->assertStatus(204);

    actingAs($user)
        ->getJson(route('route'))
        ->assertStatus(204);

    Event::assertDispatchedTimes(NewAccess::class, 1);
});

it('can not register logs when user does not implement HasAccessLogs', function () {

    $guest = Guest::query()->create();

    actingAs($guest)
        ->getJson(route('route'))
        ->assertStatus(204);

    assertDatabaseCount((new AccessLog)->getTable(), 0);
});

it('can not store two logs for the same user and day', function () {
    testTime()->freeze('2025-07-29 10:00:00');

    $user = User::factory()->create();

    AccessLog::registerAccess($user);

    expect(fn () => AccessLog::query()->create([
        'user_id' => $user->getKey(),
        'user_type' => $user->getMorphClass(),
        'accessed_at' => now()->addHour(),
    ]))->toThrow(QueryException::class);

    assertDatabaseCount((new AccessLog)->getTable(), 1);
});

it('returns the log registered by a concurrent request', function () {
    testTime()->freeze('2025-07-29 10:00:00');

    $user = User::factory()->create();

    AccessLog::creating(function (AccessLog $accessLog) {
        DB::table($accessLog->getTable())->insert([
            'user_id' => $accessLog->user_id,
            'user_type' => $accessLog->user_type,
            'accessed_at' => '2025-07-29 09:59:59',
            'accessed_on' => '2025-07-29',
        ]);
    });

    $accessLog = AccessLog::registerAccess($user);

    expect($accessLog->accessed_at->toDateTimeString())->toBe('2025-07-29 09:59:59');

    assertDatabaseCount((new AccessLog)->getTable(), 1);
});

it('fills the day of the access', function () {
    testTime()->freeze('2025-07-29 23:30:00');

    $user = User::factory()->create();

    expect(AccessLog::registerAccess($user)->accessed_on)->toBe('2025-07-29');

    $accessLog = AccessLog::query()->create([
        'user_id' => $user->getKey(),
        'user_type' => $user->getMorphClass(),
        'accessed_at' => '2025-07-30 00:10:00',
    ]);

    expect($accessLog->accessed_on)->toBe('2025-07-30');
});

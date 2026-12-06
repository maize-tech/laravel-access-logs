<?php

use Maize\AccessLogs\Models\AccessLog;
use Maize\AccessLogs\Tests\Support\Models\Admin;
use Maize\AccessLogs\Tests\Support\Models\Member;
use Maize\AccessLogs\Tests\Support\Models\User;

use function Pest\Laravel\assertDatabaseCount;

it('can delete logs when deleted user', function () {

    $user1 = User::factory()->create();

    AccessLog::registerAccess($user1);

    $user2 = User::factory()->create();

    AccessLog::registerAccess($user2);

    $admin = Admin::factory()->create();

    AccessLog::registerAccess($admin);

    assertDatabaseCount((new AccessLog)->getTable(), 3);

    $user1->delete();

    assertDatabaseCount((new AccessLog)->getTable(), 2);

    $admin->delete();

    assertDatabaseCount((new AccessLog)->getTable(), 1);

    $user2->delete();

    assertDatabaseCount((new AccessLog)->getTable(), 0);
});

it('keeps logs when user is soft deleted', function () {
    $member = Member::query()->create();

    AccessLog::registerAccess($member);

    $member->delete();

    assertDatabaseCount((new AccessLog)->getTable(), 1);

    $member->restore();

    expect($member->accessLogs()->count())->toBe(1);
});

it('can delete logs when soft deleted user is force deleted', function () {
    $member = Member::query()->create();

    AccessLog::registerAccess($member);

    $member->delete();
    $member->forceDelete();

    assertDatabaseCount((new AccessLog)->getTable(), 0);
});

it('keeps logs when deleted user and deletion is disabled', function () {
    config()->set('access-logs.delete_logs_on_model_deletion', false);

    $user = User::factory()->create();

    AccessLog::registerAccess($user);

    $member = Member::query()->create();

    AccessLog::registerAccess($member);

    $user->delete();
    $member->forceDelete();

    assertDatabaseCount((new AccessLog)->getTable(), 2);
});

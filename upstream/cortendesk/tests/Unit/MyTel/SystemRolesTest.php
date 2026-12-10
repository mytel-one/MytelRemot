<?php

/*
 * The role catalogue and the webhook signature format, checked without the
 * application: both are plain data and plain functions.
 */

use App\MyTel\Support\WebhookDelivery;
use App\MyTel\Tenancy\SystemRoles;
use App\Support\Permissions;

it('defines every console area in every system role, and no area the console does not have', function (string $name) {
    $permissions = SystemRoles::permissions($name);

    expect(array_keys($permissions))->toEqualCanonicalizing(Permissions::CONSOLE_RESOURCES)
        ->and(array_unique($permissions))->each->toBeIn(['none', 'r', 'rw']);
})->with(SystemRoles::names());

it('gives the settings area to the platform roles alone', function () {
    expect(SystemRoles::permissions(SystemRoles::SUPER_ADMINISTRATOR)['setting'])->toBe('rw')
        ->and(SystemRoles::permissions(SystemRoles::ADMINISTRATOR)['setting'])->toBe('rw')
        ->and(SystemRoles::permissions(SystemRoles::ORGANIZATION_ADMINISTRATOR)['setting'])->toBe('none')
        ->and(SystemRoles::permissions(SystemRoles::SUPPORT_MANAGER)['setting'])->toBe('none')
        ->and(SystemRoles::permissions(SystemRoles::TECHNICIAN)['setting'])->toBe('none')
        ->and(SystemRoles::permissions(SystemRoles::CUSTOMER)['setting'])->toBe('none')
        ->and(SystemRoles::permissions(SystemRoles::READ_ONLY_AUDITOR)['setting'])->toBe('none');
});

it('gives the read-only auditor a view of everything and a hand on nothing', function () {
    $permissions = SystemRoles::permissions(SystemRoles::READ_ONLY_AUDITOR);

    foreach ($permissions as $resource => $level) {
        expect($level)->toBe(in_array($resource, ['setting', 'token'], true) ? 'none' : 'r');
    }
});

it('marks one role as platform-only', function () {
    foreach (SystemRoles::names() as $name) {
        expect(SystemRoles::isPlatformOnly($name))->toBe($name === SystemRoles::SUPER_ADMINISTRATOR);
    }
});

it('signs the timestamp and the body together, so neither can be swapped on its own', function () {
    [$timestamp, $signature] = WebhookDelivery::signature('whsec_x', '{"a":1}');

    expect($signature)->toBe('sha256='.hash_hmac('sha256', $timestamp.'.'.'{"a":1}', 'whsec_x'))
        ->and($signature)->not->toBe('sha256='.hash_hmac('sha256', $timestamp.'.'.'{"a":2}', 'whsec_x'))
        ->and($signature)->not->toBe('sha256='.hash_hmac('sha256', $timestamp.'.'.'{"a":1}', 'whsec_y'));
});

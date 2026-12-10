<?php

/*
|--------------------------------------------------------------------------
| ADR-006 — organization limits
|--------------------------------------------------------------------------
|
| max_users and max_devices are enforced where the row comes into existence, by
| the model hook, so every path is covered: the MyTel screens, the upstream Users
| screen, invitations and the APIs. A refusal is a validation error on
| `organization` whose message names the limit.
*/

use App\Livewire\UserList;
use App\Models\Device;
use App\Models\User;
use App\MyTel\Livewire\Organizations;
use App\MyTel\Livewire\Teams;
use App\MyTel\Tenancy\SystemRoles;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Feature\MyTel\Tenancy\Tenancy;

it('refuses an account beyond the account limit of its organization', function () {
    $world = Tenancy::world();
    $world['acme']->update(['limits' => ['max_users' => 1]]);

    try {
        Tenancy::user($world['acme']);
        $this->fail('The account limit was not enforced.');
    } catch (ValidationException $exception) {
        expect($exception->errors()['organization'][0])->toBe(__('mytel.error_user_limit_reached', ['limit' => 1]));
    }

    // The other organization has no limit.
    $elsewhere = Tenancy::user($world['globex']);

    expect($elsewhere->organization_id)->toBe($world['globex']->id)
        ->and(User::withoutGlobalScopes()->where('organization_id', $world['acme']->id)->count())->toBe(1);
});

it('sets no limit while an organization has none', function () {
    $world = Tenancy::world();

    Tenancy::user($world['acme']);
    Tenancy::user($world['acme']);
    Tenancy::user($world['acme']);

    expect(User::withoutGlobalScopes()->where('organization_id', $world['acme']->id)->count())->toBe(4)
        ->and(Device::withoutGlobalScopes()->count())->toBe(2);
});

it('counts an account that is disabled against the limit', function () {
    $world = Tenancy::world();
    $world['acme']->update(['limits' => ['max_users' => 1]]);

    $world['acmeTech']->update(['is_active' => false]);

    expect(fn () => Tenancy::user($world['acme']))->toThrow(ValidationException::class);
});

it('frees a place when a device is put in the recycle bin', function () {
    $world = Tenancy::world();
    $world['acme']->update(['limits' => ['max_devices' => 1]]);

    $world['acmeDevice']->delete();

    expect(fn () => Tenancy::device($world['acme'], '710000050'))->not->toThrow(Throwable::class)
        ->and(Device::withTrashed()->where('organization_id', $world['acme']->id)->count())->toBe(2);
});

it('shows the account limit on the MyTel page as a form error', function () {
    $world = Tenancy::world();
    $world['acme']->update(['limits' => ['max_users' => 2]]);
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    Livewire::test(Teams::class)
        ->set('tech_username', 'dana')
        ->set('tech_password', 'Correct-Horse-42')
        ->call('createTechnician')
        ->assertHasErrors('organization');

    expect(User::withoutGlobalScopes()->where('organization_id', $world['acme']->id)->count())->toBe(2)
        ->and(User::withoutGlobalScopes()->where('username', 'dana')->exists())->toBeFalse();
});

it('enforces the account limit on the upstream Users screen as well', function () {
    $world = Tenancy::world();
    $world['acme']->update(['limits' => ['max_users' => 2]]);
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    Livewire::test(UserList::class)
        ->set('username', 'late')
        ->set('password', UserFactory::PASSWORD)
        ->call('save')
        ->assertHasErrors('organization');

    expect(User::withoutGlobalScopes()->where('username', 'late')->exists())->toBeFalse();
});

it('refuses a limit below what the organization already has', function () {
    $world = Tenancy::world();
    Tenancy::user($world['acme']);
    $platform = Tenancy::admin();

    $this->actingAs($platform, 'web');

    Livewire::test(Organizations::class)
        ->call('edit', $world['acme']->id)
        ->set('name', 'Acme')
        ->set('max_users', '1')
        ->call('save')
        ->assertHasErrors('max_users')
        ->set('max_users', '5')
        ->set('plan', 'Business')
        ->call('save')
        ->assertHasNoErrors();

    expect($world['acme']->fresh()->limit('max_users'))->toBe(5)
        ->and($world['acme']->fresh()->plan())->toBe('Business')
        ->and($world['acme']->fresh()->limit('max_devices'))->toBeNull()
        // Acme, Globex, and the default organization the migration makes.
        ->and(DB::table('organizations')->count())->toBe(3);
});

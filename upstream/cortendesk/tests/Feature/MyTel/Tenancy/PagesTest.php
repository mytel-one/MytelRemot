<?php

/*
|--------------------------------------------------------------------------
| ADR-006 — the MyTel pages
|--------------------------------------------------------------------------
|
| Happy paths of the organization screens, and the three rules a form alone cannot
| carry: the password policy for accounts created here, "never hand out more than
| you hold", and "a customer contact sees its own customer".
*/

use App\Models\Role;
use App\Models\User;
use App\MyTel\Livewire\Customers;
use App\MyTel\Livewire\Departments;
use App\MyTel\Livewire\Organizations;
use App\MyTel\Livewire\SupportCases;
use App\MyTel\Livewire\Teams;
use App\MyTel\Livewire\Webhooks;
use App\MyTel\Models\Customer;
use App\MyTel\Models\CustomerNote;
use App\MyTel\Models\Department;
use App\MyTel\Models\Organization;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Team;
use App\MyTel\Models\Webhook;
use App\MyTel\Tenancy\OrganizationRegistry;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Feature\MyTel\Tenancy\Tenancy;

it('lets an organization administrator run its organization from the MyTel pages', function () {
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    Livewire::test(Departments::class)->set('name', 'Service desk')->call('save')->assertHasNoErrors();

    Livewire::test(Teams::class)->set('name', 'Delta')->call('save')->assertHasNoErrors();
    Livewire::test(Teams::class)
        ->set('tech_username', 'dana')
        ->set('tech_name', 'Dana Reyes')
        ->set('tech_password', 'Correct-Horse-42')
        ->set('tech_role_id', Role::where('name', SystemRoles::TECHNICIAN)->value('id'))
        ->call('createTechnician')
        ->assertHasNoErrors();

    $team = Team::first();
    $technician = User::where('username', 'dana')->first();

    Livewire::test(Teams::class)
        ->call('select', $team->id)
        ->call('toggleMember', $technician->id)
        ->call('toggleCustomer', $world['acmeCustomer']->id)
        ->assertOk();

    Livewire::test(Customers::class)
        ->set('company', 'Acme Press')
        ->set('contact_person', 'Ann Acme')
        ->set('labels', 'vip, sla, vip')
        ->set('account_manager_id', $technician->id)
        ->call('save')
        ->assertHasNoErrors();

    $customer = Customer::where('company', 'Acme Press')->firstOrFail();

    Livewire::test(Customers::class)
        ->call('select', $customer->id)
        ->set('noteBody', 'Called back, printer swapped.')
        ->call('addNote')
        ->call('attachDevice', $world['acmeDevice']->id)
        ->call('attachTechnician', $technician->id)
        ->assertOk();

    Livewire::test(SupportCases::class)
        ->set('customer_id', $customer->id)
        ->set('device_id', $world['acmeDevice']->id)
        ->set('subject', 'Printer will not print')
        ->set('assignee_id', $technician->id)
        ->call('save')
        ->assertHasNoErrors();

    $case = SupportCase::first();

    Livewire::test(SupportCases::class)->call('changeStatus', $case->id, SupportCase::RESOLVED)->assertOk();

    Livewire::test(Webhooks::class)
        ->call('create')
        ->set('name', 'Ticket system')
        ->set('url', 'http://127.0.0.1:9999/hook')
        ->set('events', ['support_case.created', 'support_case.updated'])
        ->call('save')
        ->assertHasNoErrors()
        ->call('sendTest', Webhook::value('id'))
        ->assertSet('testResult.ok', true);

    expect(Department::first()->name)->toBe('Service desk')
        ->and($team->fresh()->members()->count())->toBe(1)
        ->and($team->fresh()->customers()->count())->toBe(1)
        ->and($technician->fresh()->organization_id)->toBe($world['acme']->id)
        ->and($technician->fresh()->role->name)->toBe(SystemRoles::TECHNICIAN)
        ->and($customer->fresh()->labels)->toBe(['vip', 'sla'])
        ->and($customer->fresh()->devices()->count())->toBe(1)
        ->and($customer->fresh()->technicians()->count())->toBe(1)
        ->and($world['acmeDevice']->fresh()->customer_id)->toBe($customer->id)
        ->and(CustomerNote::count())->toBe(1)
        ->and($case->fresh()->status)->toBe(SupportCase::RESOLVED)
        ->and($case->fresh()->device_id)->toBe($world['acmeDevice']->id)
        ->and(Webhook::first()->last_status)->toBe(200);

    // Every mutation left a line in the console audit trail, as this account.
    expect(DB::table('console_audits')->count())->toBeGreaterThan(5)
        ->and(DB::table('console_audits')->where('user_id', '!=', $manager->id)->count())->toBe(0);
});

it('enforces the password policy for accounts created from the MyTel pages', function (string $password) {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    Livewire::test(Teams::class)
        ->set('tech_username', 'dana')
        ->set('tech_password', $password)
        ->call('createTechnician')
        ->assertHasErrors('tech_password');

    expect(User::withoutGlobalScopes()->where('username', 'dana')->exists())->toBeFalse();
})->with([
    'too short' => 'Aa1bbbbbbbb',
    'no upper-case letter' => 'correct-horse-42',
    'no lower-case letter' => 'CORRECT-HORSE-42',
    'no number' => 'Correct-Horse-Battery',
]);

it('accepts a passphrase of either language under the password policy', function (string $password) {
    $world = Tenancy::world();
    $manager = Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR);

    $this->actingAs($manager, 'web');

    Livewire::test(Teams::class)
        ->set('tech_username', 'dana')
        ->set('tech_password', $password)
        ->call('createTechnician')
        ->assertHasNoErrors();
})->with([
    'English' => 'Correct-Horse-42',
    'Persian words with Persian digits' => 'گذرواژه-سنگین-Ab۴۲',
]);

it('never hands out a role above the one the account that gives it holds', function () {
    $world = Tenancy::world();
    $supportManager = Tenancy::user($world['acme'], SystemRoles::SUPPORT_MANAGER);

    $this->actingAs($supportManager, 'web');

    Livewire::test(Teams::class)
        ->set('tech_username', 'dana')
        ->set('tech_password', 'Correct-Horse-42')
        ->set('tech_role_id', Role::where('name', SystemRoles::ORGANIZATION_ADMINISTRATOR)->value('id'))
        ->call('createTechnician')
        ->assertHasErrors('tech_role_id');

    expect(User::withoutGlobalScopes()->where('username', 'dana')->exists())->toBeFalse();

    // A role it does hold, it may give.
    Livewire::test(Teams::class)
        ->set('tech_username', 'dana')
        ->set('tech_password', 'Correct-Horse-42')
        ->set('tech_role_id', Role::where('name', SystemRoles::TECHNICIAN)->value('id'))
        ->call('createTechnician')
        ->assertHasNoErrors();
});

it('shows a customer contact its own customer, its own devices and its own cases only', function () {
    $world = Tenancy::world();
    $contact = Tenancy::user($world['acme'], SystemRoles::CUSTOMER, ['customer_id' => $world['acmeCustomer']->id]);

    $this->actingAs($contact, 'web');

    Livewire::test(Customers::class)
        ->assertSee('Ann Acme')
        ->assertDontSee('Gary Globex')
        ->call('select', $world['globexCustomer']->id)
        ->assertSet('selected', $world['acmeCustomer']->id);

    // Whatever customer it posts, the case is filed for its own.
    Livewire::test(SupportCases::class)
        ->set('customer_id', $world['globexCustomer']->id)
        ->set('subject', 'My laptop is slow')
        ->call('save')
        ->assertHasNoErrors();

    expect(SupportCase::value('customer_id'))->toBe($world['acmeCustomer']->id);

    Livewire::test(SupportCases::class)
        ->assertSee('My laptop is slow')
        ->call('edit', SupportCase::value('id'))
        ->assertOk();

    // It cannot manage customers.
    Livewire::test(Customers::class)->call('toggleActive', $world['acmeCustomer']->id)->assertForbidden();
});

it('asks a platform administrator to choose an organization where there are several, and not where there is one', function () {
    $world = Tenancy::world();
    $platform = Tenancy::admin();

    $this->actingAs($platform, 'web');

    Livewire::test(Teams::class)->set('name', 'Nowhere')->call('save')->assertHasErrors('organization');

    Livewire::test(Teams::class)
        ->set('name', 'Somewhere')
        ->set('organization', (string) $world['acme']->id)
        ->call('save')
        ->assertHasNoErrors();

    expect(Team::value('organization_id'))->toBe($world['acme']->id);

    // One organization left: no question asked. (Rows written straight to the table
    // fire no model event, so the lookup cache is dropped by hand.)
    DB::table('organizations')->where('id', '!=', $world['acme']->id)->delete();
    OrganizationRegistry::flush();

    Livewire::test(Teams::class)->set('name', 'The only one')->call('save')->assertHasNoErrors();

    expect(Team::where('name', 'The only one')->value('organization_id'))->toBe($world['acme']->id);
});

it('lets a platform administrator file an unassigned account, create members, and not delete the default organization', function () {
    $world = Tenancy::world();
    $platform = Tenancy::admin();
    $defaultId = DB::table('organizations')->where('slug', 'default')->value('id');

    // An account written straight into the database, filed nowhere — what the model no
    // longer produces (DEF-009), but what an installation upgraded from it still holds.
    $unassigned = User::forceCreate(['username' => 'nowhere', 'password' => 'secret-password', 'organization_id' => null]);
    DB::table('users')->where('id', $unassigned->id)->update(['organization_id' => null]);

    $this->actingAs($platform, 'web');

    Livewire::test(Organizations::class)
        ->call('select', $world['acme']->id)
        ->call('assignUser', $unassigned->id)
        ->assertOk();

    Livewire::test(Organizations::class)
        ->call('select', $world['acme']->id)
        ->set('member_username', 'member-one')
        ->set('member_password', 'Correct-Horse-42')
        ->set('member_role_id', Role::where('name', SystemRoles::TECHNICIAN)->value('id'))
        ->call('createMember')
        ->assertHasNoErrors();

    Livewire::test(Organizations::class)
        ->call('create')
        ->set('name', 'Initech')
        ->set('labels', 'pilot, eu')
        ->call('save')
        ->assertHasNoErrors();

    expect($unassigned->fresh()->organization_id)->toBe($world['acme']->id)
        ->and(User::withoutGlobalScopes()->where('username', 'member-one')->value('organization_id'))->toBe($world['acme']->id)
        // Acme, Globex, the default organization and Initech.
        ->and(DB::table('organizations')->count())->toBe(4);

    $initech = Organization::where('name', 'Initech')->first();
    expect($initech->slug)->toBe('initech')->and($initech->labels)->toBe(['pilot', 'eu']);

    // The default organization is not deleted, and neither is one that still owns something.
    Livewire::test(Organizations::class)->call('delete', $defaultId)->assertSet('notice.tone', 'danger');
    Livewire::test(Organizations::class)->call('delete', $world['acme']->id)->assertSet('notice.tone', 'danger');

    // An organization that owns nothing goes.
    Livewire::test(Organizations::class)->call('delete', $initech->id)->assertOk();

    expect(DB::table('organizations')->count())->toBe(3)
        ->and(DB::table('organizations')->where('id', $defaultId)->exists())->toBeTrue();
});

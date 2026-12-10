<?php

/*
|--------------------------------------------------------------------------
| ADR-006 — the isolation of every tenant-owned model, on every surface
|--------------------------------------------------------------------------
|
| One row of every model that carries organization_id, in each of two organizations.
| An account of the first — a manager, so that only the tenant filter withholds
| anything — reaches none of the second's rows through the console pages, Livewire
| calls, the RustDesk client API, the administrator API, the exports, address books,
| share links or webhooks, and changes none of them.
*/

use App\Livewire\AddressBookManager;
use App\Livewire\AlarmLogList;
use App\Livewire\ConnectionLog;
use App\Livewire\ConsoleAuditList;
use App\Livewire\DeviceDetail;
use App\Livewire\DeviceList;
use App\Livewire\DeviceShares;
use App\Livewire\FileTransferLog;
use App\Livewire\GroupList;
use App\Livewire\InvitationManager;
use App\Livewire\LoginLogList;
use App\Livewire\StrategyList;
use App\Livewire\UserList;
use App\Models\AddressBook;
use App\Models\AddressBookEntry;
use App\Models\AddressBookRule;
use App\Models\AuditConnection;
use App\Models\ClientDownload;
use App\Models\ConsoleAudit;
use App\Models\Device;
use App\Models\DeviceGroup;
use App\Models\DeviceShare;
use App\Models\Invitation;
use App\Models\LoginLog;
use App\Models\Role;
use App\Models\Strategy;
use App\Models\Tag;
use App\Models\User;
use App\Models\UserGroup;
use App\MyTel\Livewire\Departments;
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
use App\MyTel\Support\Webhooks as WebhookEvents;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Feature\MyTel\Tenancy\Tenancy;

/** One row of every tenant-owned model, filed into the given organization. @return array<string, \Illuminate\Database\Eloquent\Model> */
function isolationRows(Organization $organization, string $tag): array
{
    $id = $organization->getKey();
    $user = Tenancy::user($organization, SystemRoles::TECHNICIAN);
    $customer = Tenancy::customer($organization, $tag.' contact');
    $device = Tenancy::device($organization);

    $invitation = Invitation::issue(['email' => strtolower($tag).'@example.test', 'username' => strtolower($tag).'-invite'], $user)[0];
    $invitation->forceFill(['organization_id' => $id])->save();

    $book = Tenancy::book($user, $tag.' directory');

    return [
        'users' => $user,
        'devices' => $device,
        'device_groups' => DeviceGroup::forceCreate(['name' => $tag.' floor', 'organization_id' => $id]),
        'user_groups' => UserGroup::forceCreate(['name' => $tag.' staff', 'organization_id' => $id]),
        'address_books' => $book,
        // Rows of the address book itself: they carry no organization, they follow its book.
        'entries' => AddressBookEntry::create(['address_book_id' => $book->getKey(), 'rustdesk_id' => $device->rustdesk_id, 'alias' => $tag.' desk']),
        'tags' => Tag::create(['address_book_id' => $book->getKey(), 'name' => $tag.' tag', 'color' => 0x2563EB]),
        'rules' => AddressBookRule::create(['address_book_id' => $book->getKey(), 'subject_type' => 'everyone', 'permission' => AddressBookRule::PERM_READ]),
        'roles' => Role::forceCreate(['name' => $tag.' role', 'permissions' => ['device' => 'r'], 'require_two_factor' => false, 'organization_id' => $id]),
        'strategies' => Strategy::forceCreate(['name' => $tag.' policy', 'organization_id' => $id]),
        'invitations' => $invitation,
        'device_shares' => DeviceShare::forceCreate([
            'device_id' => $device->getKey(), 'user_id' => $user->getKey(), 'label' => $tag.' share',
            'token_hash' => hash('sha256', $tag.'-share-token'), 'max_viewers' => 1,
            'expires_at' => now()->addHour(), 'organization_id' => $id,
        ]),
        'client_downloads' => ClientDownload::forceCreate([
            'label' => $tag, 'platform' => 'windows', 'filename' => strtolower($tag).'.exe',
            'original_name' => $tag.'.exe', 'organization_id' => $id,
        ]),
        'departments' => Department::forceCreate(['name' => $tag.' desk', 'organization_id' => $id]),
        'teams' => Team::forceCreate(['name' => $tag.' team', 'organization_id' => $id]),
        'customers' => $customer,
        'customer_notes' => CustomerNote::forceCreate(['customer_id' => $customer->getKey(), 'body' => $tag.' note', 'organization_id' => $id]),
        'support_cases' => SupportCase::forceCreate(['customer_id' => $customer->getKey(), 'subject' => $tag.' case', 'organization_id' => $id]),
        'webhooks' => Webhook::forceCreate([
            'name' => $tag.' hook', 'url' => 'http://127.0.0.1:9999/'.strtolower($tag),
            'secret' => 'whsec_'.strtolower($tag), 'events' => ['customer.created'], 'is_active' => true, 'organization_id' => $id,
        ]),
    ];
}

/** Two organizations, each with a row of every tenant-owned model, and Acme's manager. @return array<string, mixed> */
function isolationWorld(): array
{
    $world = Tenancy::world();
    $rows = [
        'a' => isolationRows($world['acme'], 'Acme'),
        'b' => isolationRows($world['globex'], 'Globex'),
        'manager' => Tenancy::user($world['acme'], SystemRoles::ORGANIZATION_ADMINISTRATOR),
    ];

    // The upstream Devices screen keeps each account to its own devices and folders, which
    // is not what these tests are about: the manager owns Acme's extra device and reaches
    // Acme's folder, so that only the tenant filter withholds Globex's.
    DB::table('devices')->where('id', $rows['a']['devices']->getKey())->update(['user_id' => $rows['manager']->getKey()]);
    $rows['manager']->deviceGroups()->attach(DeviceGroup::where('name', 'Acme desks')->value('id'));

    return $world + $rows;
}

/** Every tenant-owned model, by the table it keeps. @return array<string, class-string<\Illuminate\Database\Eloquent\Model>> */
function tenantModels(): array
{
    return [
        'users' => User::class, 'devices' => Device::class, 'device_groups' => DeviceGroup::class,
        'user_groups' => UserGroup::class, 'address_books' => AddressBook::class, 'roles' => Role::class,
        'strategies' => Strategy::class, 'invitations' => Invitation::class, 'device_shares' => DeviceShare::class,
        'client_downloads' => ClientDownload::class, 'departments' => Department::class, 'teams' => Team::class,
        'customers' => Customer::class, 'customer_notes' => CustomerNote::class, 'support_cases' => SupportCase::class,
        'webhooks' => Webhook::class,
    ];
}

/** The CSV an export method streams. */
function exportCsv(object $component, string $method): string
{
    ob_start();
    $component->{$method}()->sendContent();

    return (string) ob_get_clean();
}

// --- Reads, model by model --------------------------------------------------------

it('answers an account of one organization with no row of another on any tenant-owned model', function (string $table) {
    $world = isolationWorld();
    $model = tenantModels()[$table];

    $this->actingAs($world['manager'], 'web');

    expect($model::query()->pluck($model::query()->getModel()->getQualifiedKeyName())->all())
        ->toContain($world['a'][$table]->getKey())
        ->not->toContain($world['b'][$table]->getKey())
        ->and($model::query()->find($world['b'][$table]->getKey()))->toBeNull();
})->with(array_keys(tenantModels()));

// --- Console pages and Livewire components -----------------------------------------

it('keeps the pages of the upstream console free of the rows of another organization', function () {
    $world = isolationWorld();

    $this->actingAs($world['manager'], 'web');

    foreach (['/devices', '/users', '/groups', '/address-books', '/strategies', '/logs/connections'] as $uri) {
        $this->get($uri)->assertOk();
    }

    // The download page any signed-in account may open lists the client builds of the
    // organization alone.
    $this->get('/downloads')->assertOk()->assertSee('Acme')->assertDontSee('Globex');

    // Installation-wide pages stay closed to an account of an organization.
    $this->get('/settings')->assertRedirect(route('overview'));
    $this->get('/client-downloads')->assertRedirect(route('overview'));
    $this->get('/roles')->assertRedirect(route('overview'));

    Livewire::test(DeviceList::class)->assertSee('710000001')->assertDontSee('710000002');
    Livewire::test(UserList::class)->assertSee($world['a']['users']->username)->assertDontSee($world['b']['users']->username);
    Livewire::test(GroupList::class)->assertSee('Acme floor')->assertDontSee('Globex floor');
    Livewire::test(StrategyList::class)->assertSee('Acme policy')->assertDontSee('Globex policy');
    Livewire::test(AddressBookManager::class)->assertOk()->assertDontSee('Globex');
});

it('refuses a page of the upstream console that names a row of another organization', function () {
    $world = isolationWorld();

    $this->actingAs($world['manager'], 'web');

    $this->get('/devices/'.$world['b']['devices']->getKey())->assertNotFound();
    $this->get('/devices/'.$world['b']['devices']->getKey().'?share=1')->assertNotFound();
    $this->get('/users/'.$world['b']['users']->getKey())->assertNotFound();

    // A row of another organization named from the device pages of this one.
    Livewire::test(DeviceDetail::class, ['deviceId' => $world['a']['devices']->getKey()])
        ->assertOk()
        ->call('removeFromBook', $world['b']['address_books']->getKey())
        ->assertStatus(404);

    Livewire::test(DeviceShares::class, ['deviceId' => $world['a']['devices']->getKey()])
        ->assertOk()
        ->call('revoke', $world['b']['device_shares']->getKey())
        ->assertStatus(404);

    expect($world['b']['device_shares']->fresh()->revoked_at)->toBeNull()
        ->and($world['b']['entries']->fresh()->alias)->toBe('Globex desk');
});

it('changes nothing of an invitation of another organization that its id is posted for', function () {
    $world = isolationWorld();
    $invitation = $world['b']['invitations'];
    $hash = $invitation->fresh()->token_hash;

    $this->actingAs($world['manager'], 'web');

    // The upstream component answers these with silence: an invitation it cannot find is
    // not there to resend or revoke.
    Livewire::test(InvitationManager::class)->call('resend', $invitation->getKey())->assertOk();
    Livewire::test(InvitationManager::class)->call('revoke', $invitation->getKey())->assertOk();

    expect($invitation->fresh()->token_hash)->toBe($hash)
        ->and($invitation->fresh()->revoked_at)->toBeNull()
        ->and($invitation->fresh()->accepted_at)->toBeNull();
});

it('refuses a Livewire call of the upstream console that names a row of another organization, and leaves the row as it was', function (string $component, string $method, string $table) {
    $world = isolationWorld();

    $this->actingAs($world['manager'], 'web');

    $arguments = array_map(fn (string $table) => $world['b'][$table]->getKey(), explode(',', $table));

    Livewire::test($component)->call($method, ...$arguments)->assertStatus(404);

    // Refused, and nothing done: the row is still there as it was.
    expect($world['b'][$table]->fresh())->not->toBeNull();
})->with([
    'device editor' => [DeviceList::class, 'edit', 'devices'],
    'device delete' => [DeviceList::class, 'deleteDevice', 'devices'],
    'device restore' => [DeviceList::class, 'restoreDevice', 'devices'],
    'device destroy' => [DeviceList::class, 'forceDeleteDevice', 'devices'],
    'device approve' => [DeviceList::class, 'approveDevice', 'devices'],
    'device reject' => [DeviceList::class, 'rejectDevice', 'devices'],
    'user editor' => [UserList::class, 'edit', 'users'],
    'user toggle' => [UserList::class, 'toggleActive', 'users'],
    'user sso approval' => [UserList::class, 'approveSso', 'users'],
    'user 2FA reset' => [UserList::class, 'resetTwoFactor', 'users'],
    'user logout' => [UserList::class, 'forceLogout', 'users'],
    'user delete' => [UserList::class, 'deleteUser', 'users'],
    'user assign devices' => [UserList::class, 'openAssign', 'users'],
    'strategy editor' => [StrategyList::class, 'edit', 'strategies'],
    'strategy toggle' => [StrategyList::class, 'toggleEnabled', 'strategies'],
    'strategy delete' => [StrategyList::class, 'deleteStrategy', 'strategies'],
    'address book entry' => [AddressBookManager::class, 'openEditEntry', 'entries'],
    'address book tag' => [AddressBookManager::class, 'deleteTag', 'tags'],
    'address book rule' => [AddressBookManager::class, 'deleteRule', 'rules'],
]);

it('opens nothing of an address book of another organization that its id is posted for', function () {
    $world = isolationWorld();
    $book = $world['b']['address_books'];

    $this->actingAs($world['manager'], 'web');

    Livewire::test(AddressBookManager::class)
        ->set('selectedBookId', $book->getKey())
        ->assertOk()
        ->assertDontSee('Globex directory')
        ->assertDontSee($world['b']['devices']->rustdesk_id)
        ->assertDontSee('Globex tag');

    expect($world['a']['address_books']->fresh()->entries()->count())->toBe(1);
});

it('refuses a group operation of the upstream console that names a group of another organization', function () {
    $world = isolationWorld();

    $this->actingAs($world['manager'], 'web');

    foreach (['devices' => 'device_groups', 'users' => 'user_groups'] as $type => $table) {
        foreach (['edit', 'deleteGroup'] as $method) {
            Livewire::test(GroupList::class)->call($method, $type, $world['b'][$table]->getKey())->assertStatus(404);
        }
    }

    expect($world['b']['device_groups']->fresh()->name)->toBe('Globex floor')
        ->and($world['b']['user_groups']->fresh()->name)->toBe('Globex staff');
});

it('refuses a Livewire call of the MyTel pages that names a row of another organization', function () {
    $world = isolationWorld();

    $this->actingAs($world['manager'], 'web');

    $b = $world['b'];

    Livewire::test(SupportCases::class)->call('edit', $b['support_cases']->getKey())->assertStatus(404);
    Livewire::test(SupportCases::class)->call('changeStatus', $b['support_cases']->getKey(), 'closed')->assertStatus(404);
    Livewire::test(SupportCases::class)->call('delete', $b['support_cases']->getKey())->assertStatus(404);

    Livewire::test(Teams::class)->call('select', $b['teams']->getKey())->assertStatus(404);
    Livewire::test(Teams::class)->call('edit', $b['teams']->getKey())->assertStatus(404);
    Livewire::test(Teams::class)->call('delete', $b['teams']->getKey())->assertStatus(404);

    Livewire::test(Departments::class)->call('edit', $b['departments']->getKey())->assertStatus(404);
    Livewire::test(Departments::class)->call('delete', $b['departments']->getKey())->assertStatus(404);

    Livewire::test(Webhooks::class)->call('edit', $b['webhooks']->getKey())->assertStatus(404);
    Livewire::test(Webhooks::class)->call('toggle', $b['webhooks']->getKey())->assertStatus(404);
    Livewire::test(Webhooks::class)->call('rotateSecret', $b['webhooks']->getKey())->assertStatus(404);
    Livewire::test(Webhooks::class)->call('sendTest', $b['webhooks']->getKey())->assertStatus(404);
    Livewire::test(Webhooks::class)->call('delete', $b['webhooks']->getKey())->assertStatus(404);

    expect($b['support_cases']->fresh()->status)->toBe('open')
        ->and($b['teams']->fresh()->name)->toBe('Globex team')
        ->and($b['departments']->fresh()->name)->toBe('Globex desk')
        ->and($b['webhooks']->fresh()->is_active)->toBeTrue()
        ->and($b['webhooks']->fresh()->secret)->not->toBeNull()
        ->and($b['customer_notes']->fresh()->body)->toBe('Globex note');
});

it('leaves the devices of another organization alone under the bulk actions, with their ids posted by hand', function () {
    $world = isolationWorld();
    $theirs = [$world['globexDevice']->getKey(), $world['b']['devices']->getKey()];

    $this->actingAs($world['manager'], 'web');

    Livewire::test(DeviceList::class)->set('selected', $theirs)->call('setIncomingOnly', true)->assertOk();
    Livewire::test(DeviceList::class)->set('selected', $theirs)->call('bulkDelete')->assertOk();
    Livewire::test(DeviceList::class)->set('selected', $theirs)->call('moveSelectedToGroup')->assertOk();
    Livewire::test(DeviceList::class)->set('selected', $theirs)->call('addSelectedToBook')->assertOk();

    foreach ([$world['globexDevice'], $world['b']['devices']] as $device) {
        expect($device->fresh()->trashed())->toBeFalse()
            ->and($device->fresh()->can_initiate)->not->toBeFalse()
            ->and($device->fresh()->device_group_id)->toBe($device->device_group_id);
    }
});

// --- Exports ----------------------------------------------------------------------

it('exports only the rows of the organization', function () {
    $world = isolationWorld();

    foreach (['a', 'b'] as $side) {
        $n = $side === 'a' ? 0 : 1;
        $row = $world[$side];

        AuditConnection::create(['action' => 'new', 'conn_id' => $n + 1, 'rustdesk_id' => $row['devices']->rustdesk_id, 'uuid' => 'u'.$n]);
        LoginLog::forceCreate(['user_id' => $row['users']->getKey(), 'username' => $row['users']->username, 'successful' => true]);
        ConsoleAudit::forceCreate(['user_id' => $row['users']->getKey(), 'username' => $row['users']->username, 'action' => 'user.update', 'summary' => $side.' changed an account']);
    }

    $this->actingAs($world['manager'], 'web');

    $devices = exportCsv(app(DeviceList::class), 'exportCsv');
    $connections = exportCsv(app(ConnectionLog::class), 'export');
    $logins = exportCsv(app(LoginLogList::class), 'export');
    $console = exportCsv(app(ConsoleAuditList::class), 'export');
    $transfers = exportCsv(app(FileTransferLog::class), 'export');
    $alarms = exportCsv(app(AlarmLogList::class), 'export');

    expect($devices)->toContain('710000001')->not->toContain('710000002')
        ->and($connections)->toContain($world['a']['devices']->rustdesk_id)->not->toContain($world['b']['devices']->rustdesk_id)
        ->and($logins)->toContain($world['a']['users']->username)->not->toContain($world['b']['users']->username)
        ->and($console)->toContain('a changed an account')->not->toContain('b changed an account')
        ->and($transfers)->not->toContain($world['b']['devices']->rustdesk_id)
        ->and($alarms)->toBeString();
});

// --- Address books ----------------------------------------------------------------

it('keeps the address books of another organization out of reach of the client API', function () {
    $world = isolationWorld();
    $entry = $world['b']['entries']->fresh()->toArray();
    $tag = $world['b']['tags']->fresh()->toArray();

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech']))
        ->postJson('/api/ab/shared/profiles')->assertOk()->assertSee('Acme directory')->assertDontSee('Globex');

    $calls = [
        ['post', '/api/ab/peers?ab='.$world['b']['address_books']->guid, []],
        ['post', '/api/ab/peer/add/'.$world['b']['address_books']->guid, ['id' => '730000301']],
        ['put', '/api/ab/peer/update/'.$world['b']['address_books']->guid, ['id' => '710000002']],
        ['delete', '/api/ab/peer/'.$world['b']['address_books']->guid, ['id' => '710000002']],
        ['post', '/api/ab/tags/'.$world['b']['address_books']->guid, ['name' => 'Taken over']],
        ['put', '/api/ab/tag/update/'.$world['b']['address_books']->guid, ['name' => 'Taken over']],
        ['delete', '/api/ab/tag/'.$world['b']['address_books']->guid, ['name' => 'Taken over']],
    ];

    foreach ($calls as [$method, $uri, $body]) {
        $answer = $this->withHeaders(Tenancy::clientHeaders($world['acmeTech']))->json($method, $uri, $body);

        expect($answer->json('error'))->toBeString();
    }

    // Globex's book is as it was: its one entry, its one tag, nothing added or renamed.
    expect($world['b']['entries']->fresh()->toArray())->toBe($entry)
        ->and($world['b']['tags']->fresh()->toArray())->toBe($tag)
        ->and(AddressBookEntry::where('address_book_id', $world['b']['address_books']->getKey())->count())->toBe(1)
        ->and(Tag::where('address_book_id', $world['b']['address_books']->getKey())->count())->toBe(1);

    // An address-book rule grants access to a book; the grant names accounts and groups,
    // and another organization's are not there to be named.
    $this->actingAs($world['manager'], 'web');

    Livewire::test(AddressBookManager::class)
        ->set('selectedBookId', $world['a']['address_books']->getKey())
        ->call('openAddRule')
        ->set('ruleSubjectType', 'user')
        ->set('ruleSubjectId', $world['b']['users']->getKey())
        ->call('addRule');

    expect(AddressBookRule::query()->where('subject_id', $world['b']['users']->getKey())->exists())->toBeFalse();
});

// --- Client API: audit records ----------------------------------------------------

it('refuses an audit record the client of one organization posts for a device of another', function () {
    $world = isolationWorld();

    // The tokenless endpoints honour a client bearer for exactly this: a client whose
    // account is of one organization names the id and the uuid of another's device.
    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '710000001'))
        ->postJson('/api/audit/conn', [
            'id' => $world['b']['devices']->rustdesk_id, 'uuid' => $world['b']['devices']->uuid,
            'action' => 'new', 'conn_id' => 99,
        ])
        ->assertNotFound();

    // A session of Globex's device, and a note on it from Acme's client.
    AuditConnection::forceCreate(['action' => 'authorized', 'conn_id' => 77, 'rustdesk_id' => $world['b']['devices']->rustdesk_id, 'uuid' => 'u77', 'from_peer' => '710000001', 'guid' => 'globex-session']);

    $this->withHeaders(Tenancy::clientHeaders($world['acmeTech'], '710000001'))
        ->putJson('/api/audit', ['guid' => 'globex-session', 'note' => 'written from outside'])
        ->assertNotFound();

    expect(AuditConnection::withoutGlobalScopes()->where('conn_id', 99)->exists())->toBeFalse()
        ->and(AuditConnection::withoutGlobalScopes()->where('conn_id', 77)->value('note'))->toBeNull();
});

// --- Rows that carry no organization but join two that do --------------------------

it('never lets a strategy of one organization be assigned to a device, an account or a folder of another', function () {
    $world = isolationWorld();
    $b = $world['b'];
    $strategy = $world['a']['strategies'];

    $this->actingAs($world['manager'], 'web');

    // The Strategies screen validates the posted ids against the bare tables, so the ids
    // of Globex's rows pass; the write itself is what is held.
    Livewire::test(StrategyList::class)
        ->call('openAssign', $strategy->getKey())
        ->assertOk()
        ->set('assignDeviceIds', [$b['devices']->getKey(), $world['globexDevice']->getKey()])
        ->set('assignUserIds', [$b['users']->getKey()])
        ->set('assignGroupIds', [$b['device_groups']->getKey()])
        ->call('saveAssign')
        ->assertStatus(403);

    foreach ([['devices', $world['globexDevice']], ['devices', $b['devices']]] as [$table, $device]) {
        expect(Strategy::assignedStrategyId(Strategy::LEVEL_DEVICE, $device->getKey()))->toBeNull()
            ->and($device->fresh()->strategy_id_resolved)->toBeNull();
    }

    expect(Strategy::assignedStrategyId(Strategy::LEVEL_USER, $b['users']->getKey()))->toBeNull()
        ->and(Strategy::assignedStrategyId(Strategy::LEVEL_DEVICE_GROUP, $b['device_groups']->getKey()))->toBeNull();

    // Taking Globex's assignment away is the same write the other way round.
    expect(fn () => Strategy::assignTo(Strategy::LEVEL_DEVICE, $world['globexDevice']->getKey(), null))
        ->toThrow(AuthorizationException::class);

    // Inside Acme, the screen works as it always did.
    Livewire::test(StrategyList::class)
        ->call('openAssign', $strategy->getKey())
        ->set('assignDeviceIds', [$world['a']['devices']->getKey()])
        ->call('saveAssign')
        ->assertOk();

    expect(Strategy::assignedStrategyId(Strategy::LEVEL_DEVICE, $world['a']['devices']->getKey()))->toBe($strategy->getKey());

    // The platform files any strategy anywhere, but never the strategy of one organization onto the row of another.
    app('auth')->forgetGuards();

    $this->actingAs(Tenancy::admin(), 'web');

    expect(fn () => Strategy::assignTo(Strategy::LEVEL_DEVICE, $world['globexDevice']->getKey(), $strategy->getKey()))
        ->toThrow(AuthorizationException::class);

    Strategy::assignTo(Strategy::LEVEL_DEVICE, $world['globexDevice']->getKey(), $b['strategies']->getKey());

    expect(Strategy::assignedStrategyId(Strategy::LEVEL_DEVICE, $world['globexDevice']->getKey()))->toBe($b['strategies']->getKey());
});

it('refuses an address book owned by an account of another organization', function () {
    $world = isolationWorld();
    app('auth')->forgetGuards();
    $headers = Tenancy::bearer(Tenancy::apiToken($world['manager']));

    $this->withHeaders($headers)->postJson('/api/v1/address-books', [
        'name' => 'Looking over the fence', 'owner_user_id' => $world['b']['users']->getKey(),
    ])->assertStatus(422)->assertJsonValidationErrors('owner_user_id');

    $this->withHeaders($headers)->putJson('/api/v1/address-books/'.$world['a']['address_books']->getKey(), [
        'name' => 'Acme directory', 'owner_user_id' => $world['b']['users']->getKey(),
    ])->assertStatus(422)->assertJsonValidationErrors('owner_user_id');

    expect(AddressBook::withoutGlobalScopes()->where('name', 'Looking over the fence')->exists())->toBeFalse()
        ->and($world['a']['address_books']->fresh()->owner_user_id)->toBe($world['a']['users']->getKey());
});

// --- Administrator API ------------------------------------------------------------

it('answers the administrator API with the rows of the organization alone, on every resource it has', function () {
    $world = isolationWorld();
    app('auth')->forgetGuards();
    $headers = Tenancy::bearer(Tenancy::apiToken($world['manager']));

    $this->withHeaders($headers)->getJson('/api/v1/users')->assertJsonPath('total', 3);
    $this->withHeaders($headers)->getJson('/api/v1/user-groups')->assertJsonPath('total', 2);
    $this->withHeaders($headers)->getJson('/api/v1/device-groups')->assertJsonPath('total', 2);
    $this->withHeaders($headers)->getJson('/api/v1/devices')->assertJsonPath('total', 2);
    $this->withHeaders($headers)->getJson('/api/v1/address-books')->assertJsonPath('total', 2);
    $this->withHeaders($headers)->getJson('/api/v1/audits/conn')->assertJsonCount(0, 'data');
});

it('refuses every administrator API call that names a row of another organization', function () {
    $world = isolationWorld();
    $b = $world['b'];
    app('auth')->forgetGuards();
    $headers = Tenancy::bearer(Tenancy::apiToken($world['manager']));

    $requests = [
        ['get', '/api/v1/users/{users}'],
        ['post', '/api/v1/users/{users}/disable'],
        ['post', '/api/v1/users/{users}/force-logout'],
        ['delete', '/api/v1/users/{users}'],
        ['get', '/api/v1/devices/{devices}'],
        ['post', '/api/v1/devices/{devices}/disable'],
        ['delete', '/api/v1/devices/{devices}'],
        ['get', '/api/v1/user-groups/{user_groups}'],
        ['put', '/api/v1/user-groups/{user_groups}'],
        ['delete', '/api/v1/user-groups/{user_groups}'],
        ['get', '/api/v1/device-groups/{device_groups}'],
        ['delete', '/api/v1/device-groups/{device_groups}'],
        ['get', '/api/v1/address-books/{address_books}'],
        ['put', '/api/v1/address-books/{address_books}'],
        ['delete', '/api/v1/address-books/{address_books}'],
        ['get', '/api/v1/address-books/{address_books}/peers'],
        ['post', '/api/v1/address-books/{address_books}/peers'],
        ['post', '/api/v1/address-books/{address_books}/tags'],
        ['post', '/api/v1/address-books/{address_books}/rules'],
    ];

    foreach ($requests as [$method, $uri]) {
        $uri = preg_replace_callback('/\{(\w+)\}/', fn (array $m) => (string) $b[$m[1]]->getKey(), $uri);

        $this->json($method, $uri, [], $headers)->assertNotFound();
    }

    // Membership joins two rows: neither a group nor a member of another organization can
    // be joined to a row of this one.
    $joins = [
        ['post', '/api/v1/user-groups/'.$b['user_groups']->getKey().'/members', 'user_id', $world['a']['users']->getKey()],
        ['post', '/api/v1/user-groups/'.$world['a']['user_groups']->getKey().'/members', 'user_id', $b['users']->getKey()],
        ['post', '/api/v1/device-groups/'.$b['device_groups']->getKey().'/members', 'device_id', $world['a']['devices']->getKey()],
        ['post', '/api/v1/device-groups/'.$world['a']['device_groups']->getKey().'/members', 'device_id', $b['devices']->getKey()],
    ];

    foreach ($joins as [$method, $uri, $field, $id]) {
        $this->json($method, $uri, [$field => $id, 'rustdesk_id' => '', 'user_name' => '', 'username' => ''], $headers)->assertNotFound();
    }

    expect($b['users']->fresh()->is_active)->toBeTrue()
        ->and($b['users']->fresh()->deleted_at)->toBeNull()
        ->and($b['devices']->fresh()->trashed())->toBeFalse()
        ->and($b['devices']->fresh()->device_group_id)->toBeNull()
        ->and($b['user_groups']->fresh()->name)->toBe('Globex staff')
        ->and($b['device_groups']->fresh()->name)->toBe('Globex floor')
        ->and($b['address_books']->fresh()->name)->toBe('Globex directory')
        ->and($world['a']['devices']->fresh()->device_group_id)->toBeNull()
        ->and($b['user_groups']->fresh()->users()->count())->toBe(0)
        ->and($world['a']['user_groups']->fresh()->users()->count())->toBe(0);
});

// --- Share links ------------------------------------------------------------------

it('keeps the share links of another organization\'s devices out of reach of the console', function () {
    $world = isolationWorld();
    $b = $world['b'];

    $this->actingAs($world['manager'], 'web');

    // The component of Globex's device, and a share of Globex's device named from Acme's.
    $this->get('/devices/'.$b['devices']->getKey().'?share=1')->assertNotFound();

    Livewire::test(DeviceShares::class, ['deviceId' => $world['a']['devices']->getKey()])
        ->assertOk()
        ->call('revoke', $b['device_shares']->getKey())
        ->assertStatus(404);

    expect($b['device_shares']->fresh()->revoked_at)->toBeNull();
});

// --- Webhooks ---------------------------------------------------------------------

it('delivers an event to the webhooks of its organization alone', function () {
    config(['mytel.webhooks.allow_private_networks' => true]);
    Http::fake();

    $world = isolationWorld();

    WebhookEvents::dispatch('customer.created', $world['acme']->getKey(), ['contact_person' => 'Ann Acme']);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:9999/acme'
        && str_contains($request->body(), 'Ann Acme'));
    Http::assertNotSent(fn ($request) => $request->url() === 'http://127.0.0.1:9999/globex');

    // An event of Globex, raised while Globex's own manager is the one signed in: the page
    // and the model agree on the organization, and only Globex's webhook hears of it.
    app('auth')->forgetGuards();

    $this->actingAs(Tenancy::user($world['globex'], SystemRoles::ORGANIZATION_ADMINISTRATOR), 'web');

    Customer::create(['contact_person' => 'Gary Globex']);

    $toGlobex = collect(Http::recorded())
        ->filter(fn (array $recorded) => $recorded[0]->url() === 'http://127.0.0.1:9999/globex');

    expect($toGlobex)->toHaveCount(1)
        ->and($toGlobex->first()[0]->body())->toContain('Gary Globex')
        ->and($toGlobex->first()[0]->body())->not->toContain('Ann Acme')
        ->and(collect(Http::recorded())->filter(fn (array $recorded) => $recorded[0]->url() === 'http://127.0.0.1:9999/acme'))->toHaveCount(1);
});

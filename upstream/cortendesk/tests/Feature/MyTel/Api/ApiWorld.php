<?php

namespace Tests\Feature\MyTel\Api;

use App\Models\AddressBookEntry;
use App\Models\AddressBookRule;
use App\Models\ApiToken;
use App\Models\AuditConnection;
use App\Models\DeviceGroup;
use App\Models\Invitation;
use App\Models\Tag;
use App\Models\User;
use App\Models\UserGroup;
use App\MyTel\Models\CustomerNote;
use App\MyTel\Models\Department;
use App\MyTel\Models\SupportCase;
use App\MyTel\Models\Team;
use App\MyTel\Models\Webhook;
use App\MyTel\Tenancy\SystemRoles;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use LogicException;
use Tests\Feature\MyTel\Tenancy\Tenancy;
use Tests\TestCase;

/**
 * Builders for the API tests.
 *
 * `world()` is one row of everything the API serves in each of two
 * organizations, Acme and Globex, an organization that holds nothing (Initech)
 * and a platform administrator. Rows are filed into their organization
 * explicitly, and no grant of any kind is made: what an organization-bound
 * account does not see is the tenant scope's doing.
 *
 * The keys are "<organization><Resource>" — acmeCustomer, globexCustomer —
 * so a path parameter {customer} of a path that names Globex reads off directly.
 */
final class ApiWorld
{
    /** Every resource at its highest level, except the ones named. */
    public static function all(array $except = []): array
    {
        return array_fill_keys(array_values(array_diff(ApiToken::RESOURCES, $except)), 'rw');
    }

    /** A token of $creator, shown once. @return array{0: ApiToken, 1: string} */
    public static function issue(User $creator, array $permissions = [], ?DateTimeInterface $expiresAt = null): array
    {
        return ApiToken::issue($creator, 'test-'.Str::random(6), $permissions ?: self::all(), $expiresAt);
    }

    public static function token(User $creator, array $permissions = []): string
    {
        return self::issue($creator, $permissions)[1];
    }

    /** Bearer headers, for the tests that use withHeaders() themselves. @return array<string, string> */
    public static function headers(?string $token = null): array
    {
        return array_filter(['Accept' => 'application/json', 'Authorization' => $token === null ? null : 'Bearer '.$token]);
    }

    /** The error envelope. @return array{code: int, data: null, message: string} */
    public static function error(int $status, string $message): array
    {
        return ['code' => $status, 'data' => null, 'message' => $message];
    }

    /**
     * Every route under /api/v1: method, path, and the permission its route
     * declares ("user:rw") or null where a valid token is all it takes.
     *
     * @return list<array{0: string, 1: string, 2: ?string}>
     */
    public static function routes(): array
    {
        $routes = [];

        foreach (Route::getRoutes() as $route) {
            $path = '/'.ltrim($route->uri(), '/');

            // The route that answers "method not allowed" for the methods a path does not
            // take is every other method of that path, not an endpoint of its own.
            if ($path !== '/api/v1' && ! str_starts_with($path, '/api/v1/')) {
                continue;
            }

            if (str_starts_with((string) $route->getName(), 'api-v1-not-allowed:')) {
                continue;
            }

            $permission = collect($route->gatherMiddleware())
                ->filter(fn ($middleware) => is_string($middleware) && str_starts_with($middleware, 'api-token-can:'))
                ->map(fn ($middleware) => str_replace(',', ':', substr($middleware, strlen('api-token-can:'))))
                ->first();

            foreach ($route->methods() as $method) {
                if (! in_array($method, ['HEAD', 'OPTIONS'], true)) {
                    $routes[] = [$method, $path, $permission];
                }
            }
        }

        return $routes;
    }

    /** @return array<string, Model> */
    public static function world(): array
    {
        $platform = User::factory()->admin()->create(['username' => 'platform.admin']);
        $acme = Tenancy::organization('Acme');
        $globex = Tenancy::organization('Globex');

        $world = [
            'platform' => $platform,
            'acme' => $acme,
            'globex' => $globex,
            'empty' => Tenancy::organization('Initech'),
            'acmeAdmin' => Tenancy::user($acme, SystemRoles::ORGANIZATION_ADMINISTRATOR, ['username' => 'acme.admin']),
            'acmeUser' => Tenancy::user($acme, SystemRoles::TECHNICIAN, ['username' => 'acme.tech']),
            'globexAdmin' => Tenancy::user($globex, SystemRoles::ORGANIZATION_ADMINISTRATOR, ['username' => 'globex.admin']),
        ];

        $world['acmeDevice'] = Tenancy::device($acme, '710000001');
        $world['globexDevice'] = Tenancy::device($globex, '710000002');
        $world['acmeUserGroup'] = UserGroup::forceCreate(['name' => 'World user group', 'organization_id' => $acme->getKey()]);
        $world['acmeDeviceGroup'] = DeviceGroup::forceCreate(['name' => 'World device group', 'organization_id' => $acme->getKey()]);
        $world['globexDeviceGroup'] = DeviceGroup::forceCreate(['name' => 'Globex device group', 'organization_id' => $globex->getKey()]);
        $world['acmeBook'] = Tenancy::book($world['acmeUser'], 'World book');
        $world['globexBook'] = Tenancy::book($world['globexAdmin'], 'Globex book');

        foreach (['acme' => $acme, 'globex' => $globex] as $name => $organization) {
            $id = $organization->getKey();
            $customer = Tenancy::customer($organization, $name === 'acme' ? 'Ann Acme' : 'Gary Globex');

            $world[$name.'Department'] = Department::forceCreate(['organization_id' => $id, 'name' => ucfirst($name).' desks']);
            $world[$name.'Team'] = Team::forceCreate(['organization_id' => $id, 'name' => ucfirst($name).' team']);
            $world[$name.'Customer'] = $customer;
            $world[$name.'SupportCase'] = SupportCase::forceCreate([
                'organization_id' => $id, 'customer_id' => $customer->getKey(), 'subject' => 'Printer will not print',
            ]);
            $world[$name.'Webhook'] = Webhook::forceCreate([
                'organization_id' => $id, 'name' => ucfirst($name).' hook', 'url' => 'http://127.0.0.1:9999/hook',
                'secret' => 'whsec_'.Str::random(16), 'events' => [Webhook::EVENT_CASE_CREATED], 'is_active' => true,
            ]);
            $invitation = Invitation::issue(['email' => "invite@$name.test", 'username' => "$name.invite"], $world['acmeAdmin'])[0];
            $invitation->forceFill(['organization_id' => $id])->save();
            $world[$name.'Invitation'] = $invitation;
        }

        // Acme's team has two members and serves its customer; the customer has the device.
        $world['acmeTeam']->members()->attach([$world['acmeUser']->getKey(), $world['acmeAdmin']->getKey()]);
        $world['acmeTeam']->customers()->attach($world['acmeCustomer']->getKey());
        $world['acmeCustomer']->devices()->attach($world['acmeDevice']->getKey());
        DB::table('devices')->where('id', $world['acmeDevice']->getKey())->update(['customer_id' => $world['acmeCustomer']->getKey()]);

        $world += [
            'acmePeer' => AddressBookEntry::forceCreate([
                'address_book_id' => $world['acmeBook']->getKey(), 'rustdesk_id' => '710000001', 'alias' => 'Reception',
            ]),
            'acmeTag' => Tag::forceCreate([
                'address_book_id' => $world['acmeBook']->getKey(), 'name' => 'World tag', 'color' => 0xFF112233,
            ]),
            'acmeRule' => AddressBookRule::forceCreate([
                'address_book_id' => $world['acmeBook']->getKey(), 'subject_type' => 'everyone', 'permission' => AddressBookRule::PERM_READ,
            ]),
            'acmeNote' => CustomerNote::forceCreate([
                'organization_id' => $acme->getKey(), 'customer_id' => $world['acmeCustomer']->getKey(),
                'user_id' => $world['acmeUser']->getKey(), 'body' => 'Called back: the queue was paused.',
            ]),
            // A second token of the platform administrator, for the routes that name a token.
            'spareToken' => self::issue($platform, ['user' => 'r'])[0],
        ];

        // A session each: Acme's closed, Acme's still open, Globex's closed.
        foreach ([['710000001', true], ['710000001', false], ['710000002', true]] as [$rustdeskId, $closed]) {
            AuditConnection::create([
                'action' => 'new', 'rustdesk_id' => $rustdeskId, 'from_peer' => '700000009',
                'ip' => '198.51.100.7', 'conn_type' => 0, 'session_id' => (string) Str::uuid(),
                'closed_at' => $closed ? now()->subMinutes(5) : null,
            ]);
        }

        return $world;
    }

    /**
     * One request. $body null sends no body at all; a string is sent as the
     * raw body, for the tests of a body that is not one JSON object.
     *
     * The request guard remembers its user for the life of the application,
     * and tests reuse one across requests, so the guards are forgotten first,
     * the way the upstream client-API tests do.
     *
     * @param  array<string, mixed>|string|null  $body
     */
    public static function call(TestCase $test, string $method, string $uri, ?string $token = null, array|string|null $body = null): TestResponse
    {
        app('auth')->forgetGuards();

        $server = array_filter(['HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => $token === null ? null : 'Bearer '.$token]);
        $content = '';

        if ($body !== null) {
            $server['CONTENT_TYPE'] = 'application/json';
            // An empty array is sent as the empty object.
            $content = is_string($body) ? $body : ($body === [] ? '{}' : (json_encode($body) ?: '{}'));
        }

        return $test->call($method, $uri, [], [], [], $server, $content);
    }

    /** Path parameters whose row the world keeps under another name than "<parameter>". */
    private const ROWS = ['addressBook' => 'Book'];

    /**
     * The value a path parameter takes in a world: the row's id. {user},
     * {customer}, {supportCase}… read the Acme row ("acmeCustomer"); {id} is
     * the empty organization under /organizations and a token elsewhere.
     * "{organization}Parameter" in a path ({globexCustomer}) reads that
     * organization's row.
     */
    public static function param(string $name, string $path, array $world): string
    {
        $key = self::ROWS[$name] ?? $name;

        $row = match (true) {
            $name === 'id' && str_contains($path, '/organizations/') => $world['empty'],
            $name === 'id' => $world['spareToken'],
            default => $world['acme'.ucfirst($key)] ?? throw new LogicException("No row of the world for the path parameter {{$name}}."),
        };

        return (string) $row->getKey();
    }

    /**
     * A documented path as a request to a world: every {parameter} replaced.
     * "{organization}Parameter" names the row of that organization, so
     * {globexCustomer} on a path that documents {customer} reads Globex's row.
     */
    public static function uri(string $path, array $world): string
    {
        return preg_replace_callback('/\{(globex|acme)?(\w+)\}/', function (array $match) use ($path, $world): string {
            [, $organization, $name] = $match;

            if ($organization !== '') {
                $key = $organization.ucfirst(self::ROWS[$name] ?? $name);

                return (string) ($world[$key] ?? throw new LogicException("No row {$key} in the world."))->getKey();
            }

            return self::param($name, $path, $world);
        }, $path) ?? throw new LogicException("The path $path could not be read.");
    }
}

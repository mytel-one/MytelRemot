<?php

/*
|--------------------------------------------------------------------------
| API-005 — the directory, the console state and the relay status
|--------------------------------------------------------------------------
*/

use App\Contracts\TcpProbe;
use App\Models\RelaySession;
use App\Models\Setting;
use App\Models\User;
use Tests\Feature\MyTel\Api\ApiWorld;

it('answers the directory, without a token, with the version and every endpoint with its permission', function () {
    $data = ApiWorld::call($this, 'GET', '/api/v1')->assertOk()->assertJson(['code' => 0, 'message' => ''])->json('data');

    expect(array_keys($data))->toBe(['version', 'resources'])
        ->and($data['version'])->toBe(config('cortendesk.api_version'))
        ->and(array_column($data['resources'], 'name'))->toBe([
            'address-books', 'audits', 'customers', 'departments', 'device-groups', 'devices', 'health', 'invitations',
            'organizations', 'relay-status', 'sessions', 'support-cases', 'teams', 'tokens', 'user-groups', 'users', 'webhooks',
        ]);

    // Every endpoint the router serves, except the directory itself, with the permission its route declares.
    $served = collect(ApiWorld::routes())
        ->filter(fn ($route) => $route[1] !== '/api/v1')
        ->map(fn ($route) => $route[0].' '.$route[1].' => '.json_encode($route[2]))
        ->sort()->values()->all();

    $listed = collect($data['resources'])
        ->flatMap(fn ($resource) => array_map(fn ($endpoint) => $endpoint['method'].' '.$endpoint['path'].' => '.json_encode($endpoint['permission']), $resource['endpoints']))
        ->sort()->values()->all();

    expect($listed)->toBe($served);

    foreach ($data['resources'] as $resource) {
        expect(array_keys($resource))->toBe(['name', 'platform_only', 'endpoints'])
            ->and($resource['platform_only'])->toBe($resource['name'] === 'organizations', $resource['name']);

        foreach ($resource['endpoints'] as $endpoint) {
            expect(array_keys($endpoint))->toBe(['method', 'path', 'permission']);
        }
    }

    // Read off the route table: a permission is written where the route declares it.
    $byPath = [];

    foreach ($data['resources'] as $resource) {
        foreach ($resource['endpoints'] as $endpoint) {
            $byPath[$endpoint['method'].' '.$endpoint['path']] = $endpoint['permission'];
        }
    }

    expect($byPath['GET /api/v1/users'])->toBe('user:r')
        ->and($byPath['POST /api/v1/users'])->toBe('user:rw')
        ->and($byPath['DELETE /api/v1/users/{user}'])->toBe('user:rw')
        ->and($byPath['GET /api/v1/sessions/active'])->toBe('audit:r')
        ->and($byPath['GET /api/v1/relay-status'])->toBe('setting:r')
        ->and($byPath['GET /api/v1/health'])->toBeNull();
});

it('answers the console state — version, database, ID server and relay — and says 503 when it is not ready', function () {
    $token = ApiWorld::token(User::factory()->admin()->create());
    $healthy = ['version' => config('cortendesk.api_version'), 'database' => true, 'id_server' => true, 'relay_server' => true, 'ready' => true];

    ApiWorld::call($this, 'GET', '/api/v1/health', $token)->assertOk()
        ->assertExactJson(['code' => 0, 'data' => $healthy, 'message' => '']);

    // An ID server that does not answer: the facts stay in data, the status and code say 503.
    Setting::put('id_server', '10.0.0.5:21116');

    $this->app->instance(TcpProbe::class, new class implements TcpProbe
    {
        public function check(string $host, int $port, float $timeout): array
        {
            return ['ok' => false, 'latency_ms' => null, 'error' => 'Connection refused'];
        }
    });

    $down = ApiWorld::call($this, 'GET', '/api/v1/health', $token)->assertStatus(503);

    expect($down->json('code'))->toBe(503)
        ->and($down->json('data'))->toBe(['version' => config('cortendesk.api_version'), 'database' => true, 'id_server' => false, 'relay_server' => true, 'ready' => false])
        ->and($down->json('message'))->toBe('Not ready.')
        ->and($down->getContent())->not->toContain('10.0.0.5')->not->toContain('21116')->not->toContain('Connection refused');
});

it('answers the relay status the console reads, with no address in it', function () {
    $token = ApiWorld::token(User::factory()->admin()->create());

    $empty = ApiWorld::call($this, 'GET', '/api/v1/relay-status', $token)->assertOk()->json('data');

    expect(array_keys($empty))->toBe(['ready', 'configured', 'reachable', 'latency_ms', 'pool_size', 'embedded', 'limits', 'active_relay_sessions', 'checked_at'])
        // Nothing saved: an empty pool is no readiness dependency, and there is no relay server to be reachable.
        ->and($empty['ready'])->toBeTrue()->and($empty['configured'])->toBeFalse()->and($empty['reachable'])->toBeFalse()
        ->and($empty['latency_ms'])->toBeNull()->and($empty['pool_size'])->toBe(0)
        ->and($empty['embedded'])->toBeFalse()->and($empty['limits'])->toBeNull()
        ->and($empty['active_relay_sessions'])->toBe(0)->and($empty['checked_at'])->toBeString();

    // A saved relay server that answers, and a session it is still carrying.
    Setting::put('relay_server', 'relay.private.example:21117');
    Setting::put('relay_servers', json_encode([['address' => 'relay.private.example:21117', 'geo' => 'eu']]));

    $this->app->instance(TcpProbe::class, new class implements TcpProbe
    {
        public function check(string $host, int $port, float $timeout): array
        {
            return ['ok' => true, 'latency_ms' => 7, 'error' => null];
        }
    });

    RelaySession::forceCreate(['uuid' => 'rs-1', 'rustdesk_id' => '710000001', 'conn_type' => 0, 'started_at' => now()->subMinute()]);

    $up = ApiWorld::call($this, 'GET', '/api/v1/relay-status', $token)->assertOk()->json('data');

    expect($up['ready'])->toBeTrue()->and($up['configured'])->toBeTrue()->and($up['reachable'])->toBeTrue()
        ->and($up['latency_ms'])->toBe(7)->and($up['pool_size'])->toBe(1)->and($up['active_relay_sessions'])->toBe(1)
        ->and(json_encode($up))->not->toContain('relay.private.example')->not->toContain('21117');

    // The relay does not answer: not ready, and still no address in the answer.
    $this->app->instance(TcpProbe::class, new class implements TcpProbe
    {
        public function check(string $host, int $port, float $timeout): array
        {
            return ['ok' => false, 'latency_ms' => null, 'error' => 'timed out'];
        }
    });

    $down = ApiWorld::call($this, 'GET', '/api/v1/relay-status', $token)->assertOk()->json('data');

    expect($down['ready'])->toBeFalse()->and($down['reachable'])->toBeFalse()->and($down['latency_ms'])->toBeNull()
        ->and(json_encode($down))->not->toContain('relay.private.example')->not->toContain('timed out');
});

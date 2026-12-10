<?php

use App\Http\Controllers\AdminApi\AddressBooksController;
use App\Http\Controllers\AdminApi\AuditsController;
use App\Http\Controllers\AdminApi\CustomersController;
use App\Http\Controllers\AdminApi\DepartmentsController;
use App\Http\Controllers\AdminApi\DeviceGroupsController;
use App\Http\Controllers\AdminApi\DevicesController;
use App\Http\Controllers\AdminApi\HealthController;
use App\Http\Controllers\AdminApi\IndexController;
use App\Http\Controllers\AdminApi\InvitationsController;
use App\Http\Controllers\AdminApi\OrganizationsController;
use App\Http\Controllers\AdminApi\RelayStatusController;
use App\Http\Controllers\AdminApi\SessionsController;
use App\Http\Controllers\AdminApi\SupportCasesController;
use App\Http\Controllers\AdminApi\TeamsController;
use App\Http\Controllers\AdminApi\TokensController;
use App\Http\Controllers\AdminApi\UserGroupsController;
use App\Http\Controllers\AdminApi\UsersController;
use App\Http\Controllers\AdminApi\WebhooksController;
use App\Http\Controllers\Api\AddressBookController;
use App\Http\Controllers\Api\AuditController;
use App\Http\Controllers\Api\ClientAuthController;
use App\Http\Controllers\Api\ClientOidcController;
use App\Http\Controllers\Api\GroupTabController;
use App\Http\Controllers\Api\ServerLinkController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\WebClientController;
use App\Http\Middleware\VerifyServerSecret;
use App\MyTel\Api\ApiAuth;
use App\MyTel\Api\ApiBindings;
use App\MyTel\Api\ApiThrottle;
use App\MyTel\Api\Envelope;
use App\MyTel\Api\JsonErrors;
use App\MyTel\Api\JsonObjectBody;
use App\MyTel\Api\PlatformOnly;
use App\MyTel\Api\TenantWrite;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Middleware order of the admin automation API (v1)
|--------------------------------------------------------------------------
| A request to /api/v1 goes through its middleware in this order:
|
|   JsonErrors, ApiAuth, ApiThrottle, JsonObjectBody, api-token-can, PlatformOnly, TenantWrite, ApiBindings
|
| - JsonErrors first, so that every refusal — 401, 403, 404, 422 and 429 alike
|   — leaves in the one envelope shape.
| - the token and its permission before the row lookup: a token without the
|   permission is answered 403 on every id alike and cannot tell which exist.
| - TenantWrite on the write routes only (the last but one), for an account
|   that is held to no organization at all.
|
| The framework's Authenticate, ThrottleRequests and SubstituteBindings would
| not keep that order. The router moves them ahead of every other middleware
| of a route whenever it sorts by its default list, and that is the list it
| sorts by once the routes are cached (`route:cache`, which the image runs on
| every start): a routes file is read when the cache is built, not when a
| request is answered, so nothing written here could change the list then.
|
| So none of the three is on these routes. The API has its own that do the
| same work — ApiAuth, ApiThrottle and ApiBindings, the last two wrapping the
| framework's — and they are all of one rank: the order is the one written
| above, cached routes or not. The permission (api-token-can) and the
| platform-only gate (PlatformOnly) are declared route by route and come
| after the group's; TenantWrite and ApiBindings are put below, in that order.
*/

/*
|--------------------------------------------------------------------------
| RustDesk client API
|--------------------------------------------------------------------------
| Implements the HTTP contract the official RustDesk client speaks when
| configured with this server as its "API Server".
| Spec: docs/client-api.md (extracted from rustdesk/rustdesk source).
|
| Contract reminders:
| - Tokenless endpoints (login, heartbeat, sysinfo, audit) get no Bearer.
| - Many callers ignore HTTP status and only parse the body; errors are
|   signaled as {"error": "..."} even on HTTP 200.
| - New-AB mutations signal success with an EMPTY 200 body.
*/

Route::get('/version', fn () => response(config('cortendesk.api_version')));

// ---- Tokenless (rate-limited) ------------------------------------------
// Every throttle here carries its own prefix. Unnamed limits all key on the
// address alone, so without one, device heartbeats from an office behind one
// NAT spent the sign-in budget and the sign-in limit counted every request
// twice (group + route).
Route::middleware('throttle:240,1,client-auth')->group(function () {
    Route::match(['get', 'head'], '/login-options', [ClientAuthController::class, 'loginOptions']);

    // A request-rate ceiling only. What limits guessing is in the controller:
    // five failures per account and address and twenty per address, the console
    // form's limiters with its alarms. It sits well above them so that a
    // refusal reaches the client as a message and not as this ceiling's 429.
    Route::post('/login', [ClientAuthController::class, 'login'])->middleware('throttle:120,1,client-login');

    // Client SSO (spec §6–7). Tokenless: the app has no token yet. The poll is
    // deliberately generous — the client polls once a second for 180 seconds.
    Route::post('/oidc/auth', [ClientOidcController::class, 'auth'])->middleware('throttle:20,1,client-oidc');
    Route::get('/oidc/auth-query', [ClientOidcController::class, 'authQuery'])->middleware('throttle:400,1,client-oidc-poll');
});

// Device sync: a limit per device and a ceiling per address, so a fleet
// behind one NAT is not cut off at the same count as a single machine
// (AppServiceProvider defines `device-sync`).
Route::middleware('throttle:device-sync')->group(function () {
    Route::post('/heartbeat', [SyncController::class, 'heartbeat']);
    Route::post('/sysinfo', [SyncController::class, 'sysinfo']);

    Route::post('/audit/conn', [AuditController::class, 'connection']);
    Route::post('/audit/file', [AuditController::class, 'file']);
    Route::post('/audit/alarm', [AuditController::class, 'alarm']);
});

// ---- Bearer-token endpoints ---------------------------------------------
Route::middleware('auth:client')->group(function () {
    Route::post('/logout', [ClientAuthController::class, 'logout']);
    Route::post('/currentUser', [ClientAuthController::class, 'currentUser']);
    Route::put('/audit', [AuditController::class, 'note']);
    Route::get('/audit/conn/active', [AuditController::class, 'activeConnection']);

    // Legacy address book (client < 1.2.6, Sciter)
    Route::get('/ab', [AddressBookController::class, 'legacyGet']);
    Route::post('/ab/get', [AddressBookController::class, 'legacyGet']); // Sciter alias
    Route::post('/ab', [AddressBookController::class, 'legacyPush']);

    // New multi-address-book API (client >= 1.2.6)
    Route::post('/ab/personal', [AddressBookController::class, 'personal']);
    Route::post('/ab/settings', [AddressBookController::class, 'settings']);
    Route::post('/ab/shared/profiles', [AddressBookController::class, 'sharedProfiles']);
    Route::post('/ab/peers', [AddressBookController::class, 'peers']);
    Route::post('/ab/tags/{guid}', [AddressBookController::class, 'tags']);
    Route::post('/ab/peer/add/{guid}', [AddressBookController::class, 'peerAdd']);
    Route::put('/ab/peer/update/{guid}', [AddressBookController::class, 'peerUpdate']);
    Route::delete('/ab/peer/{guid}', [AddressBookController::class, 'peerDelete']);
    Route::post('/ab/tag/add/{guid}', [AddressBookController::class, 'tagAdd']);
    Route::put('/ab/tag/rename/{guid}', [AddressBookController::class, 'tagRename']);
    Route::put('/ab/tag/update/{guid}', [AddressBookController::class, 'tagUpdate']);
    Route::delete('/ab/tag/{guid}', [AddressBookController::class, 'tagDelete']);

    // Web client bootstrap (V1 static client served at /webclient/)
    Route::match(['get', 'post'], '/server-config', [WebClientController::class, 'serverConfig']);

    // Group tab
    Route::get('/device-group/accessible', [GroupTabController::class, 'deviceGroups']);
    Route::get('/users', [GroupTabController::class, 'users']);
    Route::get('/peers', [GroupTabController::class, 'peers']);
});

/*
|--------------------------------------------------------------------------
| Server link (CortenDesk Server 1.1.0+)
|--------------------------------------------------------------------------
| Called by hbbs and hbbr, not by clients: hbbs pulls the device policy and
| reports LAN addresses, hbbr reports the sessions it relays.
| Bearer = CORTENDESK_SERVER_SECRET. Spec: docs/server-link.md.
*/
Route::middleware([VerifyServerSecret::class, 'throttle:600,1,server-link'])
    ->prefix('server')
    ->group(function () {
        Route::get('/policy', [ServerLinkController::class, 'policy']);
        Route::post('/local-addrs', [ServerLinkController::class, 'localAddrs']);
        Route::post('/relay-sessions', [ServerLinkController::class, 'relaySessions']);
    });

/*
|--------------------------------------------------------------------------
| Admin automation REST API (v1)
|--------------------------------------------------------------------------
| Scoped Bearer tokens from `api_tokens` (guard: api-token). Distinct from
| the tokenless client protocol and the auth:client guard above. Each route
| declares the permission it needs via `api-token-can:<resource>,<lvl>`; the
| token's per-resource matrix (none|r|rw) gates access. Envelope:
| {code,data,message}. Rate-limited (ApiThrottle).
|
| A token is held to the organization of the account that issued it on every
| route (ADR-006, the tenant scope of the tenancy package); a platform
| administrator sees everything. An account of no organization, where several
| are installed, is held to nothing: it lists no tenant row and writes none
| (TenantWrite). `organizations` themselves are for platform administrators
| only (PlatformOnly), as the /organizations page is.
|
| Spec: docs/api/openapi.yaml, guide: docs/API.md.
*/

// The directory: the version and every endpoint with its permission. No token (API-005).
Route::get('/v1', [IndexController::class, 'index'])
    ->middleware([JsonErrors::class, ApiThrottle::class])
    ->withoutMiddleware([SubstituteBindings::class]);

// The `api` group's SubstituteBindings is taken off these routes; ApiBindings takes its place last.
Route::middleware([JsonErrors::class, ApiAuth::class, ApiThrottle::class, JsonObjectBody::class])
    ->withoutMiddleware([SubstituteBindings::class])
    ->prefix('v1')
    ->group(function () {
        // Users --------------------------------------------------------------
        Route::get('/users', [UsersController::class, 'index'])->middleware('api-token-can:user,r');
        Route::get('/users/{user}', [UsersController::class, 'show'])->middleware('api-token-can:user,r');
        Route::post('/users', [UsersController::class, 'store'])->middleware('api-token-can:user,rw');
        Route::post('/users/{user}/enable', [UsersController::class, 'enable'])->middleware('api-token-can:user,rw');
        Route::post('/users/{user}/disable', [UsersController::class, 'disable'])->middleware('api-token-can:user,rw');
        Route::post('/users/{user}/force-logout', [UsersController::class, 'forceLogout'])->middleware('api-token-can:user,rw');
        Route::delete('/users/{user}', [UsersController::class, 'destroy'])->middleware('api-token-can:user,rw');

        // Devices ------------------------------------------------------------
        Route::get('/devices', [DevicesController::class, 'index'])->middleware('api-token-can:device,r');
        Route::get('/devices/{device}', [DevicesController::class, 'show'])->middleware('api-token-can:device,r');
        Route::post('/devices/{device}/enable', [DevicesController::class, 'enable'])->withTrashed()->middleware('api-token-can:device,rw');
        Route::post('/devices/{device}/disable', [DevicesController::class, 'disable'])->middleware('api-token-can:device,rw');
        Route::post('/devices/{device}/assign', [DevicesController::class, 'assign'])->middleware('api-token-can:device,rw');
        Route::delete('/devices/{device}', [DevicesController::class, 'destroy'])->withTrashed()->middleware('api-token-can:device,rw');

        // User groups --------------------------------------------------------
        Route::get('/user-groups', [UserGroupsController::class, 'index'])->middleware('api-token-can:group,r');
        Route::get('/user-groups/{userGroup}', [UserGroupsController::class, 'show'])->middleware('api-token-can:group,r');
        Route::post('/user-groups', [UserGroupsController::class, 'store'])->middleware('api-token-can:group,rw');
        Route::put('/user-groups/{userGroup}', [UserGroupsController::class, 'update'])->middleware('api-token-can:group,rw');
        Route::delete('/user-groups/{userGroup}', [UserGroupsController::class, 'destroy'])->middleware('api-token-can:group,rw');
        Route::post('/user-groups/{userGroup}/members', [UserGroupsController::class, 'addMember'])->middleware('api-token-can:group,rw');
        Route::delete('/user-groups/{userGroup}/members', [UserGroupsController::class, 'removeMember'])->middleware('api-token-can:group,rw');

        // Device groups ------------------------------------------------------
        Route::get('/device-groups', [DeviceGroupsController::class, 'index'])->middleware('api-token-can:group,r');
        Route::get('/device-groups/{deviceGroup}', [DeviceGroupsController::class, 'show'])->middleware('api-token-can:group,r');
        Route::post('/device-groups', [DeviceGroupsController::class, 'store'])->middleware('api-token-can:group,rw');
        Route::put('/device-groups/{deviceGroup}', [DeviceGroupsController::class, 'update'])->middleware('api-token-can:group,rw');
        Route::delete('/device-groups/{deviceGroup}', [DeviceGroupsController::class, 'destroy'])->middleware('api-token-can:group,rw');
        Route::post('/device-groups/{deviceGroup}/members', [DeviceGroupsController::class, 'addMember'])->middleware('api-token-can:group,rw');
        Route::delete('/device-groups/{deviceGroup}/members', [DeviceGroupsController::class, 'removeMember'])->middleware('api-token-can:group,rw');

        // Address books ------------------------------------------------------
        Route::get('/address-books', [AddressBooksController::class, 'index'])->middleware('api-token-can:address_book,r');
        Route::get('/address-books/{addressBook}', [AddressBooksController::class, 'show'])->middleware('api-token-can:address_book,r');
        Route::post('/address-books', [AddressBooksController::class, 'store'])->middleware('api-token-can:address_book,rw');
        Route::put('/address-books/{addressBook}', [AddressBooksController::class, 'update'])->middleware('api-token-can:address_book,rw');
        Route::delete('/address-books/{addressBook}', [AddressBooksController::class, 'destroy'])->middleware('api-token-can:address_book,rw');

        Route::get('/address-books/{addressBook}/peers', [AddressBooksController::class, 'peers'])->middleware('api-token-can:address_book,r');
        Route::post('/address-books/{addressBook}/peers', [AddressBooksController::class, 'storePeer'])->middleware('api-token-can:address_book,rw,add');
        Route::put('/address-books/{addressBook}/peers/{peer}', [AddressBooksController::class, 'updatePeer'])->middleware('api-token-can:address_book,rw');
        Route::delete('/address-books/{addressBook}/peers/{peer}', [AddressBooksController::class, 'destroyPeer'])->middleware('api-token-can:address_book,rw');

        Route::get('/address-books/{addressBook}/tags', [AddressBooksController::class, 'tags'])->middleware('api-token-can:address_book,r');
        Route::post('/address-books/{addressBook}/tags', [AddressBooksController::class, 'storeTag'])->middleware('api-token-can:address_book,rw');
        Route::put('/address-books/{addressBook}/tags/{tag}', [AddressBooksController::class, 'updateTag'])->middleware('api-token-can:address_book,rw');
        Route::delete('/address-books/{addressBook}/tags/{tag}', [AddressBooksController::class, 'destroyTag'])->middleware('api-token-can:address_book,rw');

        Route::get('/address-books/{addressBook}/rules', [AddressBooksController::class, 'rules'])->middleware('api-token-can:address_book,r');
        Route::post('/address-books/{addressBook}/rules', [AddressBooksController::class, 'storeRule'])->middleware('api-token-can:address_book,rw');
        Route::put('/address-books/{addressBook}/rules/{rule}', [AddressBooksController::class, 'updateRule'])->middleware('api-token-can:address_book,rw');
        Route::delete('/address-books/{addressBook}/rules/{rule}', [AddressBooksController::class, 'destroyRule'])->middleware('api-token-can:address_book,rw');

        // Audits (read-only) -------------------------------------------------
        Route::get('/audits/conn', [AuditsController::class, 'connection'])->middleware('api-token-can:audit,r');
        Route::get('/audits/file', [AuditsController::class, 'file'])->middleware('api-token-can:audit,r');
        Route::get('/audits/alarm', [AuditsController::class, 'alarm'])->middleware('api-token-can:audit,r');
        Route::get('/audits/console', [AuditsController::class, 'console'])->middleware('api-token-can:audit,r');

        // Sessions (read-only) -----------------------------------------------
        // Connection sessions from the audit connection records.
        Route::get('/sessions', [SessionsController::class, 'index'])->middleware('api-token-can:audit,r');
        Route::get('/sessions/active', [SessionsController::class, 'active'])->middleware('api-token-can:audit,r');

        // Organizations (platform administrators only) ------------------------
        Route::get('/organizations', [OrganizationsController::class, 'index'])->middleware(['api-token-can:organization,r', PlatformOnly::class]);
        Route::post('/organizations', [OrganizationsController::class, 'store'])->middleware(['api-token-can:organization,rw', PlatformOnly::class]);
        Route::get('/organizations/{id}', [OrganizationsController::class, 'show'])->middleware(['api-token-can:organization,r', PlatformOnly::class]);
        Route::put('/organizations/{id}', [OrganizationsController::class, 'update'])->middleware(['api-token-can:organization,rw', PlatformOnly::class]);
        Route::post('/organizations/{id}/enable', [OrganizationsController::class, 'enable'])->middleware(['api-token-can:organization,rw', PlatformOnly::class]);
        Route::post('/organizations/{id}/disable', [OrganizationsController::class, 'disable'])->middleware(['api-token-can:organization,rw', PlatformOnly::class]);
        Route::delete('/organizations/{id}', [OrganizationsController::class, 'destroy'])->middleware(['api-token-can:organization,rw', PlatformOnly::class]);

        // Departments --------------------------------------------------------
        Route::get('/departments', [DepartmentsController::class, 'index'])->middleware('api-token-can:organization,r');
        Route::post('/departments', [DepartmentsController::class, 'store'])->middleware('api-token-can:organization,rw');
        Route::get('/departments/{department}', [DepartmentsController::class, 'show'])->middleware('api-token-can:organization,r');
        Route::put('/departments/{department}', [DepartmentsController::class, 'update'])->middleware('api-token-can:organization,rw');
        Route::delete('/departments/{department}', [DepartmentsController::class, 'destroy'])->middleware('api-token-can:organization,rw');

        // Teams --------------------------------------------------------------
        Route::get('/teams', [TeamsController::class, 'index'])->middleware('api-token-can:team,r');
        Route::post('/teams', [TeamsController::class, 'store'])->middleware('api-token-can:team,rw');
        Route::get('/teams/{team}', [TeamsController::class, 'show'])->middleware('api-token-can:team,r');
        Route::put('/teams/{team}', [TeamsController::class, 'update'])->middleware('api-token-can:team,rw');
        Route::delete('/teams/{team}', [TeamsController::class, 'destroy'])->middleware('api-token-can:team,rw');
        Route::post('/teams/{team}/members', [TeamsController::class, 'addMember'])->middleware('api-token-can:team,rw');
        Route::delete('/teams/{team}/members/{user}', [TeamsController::class, 'removeMember'])->middleware('api-token-can:team,rw');
        Route::post('/teams/{team}/customers', [TeamsController::class, 'addCustomer'])->middleware('api-token-can:team,rw');
        Route::delete('/teams/{team}/customers/{customer}', [TeamsController::class, 'removeCustomer'])->middleware('api-token-can:team,rw');

        // Customers ----------------------------------------------------------
        Route::get('/customers', [CustomersController::class, 'index'])->middleware('api-token-can:customer,r');
        Route::post('/customers', [CustomersController::class, 'store'])->middleware('api-token-can:customer,rw');
        Route::get('/customers/{customer}', [CustomersController::class, 'show'])->middleware('api-token-can:customer,r');
        Route::put('/customers/{customer}', [CustomersController::class, 'update'])->middleware('api-token-can:customer,rw');
        Route::post('/customers/{customer}/enable', [CustomersController::class, 'enable'])->middleware('api-token-can:customer,rw');
        Route::post('/customers/{customer}/disable', [CustomersController::class, 'disable'])->middleware('api-token-can:customer,rw');
        Route::delete('/customers/{customer}', [CustomersController::class, 'destroy'])->middleware('api-token-can:customer,rw');

        Route::get('/customers/{customer}/notes', [CustomersController::class, 'notes'])->middleware('api-token-can:customer,r');
        Route::post('/customers/{customer}/notes', [CustomersController::class, 'storeNote'])->middleware('api-token-can:customer,rw');

        Route::get('/customers/{customer}/devices', [CustomersController::class, 'devices'])->middleware('api-token-can:customer,r');
        Route::post('/customers/{customer}/devices', [CustomersController::class, 'attachDevice'])->middleware('api-token-can:customer,rw');
        // withTrashed: a disabled device stays assigned, and can be unassigned.
        Route::delete('/customers/{customer}/devices/{device}', [CustomersController::class, 'detachDevice'])
            ->withTrashed()->middleware('api-token-can:customer,rw');

        // Support cases ------------------------------------------------------
        Route::get('/support-cases', [SupportCasesController::class, 'index'])->middleware('api-token-can:support_case,r');
        Route::post('/support-cases', [SupportCasesController::class, 'store'])->middleware('api-token-can:support_case,rw');
        Route::get('/support-cases/{supportCase}', [SupportCasesController::class, 'show'])->middleware('api-token-can:support_case,r');
        Route::put('/support-cases/{supportCase}', [SupportCasesController::class, 'update'])->middleware('api-token-can:support_case,rw');
        Route::delete('/support-cases/{supportCase}', [SupportCasesController::class, 'destroy'])->middleware('api-token-can:support_case,rw');

        // Webhooks -----------------------------------------------------------
        Route::get('/webhooks', [WebhooksController::class, 'index'])->middleware('api-token-can:webhook,r');
        Route::post('/webhooks', [WebhooksController::class, 'store'])->middleware('api-token-can:webhook,rw');
        Route::get('/webhooks/{webhook}', [WebhooksController::class, 'show'])->middleware('api-token-can:webhook,r');
        Route::put('/webhooks/{webhook}', [WebhooksController::class, 'update'])->middleware('api-token-can:webhook,rw');
        Route::delete('/webhooks/{webhook}', [WebhooksController::class, 'destroy'])->middleware('api-token-can:webhook,rw');
        Route::post('/webhooks/{webhook}/rotate-secret', [WebhooksController::class, 'rotateSecret'])->middleware('api-token-can:webhook,rw');
        Route::post('/webhooks/{webhook}/test', [WebhooksController::class, 'test'])->middleware('api-token-can:webhook,rw');

        // Invitations (creating one creates an account later: area `user`) ---
        Route::get('/invitations', [InvitationsController::class, 'index'])->middleware('api-token-can:user,r');
        Route::post('/invitations', [InvitationsController::class, 'store'])->middleware('api-token-can:user,rw');
        Route::delete('/invitations/{invitation}', [InvitationsController::class, 'destroy'])->middleware('api-token-can:user,rw');

        // The caller's own API tokens (API-003) ------------------------------
        // Reached through the caller's account only: no token reaches another account's.
        Route::get('/tokens', [TokensController::class, 'index'])->middleware('api-token-can:token,r');
        Route::post('/tokens', [TokensController::class, 'store'])->middleware('api-token-can:token,rw');
        Route::delete('/tokens/{id}', [TokensController::class, 'destroy'])->middleware('api-token-can:token,rw');

        // Console state (read-only) ------------------------------------------
        // Any valid token: the facts are those of the public readiness probe.
        Route::get('/health', HealthController::class);
        // The Server settings page's view of the relay (area `setting`).
        Route::get('/relay-status', [RelayStatusController::class, 'status'])->middleware('api-token-can:setting,r');
    });

/*
|--------------------------------------------------------------------------
| Who may write, and the row lookup: the last two steps before the controller
|--------------------------------------------------------------------------
| Both come after the token and its permission have been checked (the order is
| written out at the top of this file), and both are put on from here: said
| once, and so not forgotten on a route added later.
|
| - TenantWrite is on every route that writes. The rows it stops are those an
|   account of no organization would file outside every organization. The
|   caller's own tokens are not tenant rows (`/tokens` is reached through the
|   account alone), so they are left out; `/organizations` keeps it too, where
|   PlatformOnly has answered already for every account but a platform
|   administrator.
| - A route with a {parameter} takes its row from ApiBindings, last of all.
*/
foreach (Route::getRoutes() as $route) {
    if (str_starts_with($route->uri(), 'api/v1/') && ! str_starts_with($route->uri(), 'api/v1/tokens')
        && array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']) !== []) {
        $route->middleware(TenantWrite::class);
    }
}

foreach (Route::getRoutes() as $route) {
    if (str_starts_with($route->uri(), 'api/v1/') && str_contains($route->uri(), '{')) {
        $route->middleware(ApiBindings::class);
    }
}

/*
|--------------------------------------------------------------------------
| Refusals of /api/v1 that come from the router itself
|--------------------------------------------------------------------------
| Both would be answered before any middleware of the API runs, so each is
| given a route of its own that answers in the envelope:
|
| - a path the API serves, called with a method it does not take: 405, with
|   the methods it takes in Allow. (The router would answer in its own shape,
|   naming the path, and with a trace when debugging is on.)
| - a path under /api/v1 that matches nothing: 404.
|
| The first carry a name that starts "api-v1-not-allowed", so that the
| directory (IndexController) and the tests leave them out: they are every
| other method of every path the API documents, not endpoints of their own.
*/
$notAllowed = 'api-v1-not-allowed:';
$methods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS', 'HEAD'];
$served = [];

foreach (Route::getRoutes() as $route) {
    if ($route->uri() === 'api/v1' || str_starts_with($route->uri(), 'api/v1/')) {
        // Registered behind the router's `api` prefix, which this file's own paths leave out.
        $uri = substr($route->uri(), strlen('api/'));
        $served[$uri] = array_values(array_unique(array_merge($served[$uri] ?? [], $route->methods())));
    }
}

foreach ($served as $uri => $taken) {
    $missing = array_values(array_diff($methods, $taken));

    if ($missing !== []) {
        Route::match($missing, $uri, fn () => Envelope::error(
            405, 'Method not allowed.', [], ['Allow' => implode(', ', array_values(array_diff($taken, ['HEAD', 'OPTIONS'])))],
        ))->name($notAllowed.md5($uri));
    }
}

unset($notAllowed, $methods, $served, $uri, $taken, $missing);

// A path under /api/v1 that matches no route at all. Anything else keeps the framework's 404.
Route::fallback(function (Request $request) {
    $path = $request->path();

    return $path === 'api/v1' || str_starts_with($path, 'api/v1/')
        ? Envelope::error(404, 'Not found.')
        : abort(404);
});

<?php

use App\Http\Middleware\SetTenant;
use App\MyTel\Livewire\Customers;
use App\MyTel\Livewire\Departments;
use App\MyTel\Livewire\Organizations;
use App\MyTel\Livewire\SupportCases;
use App\MyTel\Livewire\Teams;
use App\MyTel\Livewire\Webhooks;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| MyTel Remote console pages (ADR-002, ADR-006)
|--------------------------------------------------------------------------
| Loaded from bootstrap/app.php next to the upstream route files. Each page is gated
| by its console area at the route and again inside the component: the Livewire
| update endpoint is reachable without passing through any route.
|
| The organization filter does not depend on these routes carrying SetTenant — every
| tenant-owned query applies it by itself. The middleware resolves the account up front
| and turns away an account of a disabled organization.
*/

Route::middleware(['web', 'auth', SetTenant::class])->group(function () {
    Route::get('/organizations', fn () => view('mytel.organizations'))
        ->middleware('admin')
        ->name('mytel.organizations');

    Route::get('/customers', fn () => view('mytel.customers'))
        ->middleware('console-can:customer,r')
        ->name('mytel.customers');

    Route::get('/support-cases', fn () => view('mytel.support-cases'))
        ->middleware('console-can:support_case,r')
        ->name('mytel.support-cases');

    Route::get('/teams', fn () => view('mytel.teams'))
        ->middleware('console-can:team,r')
        ->name('mytel.teams');

    Route::get('/departments', fn () => view('mytel.departments'))
        ->middleware('console-can:organization,r')
        ->name('mytel.departments');

    Route::get('/webhooks', fn () => view('mytel.webhooks'))
        ->middleware('console-can:webhook,r')
        ->name('mytel.webhooks');
});

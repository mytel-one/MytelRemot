<?php

use App\Livewire\StrategyList;
use App\Models\Strategy;
use App\Models\User;
use App\MyTel\Tenancy\SystemRoles;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

/*
 * The fifth reading: what the installation shows while it is still empty. The capture of
 * the official installation after the fourth pass, made with a temporary account, showed
 * the first banner of its first page with the orange button of the setup guide drawn in
 * the blue of a link and underlined: the rule that colours a link inside a banner took
 * an anchor that is drawn as a button for a link. No development sample shows that
 * banner, because each of them holds devices.
 */

it('leaves a link that is drawn as a button out of the rule that colours the links of a banner', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toContain('.alert-link, .alert a:not(.btn) {')
        ->not->toContain('.alert a {');
});

it('draws the way to the setup guide of an installation without a device as a button', function () {
    SystemRoles::ensure();
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('overview'))
        ->assertOk()
        ->assertSee('<a href="'.route('setup').'" class="btn btn-sm btn-primary">', false);
});

it('lets the action of a tile of the device page wrap, and never cut it, with the tiles of its row one height', function () {
    $theme = File::get(public_path('assets/css/mytel.css'));

    expect($theme)->toMatch('/:root \.rd-dd-tile-action \{[^}]*flex: 0 1 auto;[^}]*min-width: 0;[^}]*overflow-wrap: break-word;/s')
        ->not->toMatch('/\.rd-dd-tile-action \{[^}]*(ellipsis|nowrap)/s')
        ->toMatch('/:root \.card\.rd-dd-tile \{[^}]*height: 100%;/s');
});

it('leaves a count of none out of the card of a strategy on a phone, as out of its row', function () {
    SystemRoles::ensure();
    $admin = User::factory()->admin()->create();
    Strategy::create(['name' => 'Empty strategy', 'enabled' => true, 'options' => [], 'confirmation_timeout_minutes' => 15]);

    app()->setLocale('en');

    Livewire::actingAs($admin)
        ->test(StrategyList::class)
        ->assertOk()
        ->assertSee('Empty strategy')
        ->assertDontSee('0 in force')
        ->assertDontSee('0 devices');

    app()->setLocale('fa');

    Livewire::actingAs($admin)
        ->test(StrategyList::class)
        ->assertDontSee('۰ دستگاه');

    app()->setLocale('en');
});

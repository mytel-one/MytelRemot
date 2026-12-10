<?php

use App\Models\User;

/*
 * The console carries no sponsor link: the brand configuration names the
 * support and documentation addresses of the installation instead.
 */

it('shows no sponsor link in the shell to any signed-in user', function (bool $admin) {
    $user = $admin ? User::factory()->admin()->create() : User::factory()->create();

    $this->actingAs($user)->get('/')->assertOk()->assertDontSee('cortendesk.com/sponsor', false);
})->with(['admin' => true, 'regular user' => false]);

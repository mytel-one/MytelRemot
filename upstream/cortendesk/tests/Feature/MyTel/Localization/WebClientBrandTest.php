<?php

use App\Models\User;

it('serves the browser client manifest with the configured product name', function () {
    config(['brand.name' => 'Example Remote']);

    $this->get(route('webclient.manifest'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJsonPath('name', 'Example Remote Web Client')
        ->assertJsonPath('short_name', 'Example Remote')
        ->assertJsonPath('display', 'standalone');
});

it('hands the browser client page the product name and the document direction', function () {
    config(['brand.name' => 'Example Remote']);
    $user = User::factory()->create();

    $page = $this->actingAs($user)->get('/webclient')->assertOk();

    expect($page->getContent())
        ->toContain('productName: "Example Remote",')
        ->toContain('<title>Example Remote '.__('common.web_client').'</title>')
        ->toContain('dir="ltr"')
        ->toContain(route('webclient.manifest'))
        ->not->toContain('CortenDesk');

    $persianUser = User::factory()->create(['locale' => 'fa']);

    expect($this->actingAs($persianUser)->get('/webclient', ['Accept-Language' => 'en'])->assertOk()->getContent())
        ->toContain('dir="rtl"')
        ->toContain('<html lang="fa"');
});

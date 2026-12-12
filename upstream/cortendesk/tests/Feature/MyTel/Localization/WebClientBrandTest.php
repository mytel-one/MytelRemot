<?php

use App\Models\User;
use App\Support\Asset;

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
        ->toContain('<title>'.__('common.web_client').' | Example Remote</title>')
        ->toContain('dir="ltr"')
        ->toContain(route('webclient.manifest'))
        ->not->toContain('CortenDesk');

    $persianUser = User::factory()->create(['locale' => 'fa']);

    expect($this->actingAs($persianUser)->get('/webclient', ['Accept-Language' => 'en'])->assertOk()->getContent())
        ->toContain('dir="rtl"')
        ->toContain('<html lang="fa"');
});

it('sets the browser client page and the share page in the Persian face', function () {
    // The browser client names the faces of the operating system only, so a Persian document
    // gives it the Persian face of the console. The two pages do not load the tokens: the
    // stack is written out there and must stay the one the tokens name.
    preg_match('/--mytel-font-persian:\s*([^;]+);/', file_get_contents(public_path('assets/css/mytel-tokens.css')), $token);
    expect($token[1] ?? '')->toStartWith('"Vazirmatn"');

    $user = User::factory()->create(['locale' => 'fa']);

    $page = $this->actingAs($user)->get('/webclient', ['Accept-Language' => 'fa'])->assertOk()->getContent();

    expect($page)
        ->toContain('html[lang="fa"] #rd-root { font-family: '.$token[1].'; }')
        ->toContain(Asset::url('assets/css/mytel-fonts.css'))
        ->and(strpos($page, 'assets/css/mytel-fonts.css'))->toBeLessThan(strpos($page, '/rdclient/app.css'));

    // A share link is opened by a visitor without an account: the browser's language decides.
    $this->get('/s', ['Accept-Language' => 'fa'])->assertOk()
        ->assertSee('<html lang="fa"', false)
        ->assertSee('html[lang="fa"] #cd-share-error { font-family: '.$token[1].'; }', false);
});

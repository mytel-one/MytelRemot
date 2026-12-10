<?php

use App\Models\User;

/*
 * The About box offers the users of the network service the source of the
 * version that runs (GNU AGPL v3, section 13): the release of that version,
 * where its corresponding source and its build information are published.
 */

it('links the source of the version the installation runs', function () {
    config(['brand.version' => '1.2.3', 'brand.releases_url' => 'https://releases.example.test/releases']);

    $html = $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()->getContent();

    expect($html)->toContain(
        '<a href="https://releases.example.test/releases/tag/v1.2.3" target="_blank" rel="noopener">'.__('mytel_ui.about_source_of').'</a>'
    );
});

it('offers the repository only while the version of the installation is not known', function () {
    config(['brand.version' => '', 'brand.releases_url' => 'https://releases.example.test/releases']);

    $html = $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()->getContent();

    // No release of the product is named that might not exist; the link to the repository stays.
    expect($html)->not->toContain(__('mytel_ui.about_source_of'))
        ->and($html)->toContain('<a href="'.config('brand.source_url').'" target="_blank" rel="noopener">'.__('mytel_ui.about_source').'</a>');
});

it('offers the same source to a Persian user', function () {
    config(['brand.version' => '1.2.3', 'brand.releases_url' => 'https://releases.example.test/releases']);

    $html = $this->actingAs(User::factory()->admin()->create(['locale' => 'fa']))
        ->get('/', ['Accept-Language' => 'fa'])->assertOk()->getContent();

    expect($html)->toContain('href="https://releases.example.test/releases/tag/v1.2.3"')
        ->and($html)->toContain(__('mytel_ui.about_source_of', [], 'fa'));
});

it('reads the version from the variable the installer writes', function () {
    expect(file_get_contents(config_path('brand.php')))->toContain("env('MYTEL_REMOTE_VERSION'");
});

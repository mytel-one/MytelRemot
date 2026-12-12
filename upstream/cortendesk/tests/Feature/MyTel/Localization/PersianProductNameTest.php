<?php

use App\Models\User;
use App\Support\ProductName;

it('names the product in Persian on a Persian page and in English on an English page', function () {
    $persian = $this->get('/login', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertOk()->getContent();

    expect($persian)
        ->toContain('مای‌تل <em>ریموت</em>')
        ->toContain('| مای‌تل ریموت</title>')
        ->not->toContain('MyTel <em>Remote</em>');

    $english = $this->get('/login', ['Accept-Language' => 'en-US,en;q=0.9'])->assertOk()->getContent();

    expect($english)
        ->toContain('MyTel <em>Remote</em>')
        ->toContain('| MyTel Remote</title>')
        ->not->toContain('مای‌تل');
});

it('follows the language of the account on a signed-in page', function () {
    $user = User::factory()->create(['locale' => 'fa']);

    $page = $this->actingAs($user)->get('/devices', ['Accept-Language' => 'en'])->assertOk()->getContent();

    expect($page)
        ->toContain('مای‌تل <em>ریموت</em>')
        ->toContain('| مای‌تل ریموت</title>');
});

it('gives a name a customer set to both languages when no Persian name is set', function () {
    config(['brand.name' => 'Example Remote', 'brand.name_fa' => '']);

    expect($this->get('/login', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertOk()->getContent())
        ->toContain('Example <em>Remote</em>')
        ->not->toContain('مای‌تل');

    config(['brand.name_fa' => 'نمونهٔ ریموت']);

    expect($this->get('/login', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertOk()->getContent())
        ->toContain('نمونهٔ <em>ریموت</em>');
});

it('fills the name in the lines of each language with the name of that language', function () {
    expect(__('mytel_ui.meta_description', locale: 'fa'))->toContain('مای‌تل ریموت')
        ->and(__('mytel_ui.meta_description', locale: 'en'))->toContain('MyTel Remote')
        ->and(__('mytel_ui.meta_description', locale: 'en'))->not->toContain('مای‌تل');
});

it('keeps the Latin name where a file or a code reads it', function () {
    expect(config('brand.name'))->toBe('MyTel Remote')
        ->and(ProductName::for('de'))->toBe('MyTel Remote')
        ->and(ProductName::for('fa'))->toBe('مای‌تل ریموت');
});

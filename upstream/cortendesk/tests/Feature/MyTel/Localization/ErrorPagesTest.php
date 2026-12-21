<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

it('answers a page that is not there with the page of the brand, in the language of the browser', function () {
    $persian = $this->get('/no-such-page', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertStatus(404)->getContent();

    expect($persian)
        ->toContain('<html lang="fa" dir="rtl"')
        ->toContain('صفحه پیدا نشد')
        ->toContain('مای‌تل <em>ریموت</em>')
        ->toContain('assets/css/mytel-tokens.css')
        ->toContain('رفتن به نمای کلی')
        ->not->toContain('CortenDesk');

    $english = $this->get('/no-such-page', ['Accept-Language' => 'en-US,en;q=0.9'])->assertStatus(404)->getContent();

    expect($english)
        ->toContain('<html lang="en" dir="ltr"')
        ->toContain('Page not found')
        ->toContain('MyTel <em>Remote</em>')
        ->toContain('Go to the overview');
});

it('answers a signed-in person in the language of the account', function () {
    $user = User::factory()->create(['locale' => 'fa']);

    $this->actingAs($user)->get('/devices/999999999', ['Accept-Language' => 'en'])->assertStatus(404)
        ->assertSee('صفحه پیدا نشد')
        ->assertSee('<html lang="fa" dir="rtl"', false);
});

it('answers a page that is not allowed with the page of the brand', function () {
    Route::get('/closed-for-the-test', fn () => abort(403))->middleware('web');

    // A person without an account: the language of the browser.
    expect($this->get('/closed-for-the-test', ['Accept-Language' => 'en-US,en;q=0.9'])->assertStatus(403)->getContent())
        ->toContain('Not allowed')
        ->toContain('Go to the overview');

    // A person signed in: the language of the account, whatever the browser asks for.
    $user = User::factory()->create(['locale' => 'fa']);

    $this->actingAs($user)->get('/closed-for-the-test', ['Accept-Language' => 'en'])->assertStatus(403)
        ->assertSee('اجازه‌ی ورود ندارید');
});

it('answers a form without its token with the page of the brand and the way back', function () {
    Route::post('/old-for-the-test', fn () => abort(419))->middleware('web');

    $page = $this->post('/old-for-the-test', ['locale' => 'fa'], ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertStatus(419);

    $page->assertSee('اعتبار صفحه تمام شد')
        ->assertSee('بازگشت', false)
        ->assertSee('صفحه‌ی پیشین', false);
});

it('answers a failure of the server with the page of the brand and without what the server said', function () {
    config(['app.debug' => false]);
    Route::get('/boom-for-the-test', fn () => throw new RuntimeException('a line of the server that stays in the log'));

    $this->get('/boom-for-the-test', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertStatus(500)
        ->assertSee('خطایی رخ داد')
        ->assertDontSee('a line of the server that stays in the log');
});

it('answers while the console is down with the page of the brand', function () {
    config(['app.debug' => false]);
    Artisan::call('down');

    try {
        $this->get('/', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertStatus(503)
            ->assertSee('به‌زودی برمی‌گردیم')
            ->assertSee('مای‌تل <em>ریموت</em>', false);
    } finally {
        Artisan::call('up');
    }
});

it('keeps an answer that is not a page as it is', function () {
    $this->getJson('/api/no-such-page', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertStatus(404)
        ->assertHeader('Content-Type', 'application/json')
        ->assertDontSee('صفحه پیدا نشد');

    // The probes answer with their own lines.
    $this->get('/health/live', ['Accept-Language' => 'fa-IR,fa;q=0.9'])->assertOk()
        ->assertDontSee('صفحه پیدا نشد');
});

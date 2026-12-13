<?php

use App\Console\Commands\LangCheck;
use App\Mail\LoginVerificationCode;
use App\Mail\PasswordResetLink;
use App\Mail\TestMessage;
use App\Mail\UserInvitation;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Locale;
use App\Support\ProductName;
use Illuminate\Testing\TestResponse;

/*
 * Persian (fa-IR) is one of the two complete console languages (ADR-005):
 * offered in the language menu, applied to the document element, and handed
 * to every view as its text direction.
 */

/** The opening <html …> tag of a rendered page. */
function persianHtmlTag(TestResponse $response): string
{
    preg_match('/<html\b[^>]*>/', (string) $response->getContent(), $m);

    return $m[0] ?? '';
}

/** A signed-out visit of /login, or a signed-in visit of /account, by someone who chose Persian. */
function persianPage(string $url): TestResponse
{
    $request = $url === '/login'
        ? test()->withSession(['locale' => 'fa'])
        : test()->actingAs(User::factory()->create(['locale' => 'fa']));

    return $request->get($url, ['Accept-Language' => 'en'])->assertOk();
}

/**
 * The opening <html …> tag of a rendered Blade layout. Blade echoes are
 * removed first: an arrow such as app()->getLocale() would otherwise end the
 * tag before its direction attribute.
 */
function persianLayoutTag(string $layout): string
{
    $blade = (string) preg_replace('/\{\{.*?\}\}/', '', (string) file_get_contents(resource_path("views/layouts/$layout.blade.php")));
    preg_match('/<html\b[^>]*>/', $blade, $m);

    return $m[0] ?? '';
}

it('offers Persian in the language menu and follows a Persian browser', function () {
    $this->get('/login', ['Accept-Language' => 'fa-IR,fa;q=0.9,en;q=0.8'])->assertOk()
        ->assertSee('<html lang="fa"', false)
        ->assertSee('فارسی', false)
        ->assertSee('مرا به خاطر بسپار')
        ->assertSee('گذرواژه‌ی خود را وارد کنید');

    expect(app()->getLocale())->toBe('fa');
});

it('keeps English for a browser that asks for something else', function () {
    config(['app.locale' => 'fa']);
    $this->get('/login', ['Accept-Language' => 'sv-SE'])->assertSee('<html lang="fa"', false);

    $this->get('/login', ['Accept-Language' => 'de-DE,de;q=0.9'])->assertSee('<html lang="de"', false);
});

it('switches the console to Persian from the language menu', function () {
    $this->post('/locale', ['locale' => 'fa'])->assertRedirect()->assertSessionHas('locale', 'fa');
    $this->get('/login', ['Accept-Language' => 'en'])->assertOk()->assertSee('<html lang="fa"', false);

    $user = User::factory()->create(['locale' => 'en']);
    $this->actingAs($user)->post('/locale', ['locale' => 'fa'])->assertRedirect();
    expect($user->fresh()->locale)->toBe('fa');
    $this->get('/account', ['Accept-Language' => 'en'])->assertOk()->assertSee('<html lang="fa"', false);
});

it('sets the locale to Persian on the sign-in page and on a signed-in page', function () {
    foreach (['/login', '/account'] as $url) {
        expect(persianHtmlTag(persianPage($url)))->toContain('lang="fa"');
    }

    expect(app()->getLocale())->toBe('fa')
        ->and(Locale::direction(app()->getLocale()))->toBe('rtl')
        ->and(view()->getShared())->toHaveKey('direction', 'rtl');
});

it('shares the document direction of the active language with the views', function () {
    persianPage('/account');
    expect(view()->getShared()['direction'] ?? null)->toBe(Locale::direction('fa'));

    $this->actingAs(User::factory()->create(['locale' => 'de']))->get('/account')->assertOk();
    expect(view()->getShared()['direction'] ?? null)->toBe(Locale::direction('de'));
});

it('marks the document right-to-left in Persian', function (string $url) {
    $tag = persianHtmlTag(persianPage($url));

    expect($tag)->toContain('lang="fa"')->toContain('dir="'.Locale::direction('fa').'"');
})->with(['/login', '/account']);

it('prints the direction from the active language in both console layouts', function (string $layout) {
    // With the echoes removed, lang is the first attribute and dir the second: both are printed, never fixed.
    expect(persianLayoutTag($layout))->toMatch('/^<html lang="" dir=""/');
})->with(['guest', 'app']);

it('picks the one and other plural forms in Persian', function (int $count, string $devices, string $viewers) {
    expect(LangCheck::pluralForms('fa'))->toBe(2)
        ->and(LangCheck::pluralForms('fa_IR'))->toBe(2);

    // The count itself is written in Persian digits (LocaleTranslator).
    app()->setLocale('fa');
    expect(trans_choice('common.count_devices', $count))->toBe($devices)
        ->and(trans_choice('shares.max_viewers_short', $count))->toBe($viewers)
        ->and(trans_choice('messages.devices_recycled', $count))->toContain($devices);
})->with([
    [0, '۰ دستگاه', 'تا ۰ بیننده'],
    [1, '۱ دستگاه', '۱ بیننده'],
    [7, '۷ دستگاه', 'تا ۷ بیننده'],
]);

it('localizes validation field names and flash messages in Persian', function () {
    app()->setLocale('fa');
    $validator = validator(['email' => 'invalid', 'name' => ''], ['email' => 'email', 'name' => 'required']);
    expect($validator->errors()->first('email'))->toBe('فیلد ایمیل باید یک نشانی ایمیل معتبر باشد.')
        ->and($validator->errors()->first('name'))->toBe('فیلد نام الزامی است.')
        ->and(__('messages.password_incorrect'))->toBe('این گذرواژه نادرست است.');
});

it('passes the complete Persian catalog to the web client', function () {
    $user = User::factory()->create(['locale' => 'fa']);
    // The lines as the page hands them out: the placeholder of the product is
    // filled on the way with the Persian name, as it is on every page.
    $catalog = require lang_path('fa/webclient.php');
    array_walk_recursive($catalog, function (&$line): void {
        if (is_string($line)) {
            $line = (string) preg_replace('/:product\b/', ProductName::for('fa'), $line);
        }
    });
    $this->actingAs($user)->get('/webclient')->assertOk()
        ->assertSee('<html lang="fa"', false)
        ->assertViewHas('messages', fn (array $messages) => $messages === $catalog);
});

it('renders Persian email bodies, subjects and language metadata', function () {
    app()->setLocale('fa');
    $user = User::factory()->create();
    $invitation = new Invitation([
        'username' => 'akarimi',
        'expires_at' => now()->addDay(),
    ]);
    $mails = [
        [new TestMessage, 'پیام آزمایشی', 'تنظیمات ایمیل شما کار می‌کند.'],
        [new LoginVerificationCode('123456', 'akarimi'), 'کد ورود شما به', 'کد ورود شما'],
        [new PasswordResetLink($user, 'https://example.test/reset', 60), 'بازنشانی گذرواژه', 'گذرواژه‌ی جدید'],
        [new UserInvitation($invitation, 'https://example.test/invite', 'سارا'), 'دعوت شده‌اید', 'پذیرش دعوت'],
    ];
    foreach ($mails as [$mail, $subject, $body]) {
        expect($mail->envelope()->subject)->toContain($subject);
        expect($mail->render())->toContain('<html lang="fa" dir="rtl">', $body);
    }
});

it('marks Persian email as right-to-left', function () {
    app()->setLocale('fa');

    foreach ([new TestMessage, new LoginVerificationCode('123456', 'akarimi')] as $mail) {
        preg_match('/<html\b[^>]*>/', (string) $mail->render(), $m);
        expect($m[0] ?? '')->toContain('lang="fa"')->toContain('dir="'.Locale::direction('fa').'"');
    }

    // An e-mail of a left-to-right language keeps its own direction.
    app()->setLocale('en');
    preg_match('/<html\b[^>]*>/', (string) (new TestMessage)->render(), $m);
    expect($m[0] ?? '')->toContain('lang="en"')->toContain('dir="ltr"');
});

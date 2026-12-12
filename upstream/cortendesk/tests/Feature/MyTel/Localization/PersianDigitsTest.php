<?php

use App\Livewire\ConnectionLog;
use App\Mail\LoginVerificationCode;
use App\Mail\PasswordResetLink;
use App\Mail\UserInvitation;
use App\Models\AuditConnection;
use App\Models\Invitation;
use App\Models\User;
use App\Support\Locale;
use App\Support\LocaleCarbonTranslator;
use App\Support\LocaleTranslator;
use App\Support\LocaleValidator;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Carbon\CarbonPeriod;
use Illuminate\Support\Carbon as IlluminateCarbon;
use Illuminate\Support\Facades\Lang;
use Livewire\Livewire;

/*
 * The numbers and the days of the Persian console as the code writes them:
 * through the two translators (every line of the catalogs, and the durations
 * Carbon writes), through Locale's dates in words, in the pagination footer
 * and in the mails. A language that does not localize gets what it always got.
 *
 * The arithmetic and the figures are in tests/Unit/JalaliTest.php and
 * LocaleNumberTest.php; the date filters of the log screens in
 * JalaliDateFilterTest.php.
 */

it('reads the numbers of its lines through one translator, and Carbon through one of its own', function () {
    expect(app('translator'))->toBeInstanceOf(LocaleTranslator::class);

    $carbon = Carbon::getTranslator();

    expect($carbon)->toBeInstanceOf(LocaleCarbonTranslator::class);

    // One translator for all of them, so Carbon::setLocale() still reaches all of them.
    foreach ([CarbonImmutable::class, CarbonInterval::class, CarbonPeriod::class, IlluminateCarbon::class] as $class) {
        expect($class::getTranslator())->toBe($carbon);
    }

    // And the validator, whose messages are filled outside the translator.
    expect(validator([], []))->toBeInstanceOf(LocaleValidator::class);
});

it('writes the numbers of a line in Persian digits', function () {
    app()->setLocale('fa');

    expect(trans_choice('common.count_devices', 11))->toBe('۱۱ دستگاه')
        ->and(__('devices.delete_count_devices', ['count' => 1234]))->toBe('۱٬۲۳۴ دستگاه حذف شود؟')
        ->and(__('overview.pct_of_fleet', ['pct' => 32]))->toBe('۳۲ درصد از کل دستگاه‌ها')
        ->and(__('overview.sessions_per_day_by_type', ['days' => 30]))->toBe('نشست‌های روزانه بر اساس نوع · ۳۰ روز گذشته')
        ->and(__('common.showing_from_to_of_total', ['from' => 21, 'to' => 40, 'total' => 1234]))->toBe('نمایش ۲۱ تا ۴۰ از ۱٬۲۳۴')
        ->and(__('overview.value_vs_last_14_days', ['value' => 3]))->toBe('۳ نسبت به ۱۴ روز گذشته')
        ->and(__('overview.range_days', ['count' => 14]))->toBe('۱۴ روز')
        ->and(__('settings.attempt_n_of_max_next', ['n' => 2, 'max' => 5]))->toBe('تلاش ۲ از ۵ · تلاش بعدی');
});

it('writes the count of a plural line in Persian digits, whichever form it picks', function () {
    app()->setLocale('fa');

    expect(trans_choice('common.count_devices', 0))->toBe('۰ دستگاه')
        ->and(trans_choice('common.count_devices', 1))->toBe('۱ دستگاه')
        ->and(trans_choice('common.count_devices', 1200))->toBe('۱٬۲۰۰ دستگاه')
        ->and(trans_choice('strategies.count_option_s', 4))->toBe('۴ گزینه')
        ->and(trans_choice('messages.moved_devices', 12, ['target' => 'Sales', 'unchanged' => 3]))
        ->toBe('۱۲ دستگاه به Sales منتقل شد. ۳ مورد بدون تغییر ماند.');
});

it('keeps the Latin digits of an id, a version, a code, an address and a type in a line', function () {
    app()->setLocale('fa');

    expect(__('devices.delete_id', ['id' => 123456789]))->toBe('حذف 123456789')
        ->and(__('nav.about_version', ['version' => '1.4.2']))->toBe('نسخه 1.4.2')
        ->and(__('labels.misc_type_n', ['type' => 9]))->toBe('نوع 9')
        ->and(AuditConnection::typeLabel(9))->toBe('نوع 9')
        ->and(__('mail.request_came_from_ip', ['ip' => '192.0.2.10']))->toBe('این درخواست از 192.0.2.10 آمده است.')
        ->and(__('mail.code_is_your_app_sign', ['code' => '123456', 'app' => 'MyTel Remote']))->toBe('123456 کد ورود شما به MyTel Remote است');
});

it('writes the numbers of a validation message in Persian digits', function () {
    app()->setLocale('fa');

    // A field is a number only when one of its rules says so; otherwise min and max count its characters.
    $errors = validator(['name' => 'a', 'tries' => 99, 'code' => '1', 'device_2' => str_repeat('a', 256)], [
        'name' => 'min:8', 'tries' => 'integer|between:1,10', 'code' => 'digits:6', 'device_2' => 'max:255',
    ])->errors();

    expect($errors->first('name'))->toBe('فیلد نام باید دست‌کم ۸ نویسه باشد.')
        ->and($errors->first('tries'))->toBe('فیلد tries باید بین ۱ تا ۱۰ باشد.')
        ->and($errors->first('code'))->toBe('فیلد کد باید ۶ رقم باشد.')
        // The number of a rule, not the name of the field: that one keeps its own digits.
        ->and($errors->first('device_2'))->toBe('فیلد device 2 نباید بیشتر از ۲۵۵ نویسه باشد.');
});

it('writes a validation message of another language as it always did', function (string $locale) {
    app()->setLocale($locale);

    // The line as the catalog has it, with the values put in by hand.
    $line = Lang::get('validation.min.string', [], $locale);
    $expected = strtr($line, [':attribute' => Lang::get('validation.attributes.name', [], $locale), ':min' => '8']);

    expect(validator(['name' => 'a'], ['name' => 'min:8'])->errors()->first('name'))->toBe($expected)
        ->and($expected)->toContain('8');
})->with(['en', 'de']);

it('writes the relative times and the durations of Carbon in Persian digits', function () {
    app()->setLocale('fa');
    Carbon::setLocale('fa');
    $this->travelTo('2026-12-10 14:30:00');

    // As the views ask: against now.
    expect(Carbon::parse('2026-12-08 14:30:00')->diffForHumans())->toBe('۲ روز پیش')
        ->and(CarbonImmutable::parse('2026-12-10 11:30:00')->diffForHumans())->toBe('۳ ساعت پیش')
        ->and(IlluminateCarbon::parse('2026-12-10 15:14:00')->diffForHumans())->toBe('۴۴ دقیقه دیگر')
        ->and(Carbon::now()->diffForHumans())->toBe('۰ ثانیه پیش')
        ->and(CarbonInterval::days(3)->hours(1)->forHumans())->toBe('۳ روز ۱ ساعت');
});

it('names a day in words with the months of the Jalali calendar', function () {
    app()->setLocale('fa');

    expect(Locale::dateWords(Carbon::parse('2026-12-10 14:30:45')))->toBe('۱۹ آذر ۱۴۰۵')
        ->and(Locale::dayMonth(Carbon::parse('2026-12-10 14:30:45')))->toBe('۱۹ آذر')
        // The first day of the year, the last of the one before (a leap year), and the last of one that is not.
        ->and(Locale::dateWords(Carbon::parse('2026-03-21')))->toBe('۱ فروردین ۱۴۰۵')
        ->and(Locale::dateWords(Carbon::parse('2026-03-20')))->toBe('۲۹ اسفند ۱۴۰۴')
        ->and(Locale::dateWords(Carbon::parse('2025-03-20')))->toBe('۳۰ اسفند ۱۴۰۳')
        ->and(Locale::dayMonth(Carbon::parse('2026-01-01')))->toBe('۱۱ دی');
});

it('names the same day in words in another language as it always did', function () {
    app()->setLocale('en');

    expect(Locale::dateWords(Carbon::parse('2026-12-10 14:30:45')))->toBe('December 10, 2026')
        ->and(Locale::dayMonth(Carbon::parse('2026-12-10 14:30:45')))->toBe('Dec 10')
        // What the view printed before: the day in PHP's own "M j".
        ->and(Locale::dayMonth(Carbon::parse('2026-12-10')))->toBe(Carbon::parse('2026-12-10')->format('M j'));

    app()->setLocale('de');

    expect(Locale::dateWords(Carbon::parse('2026-12-10')))->toBe('10. Dezember 2026')
        ->and(Locale::dayMonth(Carbon::parse('2026-12-10')))->toBe('Dec 10');
});

it('formats a moment in words, with its time when the format has one', function () {
    app()->setLocale('fa');
    $moment = Carbon::parse('2026-12-10 14:30:45');

    expect(Locale::format($moment, 'D, M j, Y g:i A'))->toBe('۱۹ آذر ۱۴۰۵، ۱۴:۳۰')
        ->and(Locale::format($moment, 'M j, Y g:i A T'))->toBe('۱۹ آذر ۱۴۰۵، ۱۴:۳۰')
        ->and(Locale::format($moment, 'Y-m-d H:i:s T'))->toBe('۱۹ آذر ۱۴۰۵، ۱۴:۳۰')
        ->and(Locale::format($moment, 'M j, Y'))->toBe('۱۹ آذر ۱۴۰۵');
});

it('formats a moment of another language as it always did', function () {
    app()->setLocale('en');
    $moment = Carbon::parse('2026-12-10 14:30:45');

    expect(Locale::format($moment, 'M j, Y g:i A T'))->toBe($moment->format('M j, Y g:i A T'))
        ->and(Locale::format($moment, 'D, M j, Y g:i A'))->toBe($moment->toDayDateTimeString())
        ->and(Locale::format($moment, 'M j'))->toBe('Dec 10');
});

it('leaves the lines and the durations of another language as they were', function (string $locale, string $devices, string $ago) {
    app()->setLocale($locale);
    Carbon::setLocale($locale);
    $this->travelTo('2026-12-10 14:30:00');

    // What the lines say with the same values put in by hand.
    $id = strtr(Lang::get('devices.delete_id', [], $locale), [':id' => '123456789']);
    $attempt = strtr(Lang::get('settings.attempt_n_of_max_next', [], $locale), [':n' => '2', ':max' => '5']);

    expect(trans_choice('common.count_devices', 1234))->toBe($devices)
        ->and(__('devices.delete_id', ['id' => 123456789]))->toBe($id)
        ->and(__('settings.attempt_n_of_max_next', ['n' => 2, 'max' => 5]))->toBe($attempt)
        ->and(Carbon::parse('2026-12-08 14:30:00')->diffForHumans())->toBe($ago)
        ->and(CarbonInterval::days(3)->hours(1)->forHumans())->toContain('3');
})->with([
    'English' => ['en', '1234 devices', '2 days ago'],
    'German' => ['de', '1234 Geräte', 'vor 2 Tagen'],
]);

it('paginates a log screen with Persian numbers', function () {
    app()->setLocale('fa');

    for ($i = 1; $i <= 25; $i++) {
        AuditConnection::create([
            'action' => 'close', 'conn_id' => $i, 'rustdesk_id' => '1234567'.$i, 'from_peer' => '111222333', 'conn_type' => 0,
        ]);
    }

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ConnectionLog::class)
        ->assertSee('<option value="20">۲۰ ردیف</option>', false)
        ->assertSee('<option value="50">۵۰ ردیف</option>', false)
        ->assertSee('<span class="fw-semibold">۲۵</span>', false)
        ->assertSee('نمایش')
        ->assertSee('تا')
        ->assertSee('از')
        ->assertSee('نتیجه')
        ->assertSee('>۲</button>', false)
        ->assertSee('>۱</span>', false);
});

it('paginates a log screen of another language as it always did', function () {
    for ($i = 1; $i <= 25; $i++) {
        AuditConnection::create([
            'action' => 'close', 'conn_id' => $i, 'rustdesk_id' => '1234567'.$i, 'from_peer' => '111222333', 'conn_type' => 0,
        ]);
    }

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ConnectionLog::class)
        ->assertSee('<option value="20">20 rows</option>', false)
        ->assertSee('<span class="fw-semibold">25</span>', false)
        ->assertSee('Showing')
        ->assertSee('results')
        ->assertSee('>2</button>', false);
});

it('writes the length of a session of a log screen in Persian words', function () {
    app()->setLocale('fa');
    Carbon::setLocale('fa');
    $this->travelTo('2026-12-10 10:00:00');

    // Closed four minutes after it opened.
    AuditConnection::create([
        'action' => 'close', 'conn_id' => 1, 'rustdesk_id' => '123456789', 'from_peer' => '111222333', 'conn_type' => 0,
        'closed_at' => now()->addMinutes(4),
    ]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test(ConnectionLog::class)
        ->assertSee('۴ دقیقه');
});

it('writes the minutes and the days of a mail in Persian, and keeps its code', function () {
    app()->setLocale('fa');
    $user = User::factory()->create();
    $invitation = new Invitation(['username' => 'akarimi', 'expires_at' => Carbon::parse('2026-12-11 14:30:00')]);

    $code = (new LoginVerificationCode('123456', 'akarimi'))->render();
    $reset = (new PasswordResetLink($user, 'https://example.test/reset', 60))->render();
    $invited = (new UserInvitation($invitation, 'https://example.test/invite', 'سارا'))->render();

    expect($code)->toContain('این کد تا ۱۰ دقیقه دیگر معتبر است.')
        ->and($code)->toContain('123456')
        ->and($reset)->toContain('این لینک تا ۶۰ دقیقه دیگر معتبر است')
        ->and($invited)->toContain('۱۴۰۵/۰۹/۲۰ ۱۴:۳۰');
});

it('writes a mail of another language as it always did', function () {
    app()->setLocale('en');
    $user = User::factory()->create();
    $invitation = new Invitation(['username' => 'akarimi', 'expires_at' => Carbon::parse('2026-12-11 14:30:00')]);

    expect((new LoginVerificationCode('123456', 'akarimi'))->render())->toContain('The code expires in 10 minutes.')
        ->and((new PasswordResetLink($user, 'https://example.test/reset', 60))->render())->toContain('The link expires in 60 minutes')
        ->and((new UserInvitation($invitation, 'https://example.test/invite', 'Sara'))->render())->toContain('2026-12-11 14:30');
});

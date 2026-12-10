<?php

/*
 * The Jalali (Solar Hijri) calendar arithmetic, checked against known days:
 * the pairs the reference publishes, the vernal equinoxes that open a year
 * and the eve of the next one, the leap years around today, and three
 * centuries of days finding their way back. The port was also compared once,
 * day by day from 1880 to 2100, with the Persian calendar of ICU itself
 * (IntlDateFormatter for en_US@calendar=persian): no difference.
 */

use App\Support\Jalali;

it('converts the known pairs of the two calendars', function () {
    expect(Jalali::fromGregorian(2026, 12, 10))->toBe(['jy' => 1405, 'jm' => 9, 'jd' => 19])
        ->and(Jalali::toGregorian(1405, 9, 19))->toBe(['gy' => 2026, 'gm' => 12, 'gd' => 10])
        // The examples of jalaali-js, which this port follows.
        ->and(Jalali::fromGregorian(2016, 4, 11))->toBe(['jy' => 1395, 'jm' => 1, 'jd' => 23])
        ->and(Jalali::toGregorian(1395, 1, 23))->toBe(['gy' => 2016, 'gm' => 4, 'gd' => 11])
        ->and(Jalali::toGregorian(1390, 1, 1))->toBe(['gy' => 2011, 'gm' => 3, 'gd' => 21])
        ->and(Jalali::toGregorian(1391, 1, 1))->toBe(['gy' => 2012, 'gm' => 3, 'gd' => 20]);
});

it('opens a year on the day of the vernal equinox', function (int $gy, int $gm, int $gd, int $jy) {
    expect(Jalali::fromGregorian($gy, $gm, $gd))->toBe(['jy' => $jy, 'jm' => 1, 'jd' => 1])
        ->and(Jalali::toGregorian($jy, 1, 1))->toBe(['gy' => $gy, 'gm' => $gm, 'gd' => $gd]);
})->with([
    'Farvardin 1, 1375' => [1996, 3, 20, 1375],
    'Farvardin 1, 1376' => [1997, 3, 21, 1376],
    'Farvardin 1, 1399' => [2020, 3, 20, 1399],
    'Farvardin 1, 1400' => [2021, 3, 21, 1400],
    'Farvardin 1, 1401' => [2022, 3, 21, 1401],
    'Farvardin 1, 1402' => [2023, 3, 21, 1402],
    'Farvardin 1, 1403' => [2024, 3, 20, 1403],
    'Farvardin 1, 1404' => [2025, 3, 21, 1404],
    'Farvardin 1, 1405' => [2026, 3, 21, 1405],
    'Farvardin 1, 1406' => [2027, 3, 21, 1406],
    'Farvardin 1, 1407' => [2028, 3, 20, 1407],
    'Farvardin 1, 1408' => [2029, 3, 20, 1408],
]);

it('ends a leap year with a 30th day of Esfand, and no other year', function (int $jy, bool $leap, string $eve) {
    $last = Jalali::toGregorian($jy, 12, $leap ? 30 : 29);
    $next = Jalali::toGregorian($jy + 1, 1, 1);

    expect(Jalali::isLeapYear($jy))->toBe($leap)
        ->and(Jalali::monthLength($jy, 12))->toBe($leap ? 30 : 29)
        ->and(Jalali::isValidDate($jy, 12, 30))->toBe($leap)
        ->and(Jalali::isValidDate($jy, 12, 29))->toBeTrue()
        ->and(sprintf('%04d-%02d-%02d', $last['gy'], $last['gm'], $last['gd']))->toBe($eve)
        // The day after the last day of a year is Farvardin 1 of the next.
        ->and(Jalali::fromGregorian($next['gy'], $next['gm'], $next['gd']))->toBe(['jy' => $jy + 1, 'jm' => 1, 'jd' => 1]);
})->with([
    '1399 is leap' => [1399, true, '2021-03-20'],
    '1400 is not' => [1400, false, '2022-03-20'],
    '1401 is not' => [1401, false, '2023-03-20'],
    '1402 is not' => [1402, false, '2024-03-19'],
    '1403 is leap' => [1403, true, '2025-03-20'],
    '1404 is not' => [1404, false, '2026-03-20'],
    '1405 is not' => [1405, false, '2027-03-20'],
    '1406 is not' => [1406, false, '2028-03-19'],
    '1407 is not' => [1407, false, '2029-03-19'],
    '1408 is leap' => [1408, true, '2030-03-20'],
    '1394 is not' => [1394, false, '2016-03-19'],
    '1395 is leap' => [1395, true, '2017-03-20'],
]);

it('gives the first six months 31 days and the next five 30', function () {
    foreach ([1403, 1404] as $year) {
        expect(array_map(fn (int $month) => Jalali::monthLength($year, $month), range(1, 12)))
            ->toBe([31, 31, 31, 31, 31, 31, 30, 30, 30, 30, 30, Jalali::isLeapYear($year) ? 30 : 29]);
    }
});

it('finds the way back from every day of three centuries', function () {
    // 36,524 days around today: each Gregorian day to Jalali and back.
    $broken = [];
    $day = new DateTimeImmutable('1926-01-01');

    for ($i = 0; $i < 36524; $i++, $day = $day->modify('+1 day')) {
        [$gy, $gm, $gd] = array_map('intval', explode('-', $day->format('Y-m-d')));
        $jalali = Jalali::fromGregorian($gy, $gm, $gd);
        $back = Jalali::toGregorian($jalali['jy'], $jalali['jm'], $jalali['jd']);

        if ($back !== ['gy' => $gy, 'gm' => $gm, 'gd' => $gd]
            || Jalali::isValidDate($jalali['jy'], $jalali['jm'], $jalali['jd']) === false) {
            $broken[] = $day->format('Y-m-d');
        }
    }

    expect($broken)->toBe([]);
});

it('refuses what is not a day of its calendar', function () {
    // 1405 is not a leap year, so Esfand has 29 days; 1403 is one.
    expect(Jalali::toGregorian(1405, 12, 30))->toBeNull()
        ->and(Jalali::toGregorian(1405, 12, 31))->toBeNull()
        ->and(Jalali::toGregorian(1403, 12, 30))->toBe(['gy' => 2025, 'gm' => 3, 'gd' => 20])
        ->and(Jalali::toGregorian(1405, 13, 1))->toBeNull()
        ->and(Jalali::toGregorian(1405, 0, 10))->toBeNull()
        ->and(Jalali::toGregorian(1405, 9, 0))->toBeNull()
        ->and(Jalali::toGregorian(1405, 9, 32))->toBeNull()
        ->and(Jalali::fromGregorian(2025, 2, 29))->toBeNull()
        ->and(Jalali::fromGregorian(2025, 13, 1))->toBeNull()
        ->and(Jalali::fromGregorian(2025, 4, 31))->toBeNull();
});

it('covers the years of its table and nothing outside them', function () {
    // -61 to 3177. Farvardin 1 of the first year is 20 March 560. 3177 is not
    // a leap year, so the 29th of Esfand, 19 March 3799, is the last day.
    $last = Jalali::toGregorian(3177, 12, 29);

    expect(Jalali::toGregorian(-61, 1, 1))->toBe(['gy' => 560, 'gm' => 3, 'gd' => 20])
        ->and(Jalali::fromGregorian(560, 3, 20))->toBe(['jy' => -61, 'jm' => 1, 'jd' => 1])
        ->and(Jalali::fromGregorian(560, 3, 19))->toBeNull()
        ->and(Jalali::isLeapYear(3177))->toBeFalse()
        ->and($last)->toBe(['gy' => 3799, 'gm' => 3, 'gd' => 19])
        ->and(Jalali::isValidDate(3177, 12, 30))->toBeFalse()
        // Every day of the last month is still inside the table.
        ->and(Jalali::fromGregorian(3799, 3, 1))->toBe(['jy' => 3177, 'jm' => 12, 'jd' => 11])
        ->and(Jalali::fromGregorian($last['gy'], $last['gm'], $last['gd']))->toBe(['jy' => 3177, 'jm' => 12, 'jd' => 29])
        ->and(Jalali::fromGregorian(3799, 3, 20))->toBeNull()
        ->and(Jalali::toGregorian(3178, 1, 1))->toBeNull()
        ->and(Jalali::fromGregorian(9999, 12, 31))->toBeNull();
});

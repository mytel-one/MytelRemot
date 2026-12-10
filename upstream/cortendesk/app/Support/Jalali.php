<?php

namespace App\Support;

/**
 * The Jalali (Solar Hijri) calendar: how a Gregorian date and a Jalali date
 * correspond.
 *
 * Port of the arithmetic of jalaali-js (https://github.com/jalaali/jalaali-js,
 * MIT License, Copyright (c) 2020 Behrang Norouzinia), which is the algorithm
 * Kazimierz M. Borkowski published in "The Persian calendar for 3000 years"
 * (1996): a table of the years that open a new leap cycle, and the day of
 * March on which each Farvardin 1 falls. It is exact for the Jalali years -61
 * to 3177.
 *
 * The PHP image has ext-intl, but its ICU data carries no Persian calendar
 * for "fa", so this is the console's only conversion. Dates are Gregorian
 * everywhere else (storage, URLs, exports); only Locale reads this class.
 *
 * A date outside the table, or one that is not a real date of its calendar,
 * gives null rather than an exception: these methods run while a page is
 * being formatted.
 */
final class Jalali
{
    /** The Jalali years that open a new leap cycle. */
    private const BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

    /** The first and the last Jalali year the table covers. */
    private const FIRST_YEAR = -61;

    private const LAST_YEAR = 3177;

    /**
     * The Jalali date of a Gregorian one, or null for a date that is not real
     * or that falls outside the table.
     *
     * @return array{jy: int, jm: int, jd: int}|null
     */
    public static function fromGregorian(int $year, int $month, int $day): ?array
    {
        if (checkdate($month, $day, $year) === false) {
            return null;
        }

        $julianDay = self::toJulianDay($year, $month, $day);

        if ($julianDay < self::firstDay() || $julianDay > self::lastDay()) {
            return null;
        }

        // The last months of the last year fall one Gregorian year after it.
        $jy = min(self::fromJulianDay($julianDay)['gy'] - 621, self::LAST_YEAR);
        $start = self::yearStart($jy);

        // Days since Farvardin 1.
        $k = $julianDay - self::toJulianDay($start['gy'], 3, $start['march']);

        if ($k >= 0) {
            if ($k <= 185) {
                // The first six months have 31 days each.
                return ['jy' => $jy, 'jm' => 1 + intdiv($k, 31), 'jd' => $k % 31 + 1];
            }

            // The other six have 30.
            $k -= 186;
        } else {
            // The date belongs to the year before.
            $jy--;
            $k += 179;

            if ($start['leap'] === 1) {
                $k++;
            }
        }

        return ['jy' => $jy, 'jm' => 7 + intdiv($k, 30), 'jd' => $k % 30 + 1];
    }

    /**
     * The Gregorian date of a Jalali one, or null when year, month and day are
     * not a real Jalali date: 1405/12/31 is not one, 1405 is not a leap year.
     *
     * @return array{gy: int, gm: int, gd: int}|null
     */
    public static function toGregorian(int $year, int $month, int $day): ?array
    {
        if (self::isValidDate($year, $month, $day) === false) {
            return null;
        }

        $start = self::yearStart($year);

        return self::fromJulianDay(
            self::toJulianDay($start['gy'], 3, $start['march']) + ($month - 1) * 31 - intdiv($month, 7) * ($month - 7) + $day - 1
        );
    }

    /** Whether year, month and day name a real Jalali date. */
    public static function isValidDate(int $year, int $month, int $day): bool
    {
        return $year >= self::FIRST_YEAR && $year <= self::LAST_YEAR
            && $month >= 1 && $month <= 12
            && $day >= 1 && $day <= self::monthLength($year, $month);
    }

    /** Whether the Jalali year has 366 days. The year must be inside the table. */
    public static function isLeapYear(int $year): bool
    {
        return self::leapState($year) === 0;
    }

    /** Days in a Jalali month. The year must be inside the table. */
    public static function monthLength(int $year, int $month): int
    {
        if ($month <= 6) {
            return 31;
        }

        if ($month <= 11) {
            return 30;
        }

        return self::isLeapYear($year) ? 30 : 29;
    }

    /**
     * Where a Jalali year starts: the Gregorian year of its Farvardin 1, the day
     * of March that day is, and leapState() of the year.
     *
     * @return array{gy: int, march: int, leap: int}
     */
    private static function yearStart(int $year): array
    {
        $gy = $year + 621;
        // Persian-calendar leap years from AD 621 up to the start of the year.
        $leapJ = -14;
        $previous = self::BREAKS[0];
        $jump = 0;

        // Find the cycle the year is in.
        foreach (array_slice(self::BREAKS, 1) as $break) {
            $jump = $break - $previous;

            if ($year < $break) {
                break;
            }

            $leapJ += intdiv($jump, 33) * 8 + intdiv($jump % 33, 4);
            $previous = $break;
        }

        $n = $year - $previous;
        $leapJ += intdiv($n, 33) * 8 + intdiv($n % 33 + 3, 4);

        if ($jump % 33 === 4 && $jump - $n === 4) {
            $leapJ++;
        }

        // The same count for the Gregorian calendar up to that year.
        $leapG = intdiv($gy, 4) - intdiv((intdiv($gy, 100) + 1) * 3, 4) - 150;

        return ['gy' => $gy, 'march' => 20 + $leapJ - $leapG, 'leap' => self::leapState($year)];
    }

    /** The Julian Day of Farvardin 1 in the first year of the table. */
    private static function firstDay(): int
    {
        $start = self::yearStart(self::FIRST_YEAR);

        return self::toJulianDay($start['gy'], 3, $start['march']);
    }

    /** The Julian Day of the last day (Esfand 29 or 30) of the last year of the table. */
    private static function lastDay(): int
    {
        $start = self::yearStart(self::LAST_YEAR);

        // 336 days (six months of 31 and five of 30) open the last month; its 29 or 30 days follow.
        return self::toJulianDay($start['gy'], 3, $start['march']) + 335 + self::monthLength(self::LAST_YEAR, 12);
    }

    /**
     * Years passed since the last leap year of the cycle: 0 when the year
     * itself is a leap year.
     */
    private static function leapState(int $year): int
    {
        $previous = self::BREAKS[0];
        $jump = 0;

        foreach (array_slice(self::BREAKS, 1) as $break) {
            $jump = $break - $previous;

            if ($year < $break) {
                break;
            }

            $previous = $break;
        }

        $n = $year - $previous;

        // The first years of a cycle belong to the leap rule of the one before.
        if ($jump - $n < 6) {
            $n = $n - $jump + intdiv($jump + 4, 33) * 33;
        }

        $leap = (($n + 1) % 33 - 1) % 4;

        return $leap === -1 ? 4 : $leap;
    }

    /** A Gregorian date as a Julian Day number. */
    private static function toJulianDay(int $year, int $month, int $day): int
    {
        $julianDay = intdiv(($year + intdiv($month - 8, 6) + 100100) * 1461, 4)
            + intdiv(153 * (($month + 9) % 12) + 2, 5)
            + $day - 34840408;

        return $julianDay - intdiv(intdiv($year + 100100 + intdiv($month - 8, 6), 100) * 3, 4) + 752;
    }

    /** A Julian Day number as a Gregorian date. */
    private static function fromJulianDay(int $julianDay): array
    {
        $j = 4 * $julianDay + 139361631;
        $j = $j + intdiv(intdiv(4 * $julianDay + 183187720, 146097) * 3, 4) * 4 - 3908;
        $i = intdiv($j % 1461, 4) * 5 + 308;
        $month = intdiv($i, 153) % 12 + 1;

        return [
            'gy' => intdiv($j, 1461) - 100100 + intdiv(8 - $month, 6),
            'gm' => $month,
            'gd' => intdiv($i % 153, 5) + 1,
        ];
    }
}

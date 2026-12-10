/**
 * The Jalali (Solar Hijri) calendar: the Jalali date of a Gregorian one.
 *
 * A port of the arithmetic of jalaali-js (https://github.com/jalaali/jalaali-js,
 * MIT License, Copyright (c) 2020 Behrang Noruzi Niya), which is the algorithm
 * Kazimierz M. Borkowski published in "The Persian calendar for 3000 years"
 * (1996): a table of the years that open a new leap cycle, and the day of March
 * on which each Farvardin 1 falls. It is exact for the Jalali years -61 to 3177,
 * and it is the conversion the console itself runs (app/Support/Jalali.php), so
 * the two surfaces name a day alike.
 *
 * A browser's own Intl can write the Persian calendar too, but not every
 * browser does and each format is its own; the console writes "YYYY/MM/DD".
 */

/** The Jalali years that open a new leap cycle. */
const BREAKS = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178];

/** The first and the last Jalali year the table covers. */
const FIRST_YEAR = -61;
const LAST_YEAR = 3177;

/** The quotient of two integers, cut toward zero as intdiv() does. */
function div(a: number, b: number): number {
  return Math.trunc(a / b);
}

/** Where a Jalali year starts: the Gregorian year of its Farvardin 1, the day of March that day is, and its leapState(). */
function yearStart(year: number): { gy: number; march: number; leap: number } {
  const gy = year + 621;
  // Persian-calendar leap years from AD 621 up to the start of the year.
  let leapJ = -14;
  let previous = BREAKS[0];
  let jump = 0;

  // Find the cycle the year is in.
  for (let i = 1; i < BREAKS.length; i++) {
    jump = BREAKS[i]! - previous;
    if (year < BREAKS[i]!) break;
    leapJ += div(jump, 33) * 8 + div(jump % 33, 4);
    previous = BREAKS[i]!;
  }

  const n = year - previous;
  leapJ += div(n, 33) * 8 + div((n % 33) + 3, 4);

  if (jump % 33 === 4 && jump - n === 4) leapJ += 1;

  // The same count for the Gregorian calendar up to that year.
  const leapG = div(gy, 4) - div((div(gy, 100) + 1) * 3, 4) - 150;

  return { gy, march: 20 + leapJ - leapG, leap: leapState(year) };
}

/** Years passed since the last leap year of the cycle: 0 when the year itself is a leap year. */
function leapState(year: number): number {
  let previous = BREAKS[0]!;
  let jump = 0;

  for (let i = 1; i < BREAKS.length; i++) {
    jump = BREAKS[i]! - previous;
    if (year < BREAKS[i]!) break;
    previous = BREAKS[i]!;
  }

  let n = year - previous;

  // The first years of a cycle belong to the leap rule of the one before.
  if (jump - n < 6) n = n - jump + div(jump + 4, 33) * 33;

  const leap = (((n + 1) % 33) - 1) % 4;

  return leap === -1 ? 4 : leap;
}

/** A Gregorian date as a Julian Day number. */
function toJulianDay(year: number, month: number, day: number): number {
  const julianDay =
    div((year + div(month - 8, 6) + 100100) * 1461, 4) + div(153 * ((month + 9) % 12) + 2, 5) + day - 34840408;

  return julianDay - div(div(year + 100100 + div(month - 8, 6), 100) * 3, 4) + 752;
}

/** A Julian Day number as a Gregorian date. */
function fromJulianDay(julianDay: number): { gy: number; gm: number; gd: number } {
  let j = 4 * julianDay + 139361631;
  j = j + div(div(4 * julianDay + 183187720, 146097) * 3, 4) * 4 - 3908;
  const i = div(j % 1461, 4) * 5 + 308;
  const gm = div(i, 153) % 12 + 1;

  return { gy: div(j, 1461) - 100100 + div(8 - gm, 6), gm, gd: div(i % 153, 5) + 1 };
}

/** Whether the Jalali year has 366 days. The year must be inside the table. */
export function isLeapYear(year: number): boolean {
  return leapState(year) === 0;
}

/** Days in a Gregorian month. */
function monthLength(year: number, month: number): number {
  const leap = year % 4 === 0 && (year % 100 !== 0 || year % 400 === 0);

  return [31, leap ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][month - 1] ?? 0;
}

/**
 * The Jalali date of a Gregorian one: { jy, jm, jd }, the year, the month
 * from 1 (Farvardin) and the day. null for a date that is not real or that
 * falls outside the table, so a caller can keep what it would have shown.
 */
export function toJalali(gy: number, gm: number, gd: number): { jy: number; jm: number; jd: number } | null {
  if (gm < 1 || gm > 12 || gd < 1 || gd > monthLength(gy, gm)) return null;

  const julianDay = toJulianDay(gy, gm, gd);
  const first = yearStart(FIRST_YEAR);
  const last = yearStart(LAST_YEAR);
  // 336 days (six months of 31 and five of 30) open the last month; its 29 or 30 days follow.
  const lastMonthLength = isLeapYear(LAST_YEAR) ? 30 : 29;
  const lastDay = toJulianDay(last.gy, 3, last.march) + 335 + lastMonthLength;

  if (julianDay < toJulianDay(first.gy, 3, first.march) || julianDay > lastDay) return null;

  // The last months of the last year fall one Gregorian year after it.
  let jy = Math.min(fromJulianDay(julianDay).gy - 621, LAST_YEAR);
  const start = yearStart(jy);

  // Days since Farvardin 1.
  let k = julianDay - toJulianDay(start.gy, 3, start.march);

  if (k >= 0) {
    if (k <= 185) {
      // The first six months have 31 days each.
      return { jy, jm: 1 + div(k, 31), jd: (k % 31) + 1 };
    }
    // The other six have 30.
    k -= 186;
  } else {
    // The date belongs to the year before.
    jy -= 1;
    k += 179;
    if (start.leap === 1) k += 1;
  }

  return { jy, jm: 7 + div(k, 30), jd: (k % 30) + 1 };
}

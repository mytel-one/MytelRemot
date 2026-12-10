import { describe, expect, it } from 'vitest';
import { isLeapYear, toJalali } from './jalali';

// The same vectors as the console's own conversion (tests/Unit/JalaliTest.php):
// the two surfaces must name a day alike.
describe('toJalali', () => {
  it('converts the known pairs of the two calendars', () => {
    expect(toJalali(2026, 12, 10)).toEqual({ jy: 1405, jm: 9, jd: 19 });
    expect(toJalali(2026, 11, 22)).toEqual({ jy: 1405, jm: 9, jd: 1 });
    expect(toJalali(2026, 7, 27)).toEqual({ jy: 1405, jm: 5, jd: 5 });
    // The examples of jalaali-js, which this port follows.
    expect(toJalali(2016, 4, 11)).toEqual({ jy: 1395, jm: 1, jd: 23 });
    expect(toJalali(2011, 3, 21)).toEqual({ jy: 1390, jm: 1, jd: 1 });
    expect(toJalali(2012, 3, 20)).toEqual({ jy: 1391, jm: 1, jd: 1 });
  });

  it('opens a year on the day of the vernal equinox', () => {
    const years: Array<[number, number, number, number]> = [
      [1996, 3, 20, 1375],
      [1997, 3, 21, 1376],
      [2020, 3, 20, 1399],
      [2021, 3, 21, 1400],
      [2022, 3, 21, 1401],
      [2023, 3, 21, 1402],
      [2024, 3, 20, 1403],
      [2025, 3, 21, 1404],
      [2026, 3, 21, 1405],
      [2027, 3, 21, 1406],
      [2028, 3, 20, 1407],
      [2029, 3, 20, 1408],
    ];
    for (const [gy, gm, gd, jy] of years) {
      expect(toJalali(gy, gm, gd)).toEqual({ jy, jm: 1, jd: 1 });
    }
  });

  it('ends a leap year with a 30th day of Esfand, and no other year', () => {
    const years: Array<[number, boolean]> = [
      [1394, false], [1395, true], [1399, true], [1400, false], [1401, false], [1402, false],
      [1403, true], [1404, false], [1405, false], [1406, false], [1407, false], [1408, true],
    ];
    for (const [jy, leap] of years) expect(isLeapYear(jy)).toBe(leap);

    // 1403 is a leap year, so its Esfand has a 30th day; 1405 is not one.
    expect(toJalali(2025, 3, 20)).toEqual({ jy: 1403, jm: 12, jd: 30 });
    expect(toJalali(2027, 3, 20)).toEqual({ jy: 1405, jm: 12, jd: 29 });
    expect(toJalali(2027, 3, 21)).toEqual({ jy: 1406, jm: 1, jd: 1 });
  });

  it('refuses what is not a day of the Gregorian calendar', () => {
    expect(toJalali(2025, 2, 29)).toBeNull();
    expect(toJalali(2024, 2, 29)).toEqual({ jy: 1402, jm: 12, jd: 10 });
    expect(toJalali(2025, 13, 1)).toBeNull();
    expect(toJalali(2025, 0, 10)).toBeNull();
    expect(toJalali(2025, 9, 0)).toBeNull();
    expect(toJalali(2025, 4, 31)).toBeNull();
  });

  it('covers the years of its table and nothing outside them', () => {
    // -61 to 3177. Farvardin 1 of the first year is 20 March 560. 3177 is not
    // a leap year, so the 29th of Esfand, 19 March 3799, is the last day.
    expect(toJalali(560, 3, 20)).toEqual({ jy: -61, jm: 1, jd: 1 });
    expect(toJalali(560, 3, 19)).toBeNull();
    expect(isLeapYear(3177)).toBe(false);
    expect(toJalali(3799, 3, 19)).toEqual({ jy: 3177, jm: 12, jd: 29 });
    expect(toJalali(3799, 3, 20)).toBeNull();
    expect(toJalali(9999, 12, 31)).toBeNull();
  });

  it('finds the way back from every day of a century', () => {
    // Each day is the one after the day before, in a calendar whose first six
    // months have 31 days, the next five 30, and the last 29 or 30.
    const day = new Date(Date.UTC(1926, 0, 1));
    let previous = toJalali(day.getUTCFullYear(), day.getUTCMonth() + 1, day.getUTCDate());

    for (let i = 0; i < 36524; i++) {
      day.setUTCDate(day.getUTCDate() + 1);
      const got = toJalali(day.getUTCFullYear(), day.getUTCMonth() + 1, day.getUTCDate());
      expect(got).not.toBeNull();

      let { jy, jm, jd } = previous!;
      jd += 1;
      const length = jm <= 6 ? 31 : jm <= 11 ? 30 : isLeapYear(jy) ? 30 : 29;
      if (jd > length) {
        jd = 1;
        jm += 1;
        if (jm > 12) {
          jm = 1;
          jy += 1;
        }
      }
      expect(got).toEqual({ jy, jm, jd });
      previous = got;
    }
  });
});

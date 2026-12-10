import { afterEach, describe, expect, it } from 'vitest';
import {
  clockText,
  countText,
  dateTimeText,
  isPersian,
  numberText,
  percentText,
  setCatalog,
  tl,
  tn,
} from './i18n';
import { formatDuration, formatMbps } from './ui/common';
import { formatBytes } from './core/file-transfer';

afterEach(() => setCatalog(undefined));

/** The page says its language on <html lang="…">; the worker and the tests have no document. */
function withPageLang<T>(lang: string, run: () => T): T {
  const g = globalThis as { document?: { documentElement: { lang: string } } };
  const had = g.document;
  g.document = { documentElement: { lang } };
  try {
    return run();
  } finally {
    if (had) g.document = had;
    else delete g.document;
  }
}

const PERSIAN = ['fa', 'fa-IR', 'FA'];
const OTHER = ['en', 'en-US', 'de', 'tr', 'zh-CN', 'ar'];

describe('isPersian', () => {
  it('is true for Persian, by any tag, and false for every other language', () => {
    for (const lang of PERSIAN) expect(isPersian(lang)).toBe(true);
    for (const lang of OTHER) expect(isPersian(lang)).toBe(false);
    // Arabic and Hebrew run right to left, and still write Latin digits.
    expect(isPersian('he')).toBe(false);
    expect(isPersian()).toBe(false);
  });
});

describe('numberText', () => {
  it('writes the digits of Persian and its decimal sign', () => {
    expect(numberText(0, 'fa')).toBe('۰');
    expect(numberText(11, 'fa-IR')).toBe('۱۱');
    expect(numberText(1.5, 'fa')).toBe('۱٫۵');
    expect(numberText('0.00', 'fa')).toBe('۰٫۰۰');
    expect(numberText('1405/09/19', 'fa')).toBe('۱۴۰۵/۰۹/۱۹');
    expect(numberText('05:30', 'fa')).toBe('۰۵:۳۰');
    expect(numberText(-7, 'fa')).toBe('-۷');
  });

  it('gives every other language the text it always got', () => {
    for (const lang of OTHER) {
      expect(numberText(1234567, lang)).toBe('1234567');
      expect(numberText(1.5, lang)).toBe('1.5');
      expect(numberText('0.00', lang)).toBe('0.00');
    }
  });
});

describe('countText', () => {
  it('groups the thousands of a Persian count', () => {
    expect(countText(7, 'fa')).toBe('۷');
    expect(countText(999, 'fa')).toBe('۹۹۹');
    expect(countText(1000, 'fa')).toBe('۱٬۰۰۰');
    expect(countText(1234567, 'fa')).toBe('۱٬۲۳۴٬۵۶۷');
    // A count is whole; the fraction is cut.
    expect(countText(1234.9, 'fa')).toBe('۱٬۲۳۴');
  });

  it('groups nothing in every other language', () => {
    for (const lang of OTHER) expect(countText(1234567, lang)).toBe('1234567');
  });
});

describe('percentText', () => {
  it('writes the Persian percent sign after Persian digits', () => {
    expect(percentText(32, 'fa')).toBe('۳۲٪');
    expect(percentText(150, 'fa')).toBe('۱۵۰٪');
    expect(percentText('75', 'fa')).toBe('۷۵٪');
  });

  it('keeps "32%" in every other language', () => {
    for (const lang of OTHER) {
      expect(percentText(32, lang)).toBe('32%');
      expect(percentText('75', lang)).toBe('75%');
    }
  });
});

describe('dateTimeText', () => {
  it('names the Jalali day of Persian with the time on 24 hours', () => {
    expect(dateTimeText(new Date(2026, 11, 10, 14, 30), 'fa')).toBe('۱۴۰۵/۰۹/۱۹ ۱۴:۳۰');
    expect(dateTimeText(new Date(2026, 11, 10, 14, 30), 'fa-IR')).toBe('۱۴۰۵/۰۹/۱۹ ۱۴:۳۰');
    expect(dateTimeText(new Date(2026, 2, 21, 0, 5), 'fa')).toBe('۱۴۰۵/۰۱/۰۱ ۰۰:۰۵');
    // The last day of a year and the first of the one after.
    expect(dateTimeText(new Date(2027, 2, 20, 23, 59), 'fa')).toBe('۱۴۰۵/۱۲/۲۹ ۲۳:۵۹');
    expect(dateTimeText(new Date(2027, 2, 21, 0, 0), 'fa')).toBe('۱۴۰۶/۰۱/۰۱ ۰۰:۰۰');
  });

  it('gives every other language what toLocaleString() always gave', () => {
    const date = new Date(2026, 11, 10, 14, 30);
    for (const lang of OTHER) expect(dateTimeText(date, lang)).toBe(date.toLocaleString());
    expect(dateTimeText(date)).toBe(date.toLocaleString());
  });

  it('falls back to the Gregorian text outside the years of the table', () => {
    const date = new Date(9999, 11, 31, 14, 30);
    expect(dateTimeText(date, 'fa')).toBe(date.toLocaleString());
  });
});

describe('clockText', () => {
  it('writes the time of Persian on 24 hours, with a leading zero', () => {
    expect(clockText(new Date(2026, 11, 10, 9, 5, 3), 'fa')).toBe('۰۹:۰۵:۰۳');
    expect(clockText(new Date(2026, 11, 10, 23, 59, 59), 'fa')).toBe('۲۳:۵۹:۵۹');
  });

  it('gives every other language what toLocaleTimeString() always gave', () => {
    const date = new Date(2026, 11, 10, 9, 5, 3);
    for (const lang of OTHER) expect(clockText(date, lang)).toBe(date.toLocaleTimeString());
  });
});

describe('translations', () => {
  it('writes the count of a plural line in Persian digits, with its thousands grouped', () => {
    withPageLang('fa-IR', () => {
      setCatalog({ n: ':count فایل|:count فایل‌ها', typed: ':count نویسه تایپ شد' });
      expect(tn('n', 1)).toBe('۱ فایل');
      expect(tn('n', 3)).toBe('۳ فایل‌ها');
      expect(tn('typed', 1234)).toBe('۱٬۲۳۴ نویسه تایپ شد');
    });
  });

  it('never touches the identifier a placeholder carries, even in Persian', () => {
    withPageLang('fa-IR', () => {
      setCatalog({ line: 'پورت :port، شناسه :id، نسخه :version' });
      expect(tl('line', { port: 21115, id: 185473209, version: '1.4.2' }))
        .toBe('پورت 21115، شناسه 185473209، نسخه 1.4.2');
    });
  });

  it('keeps the plural lines of every other language as they were', () => {
    setCatalog({ n: ':count file|:count files' });
    expect(tn('n', 1)).toBe('1 file');
    expect(tn('n', 3)).toBe('3 files');
    withPageLang('de', () => expect(tn('n', 1234)).toBe('1234 files'));
  });
});

describe('the formatters of the client', () => {
  it('write the duration, the bitrate and the sizes of a Persian page in its digits', () => {
    withPageLang('fa-IR', () => {
      expect(formatDuration(0)).toBe('۰۰:۰۰');
      expect(formatDuration(65_000)).toBe('۰۱:۰۵');
      expect(formatDuration(3_723_000)).toBe('۱:۰۲:۰۳');
      // Above 10 the bitrate keeps one decimal, below it two.
      expect(formatMbps(123)).toBe('۱۲۳ Mbps');
      expect(formatMbps(12.34)).toBe('۱۲٫۳ Mbps');
      expect(formatMbps(1.234)).toBe('۱٫۲۳ Mbps');
      expect(formatMbps(-1)).toBe('۰٫۰۰ Mbps');
      expect(formatBytes(512)).toBe('۵۱۲ B');
      expect(formatBytes(1536)).toBe('۱٫۵۰ KB');
      expect(formatBytes(25_786_163)).toBe('۲۴٫۶ MB');
    });
  });

  it('write those of every other page as they always did', () => {
    for (const lang of OTHER) {
      withPageLang(lang, () => {
        expect(formatDuration(65_000)).toBe('01:05');
        expect(formatDuration(3_723_000)).toBe('1:02:03');
        expect(formatMbps(123)).toBe('123 Mbps');
        expect(formatMbps(12.34)).toBe('12.3 Mbps');
        expect(formatMbps(1.234)).toBe('1.23 Mbps');
        expect(formatMbps(-1)).toBe('0.00 Mbps');
        expect(formatBytes(512)).toBe('512 B');
        expect(formatBytes(1536)).toBe('1.50 KB');
        expect(formatBytes(25_786_163)).toBe('24.6 MB');
      });
    }
  });
});

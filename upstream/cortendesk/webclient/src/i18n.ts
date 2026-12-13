/**
 * Translation lookup for the web client.
 *
 * The strings live in Laravel's lang files (lang/<locale>/webclient.php); the
 * console page injects the active language, with English filling any gap, as
 * `window.__RD__.messages`. The session worker has no `window`, so the UI
 * hands it the same table with the connect command (setCatalog).
 *
 * Placeholders use Laravel's ":name" syntax, so the same catalog is checked by
 * `php artisan lang:check`.
 *
 * Numbers and dates follow the page's language the way the console does
 * (app/Support/Locale.php): Persian writes counts, durations and sizes in its
 * own digits and a day in the Jalali calendar; every other language gets the
 * text the client always showed. numberText(), countText(), percentText(),
 * dateTimeText() and clockText() are the only places that decide.
 */

import english from './i18n-en.json';
import { toJalali } from './jalali';

export type Catalog = Record<string, string>;
export type Params = Record<string, string | number>;

let workerCatalog: Catalog | undefined;
let workerProduct: string | undefined;

/**
 * Use this table instead of window.__RD__.messages (session worker), and
 * this name of the product in place of the one the page would read.
 */
export function setCatalog(catalog: Catalog | undefined, product?: string): void {
  workerCatalog = catalog;
  workerProduct = product;
}

function catalog(): Catalog {
  if (workerCatalog) return workerCatalog;
  const rd = (globalThis as { __RD__?: { messages?: Catalog } }).__RD__;
  return rd?.messages ?? {};
}

function fill(text: string, params?: Params): string {
  if (!params) return text;
  return text.replace(/:([A-Za-z_]+)/g, (whole, name: string) => (name in params ? String(params[name]) : whole));
}

// English, generated from lang/en/webclient.php (php artisan lang:webclient).
// Fills any gap: a page without messages, a key a translation lacks, tests.
const EN: Catalog = english;

function text(key: string): string {
  return catalog()[key] ?? EN[key] ?? key;
}

// ":product" in a line is the name of the product. The console gives it
// (window.__RD__.productName) and the worker receives it with the table; the
// English fallback keeps the placeholder, as the catalogue has it, so no line
// reaches the screen with it.
function product(): string {
  const given = workerProduct?.trim();
  if (given) return given;
  const rd = (globalThis as { __RD__?: { productName?: string } }).__RD__;
  return rd?.productName?.trim() || 'Remote Desktop';
}

/** Whether the key has text in the page's language or in English. */
export function hasText(key: string): boolean {
  return key in catalog() || key in EN;
}

/** The translation for a key, falling back to English, then to the key. */
export function tl(key: string, params?: Params): string {
  return fill(text(key), { product: product(), ...params });
}

export function pageLang(): string {
  return (typeof document !== 'undefined' && document.documentElement.lang) || 'en';
}

/** Whether the language writes numbers in Persian digits and its days in the Jalali calendar. Today only Persian does. */
export function isPersian(lang: string = pageLang()): boolean {
  return lang.toLowerCase().split(/[-_]/)[0] === 'fa';
}

const PERSIAN_DIGITS = '۰۱۲۳۴۵۶۷۸۹';

/**
 * A number as the page's language writes it: Persian digits, with "٫" before
 * the decimals, in Persian; the text itself in every other language, which is
 * what the client always showed. Pass a count-like value only: an id, a port
 * or a version keeps its Latin digits and never goes through here.
 */
export function numberText(value: number | string, lang: string = pageLang()): string {
  const text = String(value);

  return isPersian(lang) ? text.replace(/\d/g, (d) => PERSIAN_DIGITS[Number(d)] ?? d).replace('.', '٫') : text;
}

/** An integer count, its thousands grouped in Persian ("۱۲٬۳۴۵"); the plain digits elsewhere. */
export function countText(value: number, lang: string = pageLang()): string {
  if (!isPersian(lang)) return String(value);

  return numberText(String(Math.trunc(value)).replace(/\B(?=(\d{3})+(?!\d))/g, '٬'), lang);
}

/** A share in percent: "32%", or "۳۲٪" in Persian. */
export function percentText(value: number | string, lang: string = pageLang()): string {
  return isPersian(lang) ? numberText(value, lang) + '٪' : `${value}%`;
}

/** Two digits, with a leading zero. */
function pad(n: number): string {
  return String(n).padStart(2, '0');
}

/**
 * A date and its time as the page's language writes it. Persian names the
 * Jalali day, "۱۴۰۵/۰۹/۱۹ ۱۴:۳۰", on the clock of the browser; every other
 * language gets what toLocaleString() always gave.
 */
export function dateTimeText(date: Date, lang: string = pageLang()): string {
  if (!isPersian(lang)) return date.toLocaleString();

  const day = toJalali(date.getFullYear(), date.getMonth() + 1, date.getDate());
  if (!day) return date.toLocaleString();

  return numberText(`${day.jy}/${pad(day.jm)}/${pad(day.jd)} ${pad(date.getHours())}:${pad(date.getMinutes())}`, lang);
}

/** The time of a log line: "۱۴:۳۰:۰۵" on 24 hours in Persian; what toLocaleTimeString() always gave elsewhere. */
export function clockText(date: Date, lang: string = pageLang()): string {
  if (!isPersian(lang)) return date.toLocaleTimeString();

  return numberText(`${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`, lang);
}

/**
 * Lower-case a label for use mid-sentence ("Peer enabled audio"). German
 * capitalizes nouns, and Chinese, Japanese and Korean have no case (lowering
 * would only mangle Latin acronyms such as TCP), so those are left alone.
 */
export function lowerLabel(label: string): string {
  return /^(de|zh|ja|ko)\b/i.test(pageLang()) ? label : label.toLowerCase();
}

/**
 * Which "|" form a count takes, the same rule Laravel's trans_choice applies,
 * so one catalog string works on both sides: one form (Chinese, Japanese,
 * Korean, Turkish), one/other (most European languages), 0 and 1 as "one"
 * (French), and three forms for Slavic languages.
 */
export function pluralIndex(lang: string, n: number): number {
  n = Math.abs(n);
  const base = lang.toLowerCase().split(/[-_]/)[0];
  switch (base) {
    case 'zh': case 'ja': case 'ko': case 'tr': case 'id': case 'vi': case 'th':
      return 0;
    case 'fr':
      return n === 0 || n === 1 ? 0 : 1;
    case 'ru': case 'uk': case 'be': case 'sr': case 'hr': case 'bs':
      return n % 10 === 1 && n % 100 !== 11 ? 0 : n % 10 >= 2 && n % 10 <= 4 && (n % 100 < 10 || n % 100 >= 20) ? 1 : 2;
    case 'cs': case 'sk':
      return n === 1 ? 0 : n >= 2 && n <= 4 ? 1 : 2;
    case 'pl':
      return n === 1 ? 0 : n % 10 >= 2 && n % 10 <= 4 && (n % 100 < 12 || n % 100 > 14) ? 1 : 2;
    default:
      return n === 1 ? 0 : 1;
  }
}

/**
 * tl() escaped for HTML. Use it wherever the text lands in innerHTML or an
 * attribute: a catalog is data, and one "<" or "&" in a translation must not
 * break the markup.
 */
export function htl(key: string, params?: Params): string {
  return tl(key, params).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/** Like tl(), for a "|"-separated plural message; the form follows pluralIndex(). */
export function tn(key: string, count: number, params?: Params): string {
  const forms = text(key).split('|');
  const form = forms[pluralIndex(pageLang(), count)] ?? forms[0];
  // The count itself is written in the digits of the page's language.
  const all: Params = { product: product(), count, ...params };
  if (isPersian() && typeof all.count === 'number') all.count = countText(all.count);

  return fill(form, all);
}

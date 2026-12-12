// The connect screen of the browser client (its top bar and its card) as two
// design reviews read it (design audit 2026-12-12: E-8, E-9, E-15, M3-16,
// M3-17, M3-25, M3-26). What the stylesheet, the source and the catalog have
// to keep to is written down here: text that reads in both themes, the mark in
// the face of the brand, no text under 12 px, the dark look wherever the
// console sets the dark theme, and no empty pill before a device is chosen.
// The markup as a page renders it is in connect-card.test.ts.

import { readFileSync } from 'node:fs';
import { afterEach, describe, expect, it } from 'vitest';
import { setCatalog, tl } from '../i18n';

afterEach(() => setCatalog(undefined));

/** The file without its comment lines: what is left is what a reader can meet. */
const visible = (file: string): string =>
  readFileSync(new URL(file, import.meta.url), 'utf8')
    .split('\n')
    .filter((line) => !/^\s*(\/\/|\*|\/\*)/.test(line))
    .join('\n');

type Declaration = { context: string; property: string; value: string };

/** Every declaration with the at-rules and selectors it sits under. */
function declarations(css: string): Declaration[] {
  const found: Declaration[] = [];
  const frames: string[] = [];
  let buffer = '';
  let quote = '';
  let parens = 0;
  const flush = (): void => {
    const text = buffer.trim();
    const colon = text.indexOf(':');
    if (colon > 0 && !frames.at(-1)?.startsWith('@')) {
      found.push({
        context: frames.join(' / '),
        property: text.slice(0, colon).trim().toLowerCase(),
        value: text.slice(colon + 1).trim(),
      });
    }
    buffer = '';
  };
  for (const ch of css.replace(/\/\*[\s\S]*?\*\//g, '')) {
    if (quote) {
      if (ch === quote || ch === '\n') quote = '';
    } else if (ch === '"' || ch === "'") {
      quote = ch;
    } else if (ch === '{') {
      frames.push(buffer.trim().replace(/\s+/g, ' '));
      buffer = '';
      continue;
    } else if (ch === '}') {
      flush();
      frames.pop();
      continue;
    } else if (ch === ';' && parens === 0) {
      flush();
      continue;
    } else if (ch === '(') {
      parens++;
    } else if (ch === ')') {
      parens--;
    }
    buffer += ch;
  }
  return found;
}

/** The selectors of the style rule a declaration sits in. */
const selectorsOf = (declaration: Declaration): string[] =>
  (declaration.context.split(' / ').at(-1) ?? '').split(',').map((selector) => selector.trim());

/** The custom properties a block declares. */
const tokens = (all: Declaration[], block: string): Record<string, string> =>
  Object.fromEntries(all.filter((d) => d.context === block && d.property.startsWith('--')).map((d) => [d.property, d.value]));

const rgb = (hex: string): number[] => {
  expect(hex).toMatch(/^#[0-9a-f]{6}$/i);
  return [1, 3, 5].map((at) => Number.parseInt(hex.slice(at, at + 2), 16));
};

/** WCAG relative luminance, and the contrast ratio of two colours. */
function luminance([r, g, b]: number[]): number {
  const channel = (v: number): number => {
    v /= 255;
    return v <= 0.04045 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
  };
  return 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
}

function contrast(a: string, b: string): number {
  const [high, low] = [luminance(rgb(a)), luminance(rgb(b))].sort((x, z) => z - x);
  return (high + 0.05) / (low + 0.05);
}

/** The parts the connect screen is made of: its top bar and its card. */
const CONNECT_SCREEN =
  /^(#rd-root|#rd-toolbar|#rd-overlay|\.rd-tb-|\.rd-peer|\.rd-status-dot|\.rd-island-sep|\.rd-avatar|\.rd-card|\.rd-brand|\.rd-logo|\.rd-wordmark|\.rd-tagline|\.rd-divider|\.rd-help|\.rd-target|\.rd-field|\.rd-connect-row|\.rd-input|\.rd-go|\.rd-save|\.rd-msg|\.rd-overlay-|\.rd-spinner)/;

/** What paints: a text colour, a fill, a line. */
const PAINTS = /^(?:color|background|background-color|background-image|border|border-color|border-top|border-bottom|border-top-color|border-bottom-color|outline|outline-color|box-shadow|text-shadow|fill|stroke|caret-color)$/;

/** A colour written out: a hex value, rgb() or rgba(), or one of the two keywords. */
const COLOUR = /#[0-9a-f]{3,8}\b|rgba?\([\d\s,.]+\)|\b(?:black|white)\b/gi;

/** [red, green, blue, alpha] of a colour the stylesheet writes out. */
function written(text: string): number[] {
  const value = text.toLowerCase();
  if (value === 'black') return [0, 0, 0, 1];
  if (value === 'white') return [255, 255, 255, 1];
  const hex = /^#([0-9a-f]+)$/.exec(value);
  if (hex) {
    expect(value, 'a colour the tests know how to read').toMatch(/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/);
    const digits = hex[1]!.length === 3 ? [...hex[1]!].map((c) => c + c).join('') : hex[1]!;
    return [0, 2, 4].map((at) => Number.parseInt(digits.slice(at, at + 2), 16)).concat(1);
  }
  const functional = /^rgba?\(\s*([\d.]+)\s*,\s*([\d.]+)\s*,\s*([\d.]+)(?:\s*,\s*([\d.]+))?\s*\)$/.exec(value);
  expect(functional, `a colour the tests know how to read: ${text}`).not.toBeNull();
  return [Number(functional![1]), Number(functional![2]), Number(functional![3]), Number(functional![4] ?? 1)];
}

describe('connect screen stylesheet', () => {
  const css = readFileSync(new URL('./app.css', import.meta.url), 'utf8');
  const all = declarations(css);
  const dark = tokens(all, ':root');
  const light = tokens(all, "[data-bs-theme='light']");
  const LIGHT = "[data-bs-theme='light']";

  it('is dark by default, and light only where the console sets its attribute', () => {
    // The palette the page starts from is the dark one, and it is dark.
    for (const surface of ['--rd-bg', '--rd-surface', '--rd-surface-2', '--rd-surface-3', '--rd-border']) {
      expect(luminance(rgb(dark[surface]!)), surface).toBeLessThan(0.1);
      expect(luminance(rgb(light[surface]!)), `light ${surface}`).toBeGreaterThan(0.5);
    }
    // Nothing the connect screen paints is a light colour of its own: it is a
    // token (dark, above), a dark or a translucent value, or under the light key.
    const pale = all
      .filter((d) => selectorsOf(d).every((selector) => CONNECT_SCREEN.test(selector)) && PAINTS.test(d.property))
      .flatMap((d) =>
        (d.value.match(COLOUR) ?? [])
          .map((colour) => written(colour))
          .filter((colour) => colour[3] >= 0.999 && luminance(colour) > 0.5)
          .map(() => `${d.context} { ${d.property}: ${d.value}; }`),
      )
      .filter((rule) => !rule.startsWith(LIGHT));
    expect(pale).toEqual([]);
  });

  it('gives the light theme the white top bar the console has', () => {
    const bar = all.find((d) => d.context === `${LIGHT} #rd-toolbar` && d.property === 'background');
    expect(bar?.value).toBe('var(--rd-surface)');
  });

  it('keeps its secondary text and its placeholders readable in both themes', () => {
    for (const [name, palette] of [['dark', dark], ['light', light]] as const) {
      // The grey of a field and of the page, and the surface of the top bar.
      expect(contrast(palette['--rd-muted']!, palette['--rd-bg']!), `${name}: muted ink on the page and in a field`).toBeGreaterThanOrEqual(4.5);
      expect(contrast(palette['--rd-muted']!, palette['--rd-surface']!), `${name}: muted ink on the top bar`).toBeGreaterThanOrEqual(4.5);
      expect(contrast(palette['--rd-fg']!, palette['--rd-bg']!), `${name}: ink on the page`).toBeGreaterThanOrEqual(4.5);
      expect(contrast(palette['--rd-accent']!, palette['--rd-surface']!), `${name}: the accent word on the top bar`).toBeGreaterThanOrEqual(4.5);
    }

    // A placeholder is the hint of an empty field: the whole of the muted ink, as the console's rule has it.
    const placeholder = all.filter((d) => d.context === '.rd-input input::placeholder');
    expect(placeholder.map((d) => `${d.property}: ${d.value}`)).toEqual(['color: var(--rd-muted)', 'opacity: 1']);
  });

  it('sets no text under 12 px', () => {
    const text = [
      '.rd-tb-name', '.rd-tb-sub', '.rd-peer', '.rd-peer-sub', '.rd-wordmark', '.rd-tagline', '.rd-help',
      '.rd-target-cap', '.rd-target-id', '.rd-field-cap', '.rd-input input', '.rd-save',
    ];
    const sizes = all.filter((d) => d.property === 'font-size' && selectorsOf(d).some((selector) => text.includes(selector)));
    for (const selector of text) expect(sizes.some((d) => selectorsOf(d).includes(selector)), `${selector} has a size`).toBe(true);
    for (const size of sizes) {
      expect(Number.parseFloat(size.value), `${size.context} { font-size: ${size.value} }`).toBeGreaterThanOrEqual(12);
    }
  });

  it('sets the product name in the face and at the weight of the console lock-up, and nowhere else', () => {
    const consoleTokens = declarations(readFileSync(new URL('../../../public/assets/css/mytel-tokens.css', import.meta.url), 'utf8'));
    const token = (name: string): string | undefined => consoleTokens.find((d) => d.context === ':root' && d.property === name)?.value;
    // Quotes and spacing are the stylesheet's to choose; the faces and their order are not.
    const squash = (text: string): string => text.replace(/["'\s]/g, '').toLowerCase();

    const mark = all.filter(
      (d) => (d.property === 'font-family' || d.property === 'font-weight') && selectorsOf(d).some((selector) => selector === '.rd-wordmark' || selector === '.rd-tb-name'),
    );
    expect(mark.map((d) => `${d.context} { ${d.property}: ${d.value}; }`)).toEqual([
      ".rd-wordmark, .rd-tb-name { font-family: 'Estedad', 'Vazirmatn', Tahoma, 'Segoe UI', sans-serif; }",
      '.rd-wordmark, .rd-tb-name { font-weight: 700; }',
    ]);
    expect(squash(mark[0]!.value)).toBe(squash(token('--mytel-font-head')!));
    expect(mark[1]!.value).toBe(token('--mytel-weight-bold'));
    // The page loads the sheet that declares the face ahead of the client's.
    const page = readFileSync(new URL('../../../resources/views/webclient.blade.php', import.meta.url), 'utf8');
    expect(page.indexOf('assets/css/mytel-fonts.css')).toBeLessThan(page.indexOf('/rdclient/app.css'));
  });

  it('keeps the three parts of the top bar in their columns when the island is absent', () => {
    const column = (selector: string): string | undefined => all.find((d) => d.context === selector && d.property === 'grid-column')?.value;
    expect(column('.rd-tb-brand')).toBe('1');
    expect(column('.rd-tb-island')).toBe('2');
    expect(column('.rd-tb-user')).toBe('3');
    expect(all.find((d) => d.context === '#rd-root [hidden]' && d.property === 'display')?.value).toBe('none !important');
  });
});

describe('top bar source', () => {
  it('shows the island where a device comes from, and says the state of a device the page was opened for', () => {
    const source = visible('app.ts');

    expect(source).toContain('<div class="rd-tb-island" id="rd-tb-island" hidden>');
    // Three places name a device: the page opened for one, a share link, Connect pressed for a typed ID.
    expect(source.match(/this\.showPeerChip\(/g)).toHaveLength(3);
    expect(source).toContain('this.showPeerChip(this.fixedPeerId);');
    expect(source).toContain('this.showPeerChip(share.deviceName || share.label);');
    expect(source).toContain('this.showPeerChip(shown);');
    expect(source).toContain("this.el.peerSub.textContent = tl('not_connected');");
    // No path writes the chip without showing the island with it.
    expect(source).not.toMatch(/peerLabel\.textContent = (?:this\.fixedPeerId|shown|share\.)/);
    // The chip starts empty: a dash in it reads as the line of a window control.
    expect(source).not.toContain('id="rd-peer-label">—<');
  });
});

describe('connect card catalog', () => {
  it('has the name of the password field and one name for the page in the English fallback', () => {
    const english: Record<string, string> = JSON.parse(readFileSync(new URL('../i18n-en.json', import.meta.url), 'utf8'));

    expect(english.password).toBe('Password');
    // The menu and the tab title of the console say "Web Client" (common.web_client).
    expect(english.overlay_title).toBe('Web Client');
    expect(tl('password')).toBe('Password');
  });
});

// The product name comes from the console (window.__RD__.productName). Nothing in
// the browser client may hard-code a product name, the one of the upstream
// project least of all: the first guard looked for a single word, and a name
// split over two tags walked past it and stayed in the top bar (DEF-020).
import { createHash } from 'node:crypto';
import { readdirSync, readFileSync } from 'node:fs';
import { join, relative } from 'node:path';
import { fileURLToPath } from 'node:url';
import { describe, expect, it } from 'vitest';
import { productNameOf, wordmarkOf, type RdGlobalConfig } from './common';

const base: RdGlobalConfig = { serverKeyB64: '', wsIdUrl: '', wsRelayUrl: '', myId: '', myName: '' };

/** webclient/src/, to name a file of the scan by its path from there. */
const src = fileURLToPath(new URL('../', import.meta.url));

const source = (file: string) =>
  readFileSync(/^[a-z]+:/i.test(file) ? file : new URL(file, import.meta.url), 'utf8');

/**
 * The file without its comment lines: what is left is what a reader can meet.
 * A line may carry a "brand-ignore: reason" comment when the name is not
 * shown (a storage key), the way the direction rules take an "rtl-ignore".
 */
const visible = (file: string) =>
  source(file)
    .split('\n')
    .filter((line) => !/^\s*(\/\/|\*|\/\*)/.test(line) && !/\bbrand-ignore: \S/.test(line))
    .join('\n');

/** Every TypeScript file under a folder, tests excepted. */
const sourcesUnder = (folder: string): string[] =>
  readdirSync(folder, { withFileTypes: true }).flatMap((entry) => {
    const path = join(folder, entry.name);
    if (entry.isDirectory()) return sourcesUnder(path);
    return /\.ts$/.test(entry.name) && !/\.test\.ts$/.test(entry.name) ? [path] : [];
  });

const sha256 = (file: string) =>
  createHash('sha256').update(readFileSync(new URL(file, import.meta.url))).digest('hex');

describe('product name', () => {
  it('uses the name injected by the console', () => {
    expect(productNameOf({ ...base, productName: 'Example Remote' })).toBe('Example Remote');
    expect(productNameOf({ ...base, productName: '  Example Remote  ' })).toBe('Example Remote');
  });

  it('falls back to a neutral name', () => {
    expect(productNameOf(base)).toBe('Remote Desktop');
    expect(productNameOf({ ...base, productName: '   ' })).toBe('Remote Desktop');
    expect(productNameOf(undefined)).toBe('Remote Desktop');
  });

  it('keeps the upstream name out of what the client can show', () => {
    const sources = sourcesUnder(src);
    // One half of a name written over two tags reads as nothing in a bundle,
    // so the scan takes every source, in any spelling, comments aside.
    expect(sources.length).toBeGreaterThan(40);
    for (const file of sources) expect(visible(file), relative(src, file)).not.toMatch(/corten/i);
    expect(source('app.ts')).not.toContain('rustdesk_remote_console');
    // The exceptions are the storage keys of the imported client, and only those:
    // a name shown to a reader, or a new key, fails here until it is dealt with.
    const marked = sources.flatMap((file) => source(file).split('\n').filter((line) => /\bbrand-ignore: \S/.test(line)));
    expect(marked.map((line) => line.replace(/\s*\/\/ brand-ignore: .*$/, '').trim())).toEqual([
      "const HOME_SCREEN_HINT_KEY = 'cortendesk.rdhomescreenhint.v1';",
      "const SAVED_PW_PREFIX = 'cortendesk.rdpw.';",
      "export const PREFS_KEY = 'cortendesk.rdprefs.v1';",
    ]);
    expect(source('../i18n-en.json')).not.toContain('RustDesk Remote Console');
    expect(source('../media/session-recorder.ts')).not.toContain('cortendesk-session');
  });

  it('shows the mark of the product, not the one of the upstream project', () => {
    // branding/tools/build.py writes this raster to the path that the top bar,
    // the connect card and the share page load; the two files are one.
    // Paths from this file: webclient/src/ui -> webclient -> the console -> upstream -> the repository.
    expect(sha256('../../../public/rdclient/logo.png')).toBe(sha256('../../../../../branding/png/icon-256.png'));
    for (const file of ['app.ts', 'connect-card.ts', '../../../resources/views/share.blade.php']) {
      expect(source(file), file).toContain('src="/rdclient/logo.png"');
    }
  });
});

describe('wordmark', () => {
  it('gives the first word the ink and the rest the accent', () => {
    expect(wordmarkOf('MyTel Remote')).toBe('MyTel <span>Remote</span>');
    expect(wordmarkOf('  Example   Support  Desk ')).toBe('Example <span>Support Desk</span>');
    expect(wordmarkOf('Desk')).toBe('Desk');
    expect(wordmarkOf('   ')).toBe('');
  });

  it('escapes a name the way any text is escaped', () => {
    expect(wordmarkOf('A <b>B</b> & "C"')).toBe('A <span>&lt;b&gt;B&lt;/b&gt; &amp; &quot;C&quot;</span>');
    expect(wordmarkOf('<script>')).toBe('&lt;script&gt;');
  });

  it('is what the top bar and the connect card print', () => {
    expect(visible('app.ts')).toContain('<span class="rd-tb-name">${wordmarkOf(productNameOf(this.cfg))}</span>');
    expect(visible('connect-card.ts')).toContain('<span class="rd-wordmark">${wordmarkOf(product)}</span>');
  });
});

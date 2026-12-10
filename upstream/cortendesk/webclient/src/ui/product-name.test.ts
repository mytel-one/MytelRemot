// The product name comes from the console (window.__RD__.productName). Nothing in
// the browser client may hard-code a product name.
import { readFileSync } from 'node:fs';
import { describe, expect, it } from 'vitest';
import { productNameOf, type RdGlobalConfig } from './common';

const base: RdGlobalConfig = { serverKeyB64: '', wsIdUrl: '', wsRelayUrl: '', myId: '', myName: '' };

const source = (file: string) => readFileSync(new URL(file, import.meta.url), 'utf8');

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

  it('keeps the upstream wordmark out of the visible client', () => {
    for (const file of ['./connect-card.ts', './app.ts', './terminal-app.ts', './common.ts']) {
      const visible = source(file)
        .split('\n')
        .filter((line) => !/^\s*(\/\/|\*|\/\*)/.test(line))
        .join('\n');
            expect(visible, file).not.toContain('CortenDesk');
    }
    expect(source('../media/session-recorder.ts')).not.toContain('cortendesk-session');
  });
});

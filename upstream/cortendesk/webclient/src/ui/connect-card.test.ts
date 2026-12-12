// @vitest-environment happy-dom
//
// The connect card and the top bar of the browser client, as a page renders
// them. Two design reviews read this screen (design audit 2026-12-12: E-15,
// M3-17, M3-25): a field is named by a caption of its own, and the top bar
// carries no empty pill before a device is chosen. The stylesheet and the
// source are read in connect-screen.test.ts, which runs outside the DOM.

import { afterEach, describe, expect, it } from 'vitest';
import { setCatalog } from '../i18n';
import { RdApp } from './app';
import { renderConnectCard, showTwoFactor } from './connect-card';

afterEach(() => setCatalog(undefined));

/** A catalog that shows which key each text came from: "=device_id" and so on. */
const marked = new Proxy<Record<string, string>>({}, { get: (_, key: string) => `=${key}` });

describe('connect card', () => {
  const render = () => {
    setCatalog(marked);
    const overlay = document.createElement('div');
    document.body.replaceChildren(overlay);
    return { overlay, els: renderConnectCard(overlay, { tagline: 'Web Client v1.24.0' }) };
  };

  it('names both fields with a visible caption that is bound to its input', () => {
    const { overlay, els } = render();
    const idCaption = els.fieldId.querySelector('label');
    const passwordCaption = els.passwordRow.querySelector('label');

    expect(idCaption?.textContent).toBe('=device_id');
    expect(idCaption?.getAttribute('for')).toBe(els.peerIdInput.id);
    expect(passwordCaption?.textContent).toBe('=password');
    expect(passwordCaption?.getAttribute('for')).toBe(els.passwordInput.id);
    // Both wear the one style of a caption, so they read as the same kind of text.
    expect(idCaption?.className).toBe('rd-field-cap');
    expect(passwordCaption?.className).toBe('rd-field-cap');
    expect(overlay.querySelectorAll('.rd-field-cap')).toHaveLength(2);
  });

  it('keeps the placeholders as hints, never as the only name of a field', () => {
    const { els } = render();

    expect(els.peerIdInput.placeholder).toBe('=enter_device_id');
    expect(els.passwordInput.placeholder).toBe('=enter_password');
  });

  it('carries the caption of the password with its row when a code is asked for', () => {
    const { els } = render();

    expect(els.passwordRow.contains(els.passwordInput)).toBe(true);
    expect(els.passwordRow.contains(els.connectBtn)).toBe(true);
    showTwoFactor(els, true, false);
    expect(els.passwordRow.hidden).toBe(true);
    showTwoFactor(els, false, false);
    expect(els.passwordRow.hidden).toBe(false);
  });
});

describe('top bar', () => {
  const render = (): any => {
    const app = Object.create(RdApp.prototype) as any;
    const toolbar = document.createElement('div');
    document.body.replaceChildren(toolbar);
    app.cfg = {
      serverKeyB64: '',
      wsIdUrl: '',
      wsRelayUrl: '',
      myId: 'web-1',
      myName: 'Demo Administrator',
      productName: 'Example Remote',
    };
    app.el = { toolbar };
    app.renderTopBar();
    return app;
  };

  it('carries no island until a device is chosen', () => {
    const app = render();
    const island = app.el.toolbar.querySelector('#rd-tb-island');

    expect(app.el.island).toBe(island);
    expect(island.hidden).toBe(true);
    // The chip starts empty: a dash in it reads as the line of a window control.
    expect(app.el.peerLabel.textContent).toBe('');
  });

  it('names the device in the island as soon as one is chosen', () => {
    const app = render();

    app.showPeerChip('123456789');

    expect(app.el.island.hidden).toBe(false);
    expect(app.el.peerLabel.textContent).toBe('123456789');
  });
});

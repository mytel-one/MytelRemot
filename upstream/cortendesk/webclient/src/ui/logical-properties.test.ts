import { readFileSync } from 'node:fs';
import { describe, expect, it, vi } from 'vitest';
import { DIRECTIONAL_ICONS, ICONS, iconHtml, type IconName } from './common';

/**
 * DEF-006: the client chrome follows the document direction. The console page
 * prints dir="rtl" for a Persian session, so flex rows, grid columns and tables
 * mirror by themselves. A rule that positions something with a physical left or
 * right does not, and leaves the chrome half-mirrored.
 *
 * The rule: no physical directional declaration in the client stylesheets,
 * unless its line carries an inline "rtl-ignore: reason" comment (the marker
 * the rtl-design detector honours too). A marker without a reason, or on a
 * line that needs none, fails as well, so the exceptions cannot rot.
 */

const STYLESHETS = ['app.css', 'file-panel.css'] as const;

type Declaration = {
  /** The style rule's selector, preceded by the at-rules it sits in. */
  context: string;
  property: string;
  value: string;
  /** One-based line the declaration starts on. */
  line: number;
};

/** Comments become spaces; every line break stays, so lines keep their numbers. */
function blankComments(css: string): string {
  return css.replace(/\/\*[\s\S]*?\*\//g, (comment) => comment.replace(/[^\n]/g, ' '));
}

/** Every declaration of a stylesheet, in order, with the line it starts on. */
function declarations(css: string): Declaration[] {
  const blanked = blankComments(css);
  const found: Declaration[] = [];
  const frames: { prelude: string; styleRule: boolean }[] = [];
  let buffer = '';
  let bufferLine = 1;
  let line = 1;
  let quote = '';
  let parens = 0;

  const flush = (): void => {
    const text = buffer.trim();
    const colon = text.indexOf(':');
    if (frames.at(-1)?.styleRule && colon > 0) {
      const context = frames.map((frame) => frame.prelude.replace(/\s+/g, ' ')).join(' / ');
      found.push({
        context,
        property: text.slice(0, colon).trim().toLowerCase(),
        value: text.slice(colon + 1).trim(),
        line: bufferLine,
      });
    }
    buffer = '';
  };

  for (const ch of blanked) {
    if (ch === '\n') line++;
    if (quote) {
      if (ch === quote || ch === '\n') quote = '';
    } else if (ch === '"' || ch === "'") {
      quote = ch;
    } else if (ch === '{') {
      const prelude = buffer.trim().replace(/\s+/g, ' ');
      frames.push({ prelude, styleRule: !prelude.startsWith('@') });
      buffer = '';
      continue;
    } else if (ch === '}') {
      flush();
      frames.pop();
      continue;
    } else if (ch === ';' && parens === 0) {
      flush();
      continue;
    } else {
      if (buffer.trim() === '') bufferLine = line;
      if (ch === '(') parens++;
      if (ch === ')') parens--;
    }
    buffer += ch;
  }
  return found;
}

/** Parts of a value at its top level: functions and quoted strings stay whole. */
function parts(value: string): string[] {
  const out: string[] = [];
  let depth = 0;
  let quote = '';
  let current = '';
  for (const ch of value) {
    if (quote) {
      current += ch;
      if (ch === quote) quote = '';
    } else if (ch === '"' || ch === "'") {
      quote = ch;
      current += ch;
    } else if (ch === '(') {
      depth++;
      current += ch;
    } else if (ch === ')') {
      depth--;
      current += ch;
    } else if (/\s/.test(ch) && depth === 0) {
      if (current) out.push(current);
      current = '';
    } else {
      current += ch;
    }
  }
  if (current) out.push(current);
  return out;
}

const PHYSICAL_PROPERTY =
  /^(?:left|right|(?:margin|padding|scroll-margin|scroll-padding)-(?:left|right)|border-(?:left|right)(?:-(?:width|style|color))?|border-(?:top|bottom)-(?:left|right)-radius)$/;

/** Shorthands that take top, right, bottom and left. */
const FOUR_SIDED = new Set([
  'margin',
  'padding',
  'inset',
  'border-width',
  'border-style',
  'border-color',
  'scroll-margin',
  'scroll-padding',
]);

const isZero = (part: string): boolean => /^0[a-z%]*$/.test(part);

/**
 * Whether a radius shorthand (one side of a "/") is its own mirror image: the
 * two start corners equal the two end ones. Corners run top left clockwise.
 */
function symmetricCorners(group: string): boolean {
  const p = parts(group);
  if (p.length === 0 || p.length > 4) return true;
  const corners = p.length === 1 ? [p[0], p[0], p[0], p[0]]
    : p.length === 2 ? [p[0], p[1], p[0], p[1]]
    : p.length === 3 ? [p[0], p[1], p[2], p[1]]
    : p;
  const [topLeft, topRight, bottomRight, bottomLeft] = corners.map((corner) => corner ?? '');
  return topLeft === topRight && bottomLeft === bottomRight;
}

/** Every function call of a value: its name and its argument text. */
function calls(value: string): [string, string][] {
  const out: [string, string][] = [];
  for (const match of value.matchAll(/([a-z-]+)\(/g)) {
    let depth = 1;
    let end = match.index! + match[0].length;
    for (; end < value.length && depth > 0; end++) {
      if (value[end] === '(') depth++;
      if (value[end] === ')') depth--;
    }
    out.push([match[1]!, value.slice(match.index! + match[0].length, end - 1)]);
  }
  return out;
}

/** Whether a transform moves, flips or slants along the horizontal axis. */
function horizontalTransform(value: string): boolean {
  let horizontal = false;
  for (const [name, args] of calls(value)) {
    const first = (args.split(',')[0] ?? '').trim();
    const second = (args.split(',')[1] ?? '').trim();
    if ((name === 'translatex' || name === 'translate') && !isZero(first)) horizontal = true;
    if (name === 'scalex' && first !== '1') horizontal = true;
    if (name === 'scale' && first.replace('-', '') !== second.replace('-', '')) horizontal = true;
    if (name === 'skewx') horizontal = true;
  }
  return horizontal;
}

/** Whether a declaration positions or points something with a physical left or right. */
function isPhysical({ context, property, value }: Declaration): boolean {
  const v = value.replace(/\s*!important\s*$/, '').toLowerCase();
  // A rule scoped to a direction ([dir='rtl'], :dir(rtl)) handles it by hand,
  // as the rtl-design detector assumes too.
  if (/\[dir(?:[~|^$*]?=)?|:dir\(/.test(context)) return false;
  if (PHYSICAL_PROPERTY.test(property)) return true;
  if (FOUR_SIDED.has(property)) {
    const p = parts(v);
    return p.length === 4 && p[1] !== p[3];
  }
  if (property === 'border-radius') return v.split('/').some((group) => !symmetricCorners(group));
  if (property === 'transform') return horizontalTransform(v);
  if (property === 'translate') return !isZero(parts(v)[0] ?? '0');
  if (property === 'scale') {
    const p = parts(v);
    return p.length === 2 && p[0]!.replace('-', '') !== p[1]!.replace('-', '');
  }
  switch (property) {
    case 'text-align':
    case 'float':
    case 'clear':
      return v === 'left' || v === 'right';
    // A direction island (a path field) or a direction switch: deliberate, so declared.
    case 'direction':
      return v === 'ltr' || v === 'rtl';
    case 'transform-origin':
    case 'perspective-origin':
      return /(^|\s)(left|right)\b/.test(v);
    case 'cursor':
      return /\b[ns]?[we]-resize\b/.test(v);
    default:
      return false;
  }
}

/** A tracking value other than zero: it widens the gaps between letters. */
const isTracked = (declaration: Declaration): boolean =>
  declaration.property === 'letter-spacing' && declaration.value !== 'normal' && !isZero(declaration.value);

/** Inline marker of a physical declaration that must stay physical. */
const MARKER = /\/\*\s*rtl-ignore(?::\s*([^*]*?))?\s*\*\//g;

/** A reason is a sentence, not a marker for the marker's sake. */
const isReason = (reason: string): boolean => reason.trim().split(/\s+/).filter(Boolean).length >= 2;

const read = (file: string): string => readFileSync(new URL(`./${file}`, import.meta.url), 'utf8');

/** Specificity of one complex selector: ids, then classes, then elements, as CSS ranks them. */
function specificity(selector: string): [number, number, number] {
  const pseudoElements = selector.match(/::[\w-]+/g) ?? [];
  const simple = selector.replace(/::[\w-]+/g, ' ');
  const ids = simple.match(/#[\w-]+/g) ?? [];
  const classes = simple.match(/\.[\w-]+|\[[^\]]*\]|:[\w-]+(?:\([^)]*\))?/g) ?? [];
  const bare = simple.replace(/\.[\w-]+|\[[^\]]*\]|:[\w-]+(?:\([^)]*\))?/g, ' ');
  const elements = bare.match(/(^|[\s>+~])[a-zA-Z][\w-]*/g) ?? [];
  return [ids.length, classes.length, elements.length + pseudoElements.length];
}

const outranks = (a: number[], b: number[]): boolean =>
  a[0] !== b[0] ? a[0]! > b[0]! : a[1] !== b[1] ? a[1]! > b[1]! : a[2]! > b[2]!;

/** The logical twin of the common physical declarations: by property, then by keyword. */
const LOGICAL: Record<string, Record<string, string>> = {
  left: { '': 'inset-inline-start' },
  right: { '': 'inset-inline-end' },
  'margin-left': { '': 'margin-inline-start' },
  'margin-right': { '': 'margin-inline-end' },
  'padding-left': { '': 'padding-inline-start' },
  'padding-right': { '': 'padding-inline-end' },
  'border-left': { '': 'border-inline-start' },
  'border-right': { '': 'border-inline-end' },
  'text-align': { left: 'text-align: start', right: 'text-align: end' },
};

/** The property (or property and keyword) to write instead, when the table knows it. */
function logicalTwin(property: string, value: string): string | undefined {
  const table = LOGICAL[property];
  return table ? (table[value.split(/\s+/)[0] ?? ''] ?? table['']) : undefined;
}

/** What to do with a physical declaration that carries no justified marker. */
function complaint(file: string, declaration: Declaration): string {
  const shown = `${file}:${declaration.line} ${declaration.context} { ${declaration.property}: ${declaration.value}; }`;
  const keep = 'or, if it is anchored to the screen or to an edge of the device, end the line with /* rtl-ignore: why */';
  const logical = logicalTwin(declaration.property, declaration.value);
  return logical ? `${shown}: write "${logical}" instead, ${keep}` : `${shown}: write it with logical properties, ${keep}`;
}

for (const file of STYLESHETS) {
  describe(file, () => {
    const source = read(file);
    const lines = source.split('\n');
    const all = declarations(source);
    const physical = all.filter(isPhysical);
    const ruleOf = (declaration: Declaration): string => declaration.context.split(' / ').at(-1)!;

    // Latin tracking is harmless to Latin text and opens the joins of Persian
    // letters; Latin leading (1.5) is cramped for Persian. The rtl-design
    // detector reports every such line, so the ones a direction rule takes
    // care of carry the marker too. That is legitimate only where such a rule
    // overrides the same property of the same selector.
    const inRtl = (declaration: Declaration): boolean =>
      all.some(
        (other) =>
          other.property === declaration.property &&
          other.context.startsWith("[dir='rtl']") &&
          ruleOf(other)
            .split(',')
            .map((selector) => selector.trim().replace(/^\[dir='rtl'\]\s*/, ''))
            .includes(ruleOf(declaration)),
      );
    const reasonsOn = (line: number): string[] =>
      [...(lines[line - 1] ?? '').matchAll(MARKER)].map((match) => match[1] ?? '');

    it('positions the chrome with logical properties, or carries a justified rtl-ignore', () => {
      const unmarked = physical.filter((declaration) => !reasonsOn(declaration.line).some(isReason));
      expect(unmarked.map((declaration) => complaint(file, declaration))).toEqual([]);
    });

    it('drops Latin tracking in a right-to-left session wherever it sets some', () => {
      const tracked = all.filter(isTracked);
      expect(tracked.length).toBeGreaterThan(0);
      expect(tracked.filter((declaration) => !inRtl(declaration)).map(ruleOf)).toEqual([]);
    });

    it('carries no stale or reason-less rtl-ignore', () => {
      // A marker justifies a physical declaration, or a value a direction rule overrides.
      const justifiableOn = (line: number): number =>
        all.filter((declaration) => declaration.line === line && (isPhysical(declaration) || inRtl(declaration))).length;
      const stale = lines.flatMap((text, index) => {
        const reasons = reasonsOn(index + 1);
        return reasons.length > justifiableOn(index + 1) || reasons.some((reason) => !isReason(reason))
          ? [`${file}:${index + 1} ${text.trim()}`]
          : [];
      });
      expect(stale).toEqual([]);
    });
  });
}

describe('side panel and edge strip', () => {
  const rules = declarations(read('app.css'));

  it('dock at the inline end, and the panel parks past that end in both directions', () => {
    const of = (selector: string, property: string): string[] =>
      rules.filter((d) => d.context === selector && d.property === property).map((d) => d.value);

    expect(of('#rd-side', 'inset-inline-end')).toEqual(['10px']);
    expect(of('#rd-side', 'transform')).toEqual(['translateX(calc(100% + 20px))']);
    expect(of("[dir='rtl'] #rd-side:not(.rd-open)", 'transform')).toEqual(['translateX(calc(-100% - 20px))']);
    expect(of('#rd-edge', 'inset-inline-end')).toEqual(['0']);
  });
});

describe('directional icons', () => {
  const rules = declarations(read('app.css'));

  it('are the icons whose meaning follows the reading order, and they exist', () => {
    expect([...DIRECTIONAL_ICONS].sort()).toEqual(['send', 'sendLeft', 'sendRight']);
    for (const name of DIRECTIONAL_ICONS) expect(ICONS[name]).toBeDefined();
  });

  it('carry the class the stylesheet flips, on every other icon they do not', () => {
    for (const name of Object.keys(ICONS) as IconName[]) {
      expect(iconHtml(name).includes('rd-dir-icon'), name).toBe(DIRECTIONAL_ICONS.has(name));
    }
  });

  it('carry it in the icon-font branch too', async () => {
    vi.resetModules();
    vi.stubGlobal('document', { fonts: { check: () => true } });
    try {
      const fresh = await import('./common');
      for (const name of Object.keys(fresh.ICONS) as IconName[]) {
        const html = fresh.iconHtml(name);
        expect(html.startsWith('<i class="'), name).toBe(fresh.ICONS[name]!.ri !== '');
        expect(html.includes('rd-dir-icon'), name).toBe(fresh.DIRECTIONAL_ICONS.has(name));
      }
    } finally {
      vi.unstubAllGlobals();
      vi.resetModules();
    }
  });

  it('are flipped in a right-to-left session', () => {
    const flip = rules.find((d) => d.context === "[dir='rtl'] .rd-dir-icon" && d.property === 'transform');
    expect(flip?.value).toBe('scaleX(-1)');
  });

  it('keep the quarter turn of the stacked transfer arrows in that session', () => {
    // The file panel lives inside the Files pane, where the remote device is
    // below, not beside: Send points down and Receive up in every language.
    const turn = rules.find((d) => d.property === 'transform' && d.value === 'rotate(90deg)');
    expect(turn?.context).toContain('.rd-pane .rd-ft-mid .rd-ft-go');
    const flip = specificity("[dir='rtl'] .rd-dir-icon");
    for (const selector of turn!.context.split(',')) {
      expect(outranks(specificity(selector.trim()), flip)).toBe(true);
    }
  });
});

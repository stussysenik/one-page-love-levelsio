// Constraint system — the frontend-lock.
// Ported from lib/types.php (COLOR/TYPE/SPACING tokens) and openspec
// constraint-system spec. Input, not output: the caller brings a system, the
// engine locks to it.

/** @typedef {Object} TokenSet @property {string[]} values @property {Record<string,string>} [semantic] */
/** @typedef {Object} TypeScale @property {{heading:string, body:string, mono:string}} families @property {Record<string,string>} sizes @property {Record<string,number>} weights */
/** @typedef {Object} SpacingScale @property {number} base @property {number[]} units */
/** @typedef {Object} ComponentPatterns @property {string} btnClass @property {string} sectionClass @property {string[]} ctaText */
/** @typedef {Object} ConstraintSystem @property {string} name @property {TokenSet} colors @property {TypeScale} type @property {SpacingScale} spacing @property {ComponentPatterns} components @property {number[]} breakpoints */

const HEX_RE = /^#[0-9a-fA-F]{3,8}$/;

/** @param {unknown} v @returns {v is string} */
const isStr = (v) => typeof v === 'string' && v.length > 0;

/**
 * Preflight a constraint. Returns legible errors (never silent coercion).
 * A bad lock is worse than no lock, so callers should gate on a clean return.
 * @param {ConstraintSystem} sys
 * @returns {string[]} error messages (empty = valid)
 */
export function validateConstraint(sys) {
  const errs = [];
  if (!sys || typeof sys !== 'object') return ['constraint must be an object'];
  if (!isStr(sys.name)) errs.push('name: must be a non-empty string');

  const c = sys.colors;
  if (!c || !Array.isArray(c.values) || c.values.length === 0) {
    errs.push('colors.values: must be a non-empty array');
  } else {
    c.values.forEach((h, i) => {
      if (!HEX_RE.test(h)) errs.push(`colors.values[${i}]: "${h}" is not valid hex`);
    });
  }

  if (!Array.isArray(sys.breakpoints) || sys.breakpoints.length === 0) {
    errs.push('breakpoints: must be a non-empty array');
  } else {
    sys.breakpoints.forEach((b, i) => {
      if (!(b > 0)) errs.push(`breakpoints[${i}]: must be > 0`);
    });
    for (let i = 1; i < sys.breakpoints.length; i++) {
      if (sys.breakpoints[i] <= sys.breakpoints[i - 1]) {
        errs.push(`breakpoints: must be ascending (breakpoints[${i}] <= breakpoints[${i - 1}])`);
      }
    }
  }

  const f = sys.type?.families;
  if (!f || !isStr(f.heading) || !isStr(f.body) || !isStr(f.mono)) {
    errs.push('type.families: needs non-empty heading, body, mono strings');
  }

  return errs;
}

// The Valoric lock — ported globals.css / golem-prompt tokens (hex form, since
// G1 measures hex literals in generated HTML).
export const valoricConstraint = {
  name: 'Valoric',
  colors: {
    values: [
      '#0E0E10', '#17171C', '#1F1F26', '#2C2C35', '#3A3A45',
      '#EDEDF0', '#9A9AA6', '#63636E', '#5C7CFF', '#7192FF',
      '#4665E0', '#FF5C5C',
    ],
    semantic: {
      bg: '#0E0E10', surface: '#17171C', surface2: '#1F1F26',
      border: '#2C2C35', borderStrong: '#3A3A45', text: '#EDEDF0',
      textDim: '#9A9AA6', textFaint: '#63636E', accent: '#5C7CFF',
      accentHover: '#7192FF', accentPressed: '#4665E0', danger: '#FF5C5C',
    },
  },
  type: {
    families: { heading: 'Manrope, system-ui, sans-serif', body: 'Manrope, system-ui, sans-serif', mono: 'DM Mono, ui-monospace, monospace' },
    sizes: { display: '28px', title: '20px', heading: '15px', body: '13px', label: '12px', caption: '11px' },
    weights: { normal: 400, medium: 500, bold: 700 },
  },
  spacing: { base: 4, units: [2, 4, 8, 12, 16, 24, 32, 48, 64] },
  components: { btnClass: 'valoric-btn', sectionClass: 'valoric-section', ctaText: ['get started', 'sign up', 'try', 'start', 'buy', 'subscribe', 'contact', 'download'] },
  breakpoints: [320, 768, 1440],
};

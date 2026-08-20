// Quality gates — the moat. Ported from lib/gates.php.
// Each gate returns {pass, rule?, path?, msg?}. Failures name the rule and
// the reason — the detent the user reads. Never a boolean secret.

/** @typedef {Object} GateResult @property {boolean} pass @property {string} [rule] @property {string} [path] @property {string} [msg] */

/**
 * G1 Token purity — no hex literal outside the closed set.
 * @param {string} html
 * @param {import('./constraint.js').ConstraintSystem} c
 * @returns {GateResult}
 */
export function gateTokenPurity(html, c) {
  const valid = new Set((c?.colors?.values ?? []).map((h) => h.toLowerCase()));
  const re = /#[0-9a-fA-F]{3,8}\b/g;
  let m;
  while ((m = re.exec(html)) !== null) {
    const hex = m[0];
    if (!valid.has(hex.toLowerCase())) {
      return {
        pass: false,
        rule: 'token_hex_illegal',
        path: `offset:${m.index}`,
        msg: `Illegal hex color "${hex}" found. All colors must derive from the ${c?.name ?? 'active'} token set.`,
      };
    }
  }
  return { pass: true };
}

/**
 * G2 Responsive — @media for each constraint breakpoint.
 * @param {string} html
 * @param {import('./constraint.js').ConstraintSystem} c
 * @returns {GateResult}
 */
export function gateResponsive(html, c) {
  if (!/@media/i.test(html)) {
    return {
      pass: false,
      rule: 'responsive_missing',
      path: 'document',
      msg: `No responsive breakpoints found. Must include @media queries for ${c?.breakpoints?.join(', ')}px.`,
    };
  }
  const missing = (c?.breakpoints ?? []).filter((bp) => !html.includes(`${bp}px`));
  if (missing.length) {
    return {
      pass: false,
      rule: 'responsive_missing',
      path: 'document',
      msg: `Missing @media for ${missing.join(', ')}px.`,
    };
  }
  return { pass: true };
}

/**
 * G3 Depth — minimum structural sections.
 * @param {string} html
 * @param {import('./constraint.js').ConstraintSystem} c
 * @returns {GateResult}
 */
export function gateDepth(html, c) {
  const sectionCount = (html.match(/<(section|header|footer|main|article|div\s+class="valoric-section")/gi) ?? []).length;
  if (sectionCount < 3) {
    return {
      pass: false,
      rule: 'depth_insufficient',
      path: 'document',
      msg: `Only ${sectionCount} structural sections found. Minimum 3 required for a complete landing page.`,
    };
  }
  return { pass: true };
}

const PLACEHOLDERS = ['lorem ipsum', 'todo', 'fixme', 'xxx', 'your text here'];

/**
 * G4 Content — no placeholder text.
 * @param {string} html
 * @returns {GateResult}
 */
export function gateContent(html) {
  const lower = html.toLowerCase();
  for (const p of PLACEHOLDERS) {
    if (lower.includes(p)) {
      return { pass: false, rule: 'content_placeholder', path: 'document', msg: `Placeholder text "${p}" found. All content must be meaningful.` };
    }
  }
  // bare "placeholder" but not CSS ::placeholder or HTML placeholder="..."
  if (/(?<!::)\bplaceholder\b(?!\s*=\s*["'])/i.test(html)) {
    return { pass: false, rule: 'content_placeholder', path: 'document', msg: 'Placeholder text "placeholder" found. All content must be meaningful.' };
  }
  return { pass: true };
}

/**
 * G5 CTA — at least one call to action (constraint button class or known CTA text).
 * @param {string} html
 * @param {import('./constraint.js').ConstraintSystem} c
 * @returns {GateResult}
 */
export function gateCta(html, c) {
  const btnClass = c?.components?.btnClass ?? 'valoric-btn';
  const hasClass = html.includes(`class="${btnClass}`) || html.includes(`class="${btnClass} `) || new RegExp(`class="[^"]*\\b${btnClass}\\b`).test(html);
  const ctaText = c?.components?.ctaText ?? ['get started', 'sign up', 'try', 'start', 'buy', 'subscribe', 'contact', 'download'];
  const pattern = new RegExp(`<(a|button)[^>]*>[\\s\\S]*?(${ctaText.join('|')})[\\s\\S]*?<\\/(a|button)>`, 'i');
  const hasCta = pattern.test(html);
  if (!hasClass && !hasCta) {
    return { pass: false, rule: 'cta_missing', path: 'document', msg: 'No call-to-action button found. Every landing page needs at least one CTA.' };
  }
  return { pass: true };
}

const GATES = [gateTokenPurity, gateResponsive, gateDepth, gateContent, gateCta];

/** @param {string} html @param {import('./constraint.js').ConstraintSystem} c @returns {GateResult[]} */
export function runAllGates(html, c) {
  return GATES.map((g) => g(html, c));
}

/** @param {GateResult[]} r */
export function allPassed(r) {
  return r.every((x) => x.pass);
}

/** @param {GateResult[]} r @returns {Array<GateResult & {pass:false}>} */
export function failures(r) {
  return r.filter((x) => !x.pass);
}

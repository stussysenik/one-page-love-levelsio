// Prompt builder — injects the constraint + a per-direction variation so each
// LLM call leans a different creative way. Ported from lib/golem-prompt.php.

/** @typedef {import('./constraint.js').ConstraintSystem} ConstraintSystem */

// Six structural variations — one per direction. The "lean this way" hypothesis.
export const VARIATIONS = [
  'STRUCTURE: Hero (headline + subhead + CTA) → Features (3-col grid) → Social Proof (testimonials) → CTA → Footer',
  'STRUCTURE: Hero (problem-focused headline) → Problem/Solution split → Features (4-col grid) → Pricing → CTA → Footer',
  'STRUCTURE: Hero (single strong headline + CTA) → Features (3-col, icon-focused) → Logo bar → Footer',
  'STRUCTURE: Hero (headline + subhead + dual CTA) → Features (4-col with images) → Stats bar → Testimonials → Pricing (3 tiers) → FAQ → CTA → Footer',
  'STRUCTURE: Hero (urgency headline + email capture) → Logo social proof → Features (3-col) → How it works (3 steps) → Testimonials → Pricing → CTA → Footer',
  'STRUCTURE: Hero (story-driven headline + media) → Features (alternating image/text rows) → Case study → Stats → CTA → Footer',
];

/**
 * @param {string} brief
 * @param {number} versionIndex
 * @param {number} totalVersions
 * @param {ConstraintSystem} [c]
 * @returns {string}
 */
export function buildPrompt(brief, versionIndex, totalVersions, c) {
  const variation = VARIATIONS[versionIndex % VARIATIONS.length];
  const sem = c?.colors?.semantic ?? {};
  const tokens = Object.entries(sem)
    .map(([k, v]) => `--color-${k}: ${v}`)
    .join('; ');

  return `You are the Valoric Golem. You generate complete, production-ready landing pages as self-contained HTML documents.

## THE BRIEF
"${brief}"

## YOUR VARIATION (version ${versionIndex} of ${totalVersions})
${variation}

## DESIGN SYSTEM (CLOSED SET — NEVER DEVIATE)
Colors (use ONLY these CSS custom properties):
- --color-bg: ${sem.bg ?? '#0E0E10'} (page background)
- --color-surface: ${sem.surface ?? '#17171C'} (cards, sections)
- --color-surface2: ${sem.surface2 ?? '#1F1F26'} (raised elements)
- --color-border: ${sem.border ?? '#2C2C35'} (dividers)
- --color-border-strong: ${sem.borderStrong ?? '#3A3A45'} (focus rings)
- --color-text: ${sem.text ?? '#EDEDF0'} (primary text)
- --color-text-dim: ${sem.textDim ?? '#9A9AA6'} (secondary text)
- --color-text-faint: ${sem.textFaint ?? '#63636E'} (tertiary)
- --color-accent: ${sem.accent ?? '#5C7CFF'} (primary actions, links)
- --color-accent-hover: ${sem.accentHover ?? '#7192FF'} (hover state)
- --color-accent-pressed: ${sem.accentPressed ?? '#4665E0'} (pressed state)
- --color-danger: ${sem.danger ?? '#FF5C5C'} (destructive)

Root tokens shorthand: { ${tokens}; }

Type scale (use ONLY these pixel values):
- Display: 28px (hero headlines)
- Title: 20px (section headings)
- Heading: 15px (card headings)
- Body: 13px (body text)
- Label: 12px (labels, nav)
- Caption: 11px (captions, footers)

Spacing (use ONLY these values): ${c?.spacing?.units?.join(', ') ?? '2, 4, 8, 12, 16, 24, 32, 48, 64'}

Radii: control 2px, card 4px, panel 6px, dialog 8px, pill 999px

## OUTPUT CONTRACT
Return ONLY a complete HTML document. No markdown fences. No explanation. Just the HTML.

The HTML MUST:
1. Include the design tokens as CSS custom properties in :root (use the --color-* naming convention)
2. Use ONLY the token values above — no other hex colors, no other px values for spacing/font-size
3. Be fully responsive with @media queries for ${(c?.breakpoints ?? [320, 768, 1440]).join('px, ')}px
4. Use Valoric semantic classes: valoric-btn, valoric-btn-primary, valoric-card, valoric-section, valoric-container, valoric-display, valoric-title, valoric-heading, valoric-body, valoric-label, valoric-caption
5. Use semantic HTML (section, header, footer, main, article, nav)
6. Include real, meaningful content — NO placeholder text, NO "lorem ipsum"
7. Be visually polished: proper whitespace, hierarchy, contrast
8. Include a navigation bar, hero section, features/content sections, and footer
9. Use CSS Grid or Flexbox for layout (no tables)
10. Be self-contained: all CSS inline in a <style> tag, no external dependencies

## QUALITY BAR
This must look like a $10,000 landing page from a top agency. Every pixel intentional. Every section earning its place. The information hierarchy must guide the eye naturally from headline → value proposition → proof → action.

Generate the complete HTML now.`;
}

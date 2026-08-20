import { test } from 'node:test';
import assert from 'node:assert/strict';
import { validateConstraint, valoricConstraint } from '../public/js/fission/constraint.js';

test('valoricConstraint validates clean', () => {
  assert.deepEqual(validateConstraint(valoricConstraint), []);
});

test('empty colors.values rejects', () => {
  const errs = validateConstraint({ ...valoricConstraint, colors: { values: [] } });
  assert.ok(errs.some((e) => e.includes('colors.values')));
});

test('invalid hex rejects', () => {
  const c = { ...valoricConstraint, colors: { values: ['#0E0E10', 'notahex'] } };
  const errs = validateConstraint(c);
  assert.ok(errs.some((e) => e.includes('notahex')));
});

test('non-ascending breakpoints reject', () => {
  const errs = validateConstraint({ ...valoricConstraint, breakpoints: [768, 320] });
  assert.ok(errs.some((e) => e.includes('ascending')));
});

test('missing type.families rejects', () => {
  const errs = validateConstraint({ ...valoricConstraint, type: { families: { heading: 'x', body: '', mono: 'y' } } });
  assert.ok(errs.some((e) => e.includes('type.families')));
});

test('JSON round-trips (persistence contract)', () => {
  const rt = JSON.parse(JSON.stringify(valoricConstraint));
  assert.deepEqual(rt, valoricConstraint);
});

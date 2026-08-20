import { test } from 'node:test';
import assert from 'node:assert/strict';
import { buildPrompt, VARIATIONS } from '../public/js/fission/prompt.js';
import { valoricConstraint } from '../public/js/fission/constraint.js';

test('six variations exist', () => {
  assert.equal(VARIATIONS.length, 6);
});

test('prompt includes the brief verbatim', () => {
  const p = buildPrompt('Launch my AI notebook', 0, 6, valoricConstraint);
  assert.match(p, /Launch my AI notebook/);
});

test('prompt names the version index and total', () => {
  const p = buildPrompt('x', 2, 6, valoricConstraint);
  assert.match(p, /version 2 of 6/);
});

test('prompt injects the closed token set', () => {
  const p = buildPrompt('x', 0, 6, valoricConstraint);
  assert.match(p, /#0E0E10/);
  assert.match(p, /#5C7CFF/);
});

test('prompt requires the constraint breakpoints', () => {
  const p = buildPrompt('x', 0, 6, valoricConstraint);
  assert.match(p, /320px, 768px, 1440px/);
});

test('each direction gets a distinct variation', () => {
  const first = buildPrompt('x', 0, 6, valoricConstraint);
  const third = buildPrompt('x', 0, 6, valoricConstraint);
  // versionIndex drives the variation line, not the brief → same brief, same index = stable
  assert.equal(first, third);
  const other = buildPrompt('x', 1, 6, valoricConstraint);
  assert.notEqual(first, other);
});

test('constraint-aware: custom breakpoints propagate', () => {
  const custom = { ...valoricConstraint, breakpoints: [480, 1024] };
  const p = buildPrompt('x', 0, 6, custom);
  assert.match(p, /480px, 1024px/);
  assert.doesNotMatch(p, /1440px/);
});

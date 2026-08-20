import { test } from 'node:test';
import assert from 'node:assert/strict';
import {
  gateTokenPurity, gateResponsive, gateDepth, gateContent, gateCta,
  runAllGates, allPassed, failures,
} from '../public/js/fission/gates.js';
import { valoricConstraint as c } from '../public/js/fission/constraint.js';

// A minimal passing page: legal hex, @media for each breakpoint, 3 sections,
// real content, a valoric-btn CTA.
const PASS = `<!doctype html><style>:root{--color-accent:#5C7CFF}
@media (min-width:320px){.a{}} @media (min-width:768px){.a{}} @media (min-width:1440px){.a{}}</style>
<main><section class="valoric-section"><h1>Real headline</h1></section>
<section class="valoric-section"><p>Meaningful body copy here.</p></section>
<section class="valoric-section"><a class="valoric-btn valoric-btn-primary">Get Started</a></section></main>`;

test('G1 token purity: legal hex passes', () => {
  assert.equal(gateTokenPurity(PASS, c).pass, true);
});
test('G1 token purity: illegal hex fails with rule + offset', () => {
  const r = gateTokenPurity('<div style="color:#ff00ff">x</div>', c);
  assert.equal(r.pass, false);
  assert.equal(r.rule, 'token_hex_illegal');
  assert.match(r.path, /^offset:\d+$/);
});

test('G2 responsive: missing @media fails', () => {
  const r = gateResponsive('<div class="a">x</div>', c);
  assert.equal(r.pass, false);
  assert.equal(r.rule, 'responsive_missing');
});
test('G2 responsive: missing a breakpoint names it', () => {
  const html = '@media (min-width:320px){.a{}} @media (min-width:768px){.a{}}';
  const r = gateResponsive(html, c);
  assert.equal(r.pass, false);
  assert.match(r.msg, /1440/);
});
test('G2 responsive: all breakpoints present passes', () => {
  assert.equal(gateResponsive(PASS, c).pass, true);
});

test('G3 depth: <3 sections fails, naming the count', () => {
  const r = gateDepth('<section class="valoric-section"></section>', c);
  assert.equal(r.pass, false);
  assert.equal(r.rule, 'depth_insufficient');
  assert.match(r.msg, /1 structural section/);
});
test('G3 depth: 3+ sections passes', () => {
  assert.equal(gateDepth(PASS, c).pass, true);
});

test('G4 content: lorem ipsum fails', () => {
  const r = gateContent('<p>Lorem ipsum dolor</p>');
  assert.equal(r.pass, false);
  assert.equal(r.rule, 'content_placeholder');
});
test('G4 content: bare "placeholder" fails but ::placeholder passes', () => {
  assert.equal(gateContent('<div>some placeholder text</div>').pass, false);
  assert.equal(gateContent('<input placeholder="email">').pass, true);
  assert.equal(gateContent('<style>::placeholder{color:#0E0E10}</style>').pass, true);
});

test('G5 CTA: valoric-btn class passes', () => {
  assert.equal(gateCta(PASS, c).pass, true);
});
test('G5 CTA: known CTA text in <a> passes', () => {
  assert.equal(gateCta('<a href="/x">Sign Up now</a>', c).pass, true);
});
test('G5 CTA: neither fails', () => {
  const r = gateCta('<p>just text</p>', c);
  assert.equal(r.pass, false);
  assert.equal(r.rule, 'cta_missing');
});

test('runAllGates: all pass on the fixture', () => {
  const r = runAllGates(PASS, c);
  assert.equal(r.length, 5);
  assert.equal(allPassed(r), true);
  assert.deepEqual(failures(r), []);
});

test('runAllGates: collects named failures on an empty doc', () => {
  const r = runAllGates('<div>hi</div>', c);
  const f = failures(r);
  assert.ok(f.length >= 3);
  assert.ok(f.every((x) => x.rule && typeof x.msg === 'string'));
});

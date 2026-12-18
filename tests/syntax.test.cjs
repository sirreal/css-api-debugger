const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const code = ['vendor/syntax.js','inspect.js'].map(file =>
  fs.readFileSync(path.join(__dirname,'../css-api-debugger/explorer',file),'utf8')).join('\n');
const {syntax, wordpressRows, firstDifference} = vm.runInNewContext(code + '\nInspector');

test('Escapes preserve raw spelling and expose their decoded value',() => {
  const css = String.raw`\63 olor: red;`;
  const {rows} = syntax(css);
  assert.equal(rows[0].raw,'\\63 olor');
  assert.equal(rows[0].data.value,'color');
  assert.equal(rows[0].end,8);
});

test('UTF-16 offsets select original source, including astral symbols',() => {
  const css = '🎨 { --x: calc((2 + 3)*1px); }';
  const {rows,components} = syntax(css);
  assert.equal(rows[0].end,2);
  for (const r of [...rows,...components]) assert.equal(css.slice(r.start,r.end),r.raw);
  assert.equal(components.find(r => r.type === 'function').raw,'calc((2 + 3)*1px)');
});

test('Only top-level semicolons separate candidates',() => {
  const css = '--x: "foo;bar"; --y: fn(a;b); /* ; */ color: red;';
  const {candidates} = syntax(css);
  assert.equal(candidates.length,3);
  assert.equal(candidates.at(-1).raw,'color: red');
});

test('Unexpected EOF still yields a partial component and diagnostic',() => {
  const {components,errors} = syntax('rgb(20');
  assert.equal(components[0].raw,'rgb(20');
  assert.ok(errors.length);
});

test('WordPress byte ranges select CSS in UTF-16, even after multibyte characters', () => {
  const css = '🎨é☂: 10px;';
  const rows = wordpressRows(css, [
    { start: 0, length: 9, type: 'ident-token', raw: '🎨é☂' },
    { start: 11, length: 4, type: 'dimension-token', raw: '10px', value: '10', unit: 'px' },
  ]);
  for (const row of rows) assert.equal(css.slice(row.start, row.end), row.raw);
  assert.equal(rows[1].data.start, 11);
  assert.equal(rows[1].start, 6);
  assert.equal(rows[1].data.unit, 'px');
  assert.equal(rows[1].type, 'dimension');
});

test('First token difference compares type and spelling, including a missing token', () => {
  const a = syntax('width:2px').rows;
  const b = wordpressRows('width:2px', [
    { start: 0, length: 5, type: 'ident-token', raw: 'width' },
    { start: 5, length: 1, type: 'colon-token', raw: ':' },
    { start: 6, length: 3, type: 'dimension-token', raw: '2px' },
  ]);
  assert.equal(firstDifference(a, b), -1);
  assert.equal(firstDifference(a, b.slice(0, 2)), 2);
  assert.equal(firstDifference(a, syntax('width:2PX').rows), 2);
  b[0].type = 'delim';
  assert.equal(firstDifference(a, b), 0);
});

const {test} = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');

const code = ['vendor/syntax.js','inspect.js'].map(file =>
  fs.readFileSync(path.join(__dirname,'../css-api-debugger/explorer',file),'utf8')).join('\n');
const {syntax, wordpressRows, firstDifference} = vm.runInNewContext(code + '\nCssApiInspector');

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

const {align} = vm.runInNewContext(code + '\n' + fs.readFileSync(path.join(__dirname, '../css-api-debugger/admin.js'),'utf8') + '\nCssTokenComparison');

test('Boundary differences end at the next shared offset, even after an emoji', () => {
  const css = '🎨 -§; -×;';
  const ref = syntax(css).rows;
  const wp = wordpressRows(css, [
    {type:'ident-token',raw:'🎨',value:'🎨',start:0,length:4},
    {type:'whitespace-token',raw:' ',start:4,length:1},
    {type:'ident-token',raw:'-§',value:'-§',start:5,length:3},
    {type:'semicolon-token',raw:';',start:8,length:1},
    {type:'whitespace-token',raw:' ',start:9,length:1},
    {type:'ident-token',raw:'-×',value:'-×',start:10,length:3},
    {type:'semicolon-token',raw:';',start:13,length:1},
  ]);
  const groups = align(css,wp,ref);
  assert.equal(groups.length,7);
  assert.equal(groups[2].right.length,2);
  assert.equal(groups[2].byteEnd,8);
  assert.deepEqual(Array.from(groups.filter(g=>g.changes.length),g=>[g.byteStart,g.changes.join()]),[[5,'Boundary'],[10,'Boundary']]);
  assert.equal(groups.at(-1).changes.length,0);
  const missing = align(css, wp.slice(0,-1), ref).at(-1);
  assert.equal(missing.changes.join(), 'Missing in WordPress');
  assert.throws(() => align(css,wordpressRows(css,[{type:'delim-token',raw:'',start:1,length:1}]),ref),/Invalid token range/);
});

test('Compare decoded data and flags without treating numeric formatting as a mismatch', () => {
  function check(css, wp) {
    const row = {type:'ident-token',raw:css,start:0,length:Buffer.byteLength(css),...wp};
    return align(css,wordpressRows(css,[row]),syntax(css).rows)[0].changes.join();
  }
  assert.equal(check('+1.0e-2px',{type:'dimension-token',value:'+1.0e-2',unit:'px',flag:'number'}),'');
  assert.equal(check('1em',{type:'dimension-token',value:'2',unit:'px',flag:'number'}),'Value,Unit,Flag');
  assert.equal(check('#123',{type:'hash-token',value:'123',flag:'id'}),'Flag');
  assert.equal(check('\\63 olor',{value:'Color'}),'Value');
  assert.equal(check('foo',{type:'delim-token'}),'Type');
  assert.equal(check('/*x*/',{type:'comment-token',value:'x'}),'');
  assert.equal(check('url(foo',{type:'url-token',value:'foo',complete:false}),'');
  assert.equal(check('foo',{value:'foo',raw:'FOO'}),'Spelling');
});

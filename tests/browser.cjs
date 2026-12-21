'use strict';

const {readFileSync} = require('node:fs');
const {test} = require('node:test');
const assert = require('node:assert/strict');
const {join, resolve} = require('node:path');
const {execFileSync} = require('node:child_process');
const playwright = require('playwright');

const plugin = resolve(__dirname, '../css-api-debugger');
const includes = resolve(process.env.WP_INCLUDES);
const origin = 'https://debugger.test';
const pageURL = origin + '/wp-admin/tools.php?page=css-api-debugger';
const scripts = ['hooks', 'i18n', 'private-apis', 'url', 'api-fetch'];
const shell = `<!doctype html><meta charset="utf-8">
<link rel="stylesheet" href="/core/wp-includes/css/dist/theme/design-tokens.css">\n<link rel="stylesheet" href="/core/wp-includes/css/buttons.css">
<link rel="stylesheet" href="/core/wp-admin/css/common.css">
<link rel="stylesheet" href="/core/wp-admin/css/forms.css">
<link rel="stylesheet" href="/core/wp-admin/css/list-tables.css">
<link rel="stylesheet" href="/plugin/admin.css">
${scripts.map(name => '<script src="/dist/' + name + '.js"></script>').join('')}
<script>
wp.apiFetch.use(wp.apiFetch.createRootURLMiddleware('/wp-json/'));
wp.apiFetch.use(wp.apiFetch.createNonceMiddleware('test-nonce'));
</script>
<body class="wp-admin wp-core-ui">
<div style="padding-left:20px">${readFileSync(join(plugin,'explorer/index.html'),'utf8')}</div>
<script src="/plugin/explorer/vendor/syntax.js"></script>
<script src="/plugin/explorer/inspect.js"></script>
<script src="/plugin/admin.js"></script>
<script src="/plugin/explorer/app.js"></script>`;

function inspect(input) {
  return JSON.parse(execFileSync('php', ['-r', `
    require $argv[1] . '/compat.php';
    require $argv[1] . '/compat-utf8.php';
    require $argv[1] . '/utf8.php';
    require $argv[1] . '/html-api/class-wp-html-decoder.php';
    require $argv[2] . '/inspect.php';
    $body = json_decode(stream_get_contents(STDIN), true);
    echo json_encode(CSS_API_Debugger\\inspect_css($body['css'], $body['mode']), JSON_THROW_ON_ERROR);
  `, includes, plugin], {input}));
}

for (const engine of ['chromium', 'firefox', 'webkit']) {
  test(engine, async t => {
    const browser = await playwright[engine].launch();
    t.after(() => browser.close());
    const page = await browser.newPage({viewport:{width:1300,height:940}});
    page.setDefaultTimeout(6000);
    const errors = [], unexpected = [], requests = [];
    page.on('pageerror', e => {errors.push(e.message); console.error(e.message);});
    page.on('dialog', dialog => dialog.dismiss());
    await page.route('**/*', async route => {
      const request = route.request();
      const url = new URL(request.url());
      const path = url.pathname;
      if (url.origin === origin) {
        if (path === '/wp-admin/tools.php') return route.fulfill({contentType:'text/html',body:shell});
        if (path.startsWith('/core/')) return route.fulfill({path:join(includes,'..',path.slice(6))});
        if (path.startsWith('/dist/')) return route.fulfill({path:join(includes,'js',path)});
        if (path.startsWith('/plugin/')) return route.fulfill({path:join(plugin,path.slice(8))});
        if (path === '/wp-json/css-api-debugger/v1/inspect') {
          assert.equal(request.method(),'POST');
          assert.equal(request.headers()['x-wp-nonce'],'test-nonce');
          const body = request.postDataJSON();
          requests.push(body);
          if (body.css === 'color:indigo') await new Promise(done => setTimeout(done,750));
          if (body.css === 'expired') return route.fulfill({status:403,json:{message:'Access denied'}});
          return route.fulfill({json:inspect(request.postData())});
        }
        if (path === '/favicon.ico') return route.fulfill({status:204});
      }
      unexpected.push(request.url());
      return route.abort();
    });
    await page.goto(pageURL);
    const get = selector => page.locator(selector);
    const input = get('#source');
    const ready = () => get('#wp-source').filter({hasText:'Snapshot'}).waitFor();
    await ready();
    assert.match(await get('#wp-output').textContent(), /color: #463aca/);
    assert.match(await get('#output').textContent(), /margin: 12px;/);
    if (process.env.SCREENSHOT && engine === 'chromium') await page.screenshot({path:process.env.SCREENSHOT});
    assert.equal(await get('#wp-results tr.different').count(), 1);
    assert.match(await get('#wp-status').textContent(), /1 difference · First at byte 8/);
    const mismatch = get('#wp-results tr.different');
    assert.match(await mismatch.locator('td').nth(2).textContent(), /ident-token/);
    assert.match(await mismatch.locator('td').nth(3).textContent(), /delim-token.*delim-token/);
    await get('#differences').check();
    assert.equal(await get('#wp-results tbody tr').count(),1);
    await get('#next').click();
    assert.equal(await input.evaluate(s => s.value.slice(s.selectionStart,s.selectionEnd)), '-§');
    await input.fill('🎨 -§; -×;');
    await ready();
    assert.equal(await get('#wp-results tr.different').count(), 2);
    await get('#previous').click();
    assert.equal(await input.evaluate(s => s.value.slice(s.selectionStart,s.selectionEnd)), '-×');
    await get('#next').click();
    assert.equal(await input.evaluate(s => s.value.slice(s.selectionStart,s.selectionEnd)), '-§');
    await get('#differences').uncheck();
    await input.fill('/*😀*/\\63 olor: red!important; color:bogus; width:2em');
    await ready();
    assert.match(await get('#wp-status').textContent(), /Tokens match/);
    const row = get('#wp-results tbody tr').nth(1);
    assert.equal(await row.locator('td').first().textContent(), '8–16');
    await row.click();
    assert.equal(await input.evaluate(s => s.value.slice(s.selectionStart,s.selectionEnd)), '\\63 olor');
    await get('#wp-declarations').click();
    assert.equal(await get('#wp-results tbody tr').count(), 3);
    assert.match(await get('#wp-results').textContent(), /color: red !important;/);
    assert.doesNotMatch(await get('#output').textContent(), /bogus/);
    assert.equal(await get('#wp-output').textContent(), 'color: red !important; color: bogus; width: 2em;');
    await get('#wp-results tbody tr').first().click();
    assert.equal(await input.evaluate(s => s.value.slice(s.selectionStart,s.selectionEnd)), 'red');
    await get('#wp-tokens').click();
    await get('#advanced > summary').click();
    await get('#wp-use').click();
    await ready();
    assert.doesNotMatch(await input.inputValue(), /\\63/);
    await get('#pin').click();
    await input.fill('color:blue;');
    await ready();
    assert.match(await get('#summary').textContent(), /WordPress serialization differs/);
    await get('#pin').click();
    const delayed = page.waitForRequest(r => r.postData()?.includes('indigo'));
    await input.fill('color:indigo');
    await delayed;
    await input.fill('color:red');
    await ready();
    await page.waitForTimeout(800);
    assert.equal(await get('#wp-output').textContent(), 'color:red');
    await input.fill('expired');
    await get('#wp-errors').filter({hasText:'Access denied'}).waitFor();
    assert.equal(await get('#wp-results tbody tr').count(),0);
    await get('#mode').selectOption('value');
    await get('#property').fill('width');
    await input.fill('12px');
    await ready();
    assert.deepEqual(requests.at(-1),{css:'12px',mode:'value',property:'width'});
    await get('#share').click();
    assert.match(page.url(), /#mode=value&css=12px&property=width/);
    await page.reload();
    await ready();
    assert.equal(await input.inputValue(),'12px');
    assert.equal(await get('#property').inputValue(),'width');
    await get('#advanced > summary').click();
    for (const [mode,css] of [['selector','.card'],['rule','.card { color: blue }'],['sheet','@import "https://example.org/a"; .card { background:url(https://example.org/b) }']]) {
      await get('#mode').selectOption(mode);
      await input.fill(css);
      await ready();
      assert.equal(requests.at(-1).mode,mode);
      assert.ok(await get('#wp-declarations').isHidden());
      assert.ok(await get('#wp-results tbody tr').count());
    }
    await input.fill(';'.repeat(1501));
    await get('#wp-errors').filter({hasText:'1,500'}).waitFor();
    assert.ok(await get('#wp-use').isDisabled());
    assert.match(await get('#wp-status').textContent(), /unavailable/);
    await input.fill('é'.repeat(16385));
    assert.match(await get('#wp-errors').textContent(),/32 KiB/);
    await get('#clear').click();
    await ready();
    assert.equal(await input.inputValue(),'');
    await page.setViewportSize({width:360,height:640});
    await get('#example').selectOption('0');
    await ready();
    assert.ok(await get('body').evaluate(body => body.scrollWidth <= innerWidth));
    await page.evaluate(() => {
      document.querySelector('#preview').contentDocument.querySelector('#sample').remove();
    });
    await input.fill('width:4px;');
    await ready();
    assert.match(await get('#wp-status').textContent(), /Tokens match/);
    assert.match(await get('#status').textContent(), /Browser inspection failed/);
    assert.deepEqual(errors,[]);
    assert.deepEqual(unexpected,[]);
  });
}

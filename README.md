# CSS API Debugger

Compare the WordPress CSS tokenizer with `@csstools/css-tokenizer` 3.0.4 in wp-admin. The table shows both token streams side by side and highlights where they differ.

![WordPress treats -§ as one identifier while CSSTools produces two delimiters](assets/debugger.png)

## Install

Link the inner `css-api-debugger/` directory into `wp-content/plugins/`, or build the ZIP with the command below and upload it through **Plugins → Add Plugin → Upload Plugin**. Activate the plugin and open **Tools → CSS API Debugger**. The page and REST endpoint require `manage_options`. Use WordPress 6.9 or later and PHP 7.4 or later.

## Compare tokens

Paste CSS or choose an example. **Identifier boundaries** shows a split at byte 8 with the bundled WordPress snapshot. Choose **Differences only** to hide matching rows. Use **Previous** and **Next** to select each difference in the source, or click a row. Unchecking **Whitespace** hides matching whitespace tokens only.

Each row spans the input between shared token boundaries. When one tokenizer splits a token, the following tokens still line up. The debugger compares token type, spelling, decoded value, unit and type flag. It compares numbers at JavaScript number precision and shows the original spelling in the Source column. It shows WordPress comment text and incomplete tokens as extra information because CSSTools does not expose equivalent fields. The reference is an independent implementation. A difference alone does not establish which tokenizer is correct.

Byte ranges start at zero and exclude the end. The textarea normalizes line endings to LF. Use up to 32 KiB and 1,500 tokens from each tokenizer. The debugger reports when it cannot compare the complete streams.

**Declarations** inspects the WordPress style attribute processor. Expand **Serialization and browser preview** to change the browser context, reuse serialized output or pin results before editing. The browser exposes CSSOM results separately from tokenization. Expand **CSSTools syntax and parse errors** for component values and UTF-16 offsets.

The editor posts text to the site's REST API. The plugin does not save it. The preview runs in a sandboxed frame with external resources blocked. **Copy link** includes the text in the URL fragment. Anyone with the link can read it.

## Choose the CSS API

The label above the WordPress table identifies the source. The debugger uses the first applicable option.

1. **WordPress** uses the site's loaded CSS API classes. On a tokenizer-only branch, the token view works and the debugger reports the missing style processor.
2. **Local checkout** reads PHP files from a trusted development checkout on each inspection request. To follow uncommitted changes when the site lacks the API, set this in `wp-config.php` before WordPress loads. Use the absolute path visible to the PHP process.

   ```php
   define( 'WP_CSS_API_DEBUGGER_PATH', '/path/to/wordpress-develop/src/wp-includes' );
   ```

3. **Snapshot** uses a namespaced copy from the local `css-token-style-attr-processor` branch at `f3d202843a`. The plugin loads it only for inspection. Refresh it from a compatible checkout's committed HEAD with `scripts/snapshot.sh /path/to/wordpress-develop`.

## Development

The plugin needs no build step. The debugger adapts https://github.com/sirreal/css-explorer at `71a1fb8`. The bundled CSSTools tokenizer and parser algorithms include their [MIT license](css-api-debugger/explorer/vendor/LICENSE.md). The plugin and bundled WordPress code use [GPL-2.0-or-later](css-api-debugger/LICENSE).

CI checks types, lint and formatting. Run `npm ci` and `composer install`, then `npx tsc`, `npx biome ci` and `vendor/bin/phpcs`. `npx biome check --write` applies formatting.

The tests are not in CI. Run from the repository root with a WordPress development checkout containing the full CSS API and a configured WordPress test database. The browser tests need Node.js 22 or later, Playwright, its three browsers and built WordPress scripts. They intercept requests locally, load WordPress's API client and run the PHP inspector. PHPUnit tests the REST route and admin registration separately.

```sh
checkout=/path/to/wordpress-develop
export WP_INCLUDES="$checkout/src/wp-includes"
for source in snapshot checkout native partial invalid; do
    php tests/inspect.php "$WP_INCLUDES" "$source"
done
node --test tests/syntax.test.cjs tests/browser.cjs
plugin="$PWD"
(cd "$checkout" && WP_TESTS_SKIP_INSTALL=1 vendor/bin/phpunit --no-logging --do-not-cache-result "$plugin/tests/PluginTest.php")
git archive --format=zip -o css-api-debugger.zip HEAD css-api-debugger/
```

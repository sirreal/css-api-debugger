# CSS API Debugger

Compare the WordPress CSS API with the current browser and CSSTools. This plugin is for local development. It requires WordPress 6.9 or later and PHP 7.4 or later.

Upload `css-api-debugger.zip` through **Plugins → Add Plugin → Upload Plugin**, or link the inner `css-api-debugger/` directory into `wp-content/plugins/`. Activate the plugin and open **Tools → CSS API Debugger** as an administrator. The page and REST endpoint require `manage_options`. Serve the plugin files from the same origin as wp-admin.

![CSS API Debugger with an escaped property name and a repeated margin value](assets/debugger.png)

## Try it

1. Choose **Color & shorthand**. WordPress decodes the escaped property name and keeps both color declarations. The browser shows one color and shortens the margin.
2. Select a WordPress token to locate its spelling in the editor. Choose **Declarations** to inspect each value and priority in source order. Select a row to locate the value in the source. Empty values have no tokens to select.
3. Choose **Pin results**, edit the input or select **Use as input** on either serialization. Compare the first token difference, serialized output and resolved styles.
4. Choose **Unclosed string** to inspect token completeness. Switch to **Stylesheet**, **Single rule**, **Property value** or **Selector** to change how the browser interprets the same text.

WordPress tokenizes the original input in every context. Only **Style attribute** runs the style attribute processor. In **Declarations**, the WordPress output joins the results of `serialize_declaration()` with a space. Browser declaration probes test each candidate separately. The CSSOM output reflects the complete input. The Syntax table uses CSSTools independently.

WordPress offsets count UTF-8 bytes. CSSTools offsets count UTF-16 code units. Both exclude the end position. The textarea normalizes line endings to LF. Use inputs up to 32 KiB. Above 1,500 tokens the debugger shows the first 1,500 and omits WordPress serialization and declarations.

The editor posts input to the site's REST API. The plugin does not save it. The preview runs in a sandboxed frame with external resources blocked. **Copy link** puts the input in the URL fragment. Anyone with the link can read the text. Pinned results stay in memory.

## Choose the CSS API

The label above the WordPress table identifies the source. The debugger uses the first applicable option.

1. **WordPress** uses the site's loaded CSS API classes. On a tokenizer-only branch, the token view works and the debugger reports the missing style processor.
2. **Local checkout** reads PHP files from a trusted development checkout on each inspection request. To follow uncommitted changes when the site lacks the API, set this in `wp-config.php` before WordPress loads. Use the absolute path visible to the PHP process.

   ```php
   define( 'WP_CSS_API_DEBUGGER_PATH', '/path/to/wordpress-develop/src/wp-includes' );
   ```

3. **Snapshot** uses a namespaced copy from the local `css-token-style-attr-processor` branch at `f3d202843a`. The plugin loads it only for inspection. Refresh it from a compatible checkout's committed HEAD with `scripts/snapshot.sh /path/to/wordpress-develop`.

## Development

The plugin needs no build step. The explorer adapts CSS Explorer at `71a1fb8`. The bundled CSSTools tokenizer and parser algorithms include their [MIT license](css-api-debugger/explorer/vendor/LICENSE.md). The plugin and bundled WordPress code use [GPL-2.0-or-later](css-api-debugger/LICENSE).

Run from the repository root with a WordPress development checkout containing the full CSS API and a configured WordPress test database. The browser tests need Node.js 22 or later, Playwright, its three browsers and built WordPress scripts. They intercept requests locally, load WordPress's API client and run the PHP inspector. PHPUnit tests the REST route and admin registration separately.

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

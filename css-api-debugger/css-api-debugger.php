<?php
/**
 * Plugin Name: CSS API Debugger
 * Description: Inspect WordPress CSS tokens, declarations and serialization alongside the browser's CSS parser.
 * Version: 0.1.0
 * Requires at least: 6.9
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 *
 * @package CSS_API_Debugger
 */

namespace CSS_API_Debugger;

defined( 'ABSPATH' ) || exit;

const SLUG       = 'css-api-debugger';
const VERSION    = '0.1.0';
const CAPABILITY = 'manage_options';

add_action( 'admin_menu', __NAMESPACE__ . '\\register_page' );
add_action( 'rest_api_init', __NAMESPACE__ . '\\register_route' );

/** Load the debugger only on its Tools page. */
function register_page() {
	$title = __( 'CSS API Debugger', 'css-api-debugger' );
	$hook  = add_management_page( $title, $title, CAPABILITY, SLUG, __NAMESPACE__ . '\\render_page' );
	if ( $hook ) {
		add_action( "load-$hook", __NAMESPACE__ . '\\enqueue_assets' );
	}
}

/** The explorer needs the REST client before the frame loads. */
function enqueue_assets() {
	wp_enqueue_script( SLUG, plugins_url( 'admin.js', __FILE__ ), array( 'wp-api-fetch' ), VERSION, false );
	wp_enqueue_style( SLUG, plugins_url( 'admin.css', __FILE__ ), array(), VERSION );
}

/** Keep the explorer's styles separate from wp-admin. */
function render_page() {
	if ( ! current_user_can( CAPABILITY ) ) {
		return;
	}
	$url = add_query_arg( 'ver', VERSION, plugins_url( 'explorer/index.html', __FILE__ ) );
	?>
	<h1 class="screen-reader-text"><?php esc_html_e( 'CSS API Debugger', 'css-api-debugger' ); ?></h1>
	<iframe id="css-api-debugger" title="<?php esc_attr_e( 'CSS API Debugger', 'css-api-debugger' ); ?>" src="<?php echo esc_url( $url ); ?>"></iframe>
	<?php
}

/** Register the read-only CSS inspector. */
function register_route() {
	register_rest_route(
		SLUG . '/v1',
		'/inspect',
		array(
			'methods'             => 'POST',
			'permission_callback' => static function () {
				return current_user_can( CAPABILITY );
			},
			'callback'            => __NAMESPACE__ . '\\inspect_request',
		)
	);
}

/**
 * CSS escapes, comments, whitespace and empty strings are significant.
 *
 * @param \WP_REST_Request $request JSON request.
 * @return array|\WP_Error Inspection results or an input error.
 */
function inspect_request( \WP_REST_Request $request ) {
	$body     = $request->get_json_params();
	$css      = $body['css'] ?? null;
	$mode     = $body['mode'] ?? 'attribute';
	$property = $body['property'] ?? '';
	if ( ! is_string( $css ) || ! is_string( $property ) || ! in_array( $mode, array( 'attribute', 'sheet', 'rule', 'value', 'selector' ), true ) ) {
		return new \WP_Error( 'invalid_input', __( 'Provide CSS text and a valid context.', 'css-api-debugger' ), array( 'status' => 400 ) );
	}
	if ( strlen( $css ) > 32768 || strlen( $property ) > 32768 ) {
		return new \WP_Error( 'input_too_long', __( 'Limit CSS and property names to 32 KiB each.', 'css-api-debugger' ), array( 'status' => 413 ) );
	}

	require_once __DIR__ . '/inspect.php';
	return inspect_css( $css, $mode );
}

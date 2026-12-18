<?php
/**
 * CSS API inspection for the debugger.
 *
 * @package CSS_API_Debugger
 */

namespace CSS_API_Debugger;

const TOKEN_LIMIT = 1500;

/**
 * Select one implementation for the entire request, including optional classes.
 *
 * @param string $source Display name of the selected implementation, by reference.
 * @throws \RuntimeException If the configured checkout has no readable tokenizer.
 * @return string Namespace prefix for the CSS classes.
 */
function load_css_api( string &$source ): string {
	static $checkout_loaded = false;

	if ( $checkout_loaded ) {
		$source = 'Local checkout';
		return '';
	}

	$classes = array(
		'WP_CSS_Token'                      => 'css-api/class-wp-css-token.php',
		'WP_CSS_Token_Processor'            => 'css-api/class-wp-css-token-processor.php',
		'WP_CSS_Token_Serializer'           => 'css-api/class-wp-css-token-serializer.php',
		'WP_CSS_Builder'                    => 'css-api/class-wp-css-builder.php',
		'WP_HTML_Style_Attribute_Processor' => 'html-api/class-wp-html-style-attribute-processor.php',
	);

	foreach ( $classes as $class => $file ) {
		if ( class_exists( $class ) ) {
			$source = 'WordPress';
			return '';
		}
	}

	if ( defined( 'WP_CSS_API_DEBUGGER_PATH' ) ) {
		$source = 'Local checkout';
		$dir    = realpath( WP_CSS_API_DEBUGGER_PATH );
		if ( ! $dir || ! is_readable( $dir . '/' . $classes['WP_CSS_Token_Processor'] ) ) {
			throw new \RuntimeException( 'Set WP_CSS_API_DEBUGGER_PATH to the wp-includes directory of a CSS API checkout.' );
		}

		foreach ( $classes as $file ) {
			if ( is_readable( $dir . '/' . $file ) ) {
				require_once $dir . '/' . $file;
			}
		}
		$checkout_loaded = true;
		return '';
	}

	$source = 'Snapshot';
	require_once __DIR__ . '/snapshot/api.php';
	$source .= ' ' . substr( Snapshot\REVISION, 0, 10 );
	return __NAMESPACE__ . '\\Snapshot\\';
}

/**
 * Inspect the original text. The property in value mode belongs to the browser
 * probe only. Adding a declaration wrapper would shift every byte offset.
 *
 * @param string $css  Original CSS.
 * @param string $mode Input context.
 * @return array Token stream, serialization, declarations and diagnostics.
 */
function inspect_css( string $css, string $mode ): array {
	$result = array(
		'source'       => 'WordPress',
		'tokens'       => array(),
		'serialized'   => null,
		'declarations' => array(),
		'error'        => null,
		'truncated'    => false,
	);

	try {
		$prefix     = load_css_api( $result['source'] );
		$processor  = $prefix . 'WP_CSS_Token_Processor';
		$serializer = $prefix . 'WP_CSS_Token_Serializer';
		$styles     = $prefix . 'WP_HTML_Style_Attribute_Processor';
		$scanner    = $processor::create( $css );
		$tokens     = array();

		while ( $scanner->next_token() ) {
			if ( TOKEN_LIMIT === count( $tokens ) ) {
				$result['truncated'] = true;
				return $result;
			}
			$token              = $scanner->get_token();
			$tokens[]           = $token;
			$result['tokens'][] = array(
				'type'     => $token->get_type(),
				'raw'      => substr( $css, $token->get_start(), $token->get_length() ),
				'value'    => $token->get_value(),
				'unit'     => $token->get_unit(),
				'flag'     => $token->get_flag(),
				'complete' => is_callable( array( $token, 'is_complete_token' ) ) ? $token->is_complete_token() : null,
				'start'    => $token->get_start(),
				'length'   => $token->get_length(),
			);
		}

		$errors = array();
		if ( is_callable( array( $serializer, 'serialize' ) ) ) {
			$result['serialized'] = $serializer::serialize( $tokens );
		} else {
			$errors[] = 'WP_CSS_Token_Serializer::serialize() is unavailable.';
		}

		if ( 'attribute' === $mode ) {
			if ( class_exists( $styles ) ) {
				$style = new $styles( $css );
				while ( $style->next_declaration() ) {
					$start = null;
					$end   = null;
					if ( is_callable( array( $style, 'get_value_tokens' ) ) ) {
						foreach ( $style->get_value_tokens() as $value_token ) {
							$start ??= $value_token->get_start();
							$end     = $value_token->get_start() + $value_token->get_length();
						}
					}
					$result['declarations'][] = array(
						'valueStart' => $start,
						'valueEnd'   => $end,
						'name'       => $style->get_property_name(),
						'value'      => $style->get_value(),
						'important'  => $style->is_important(),
						'serialized' => $style->serialize_declaration(),
					);
				}
				if ( null !== $style->get_last_error() ) {
					$errors[] = $style->get_last_error();
				}
			} else {
				$errors[] = 'WP_HTML_Style_Attribute_Processor is unavailable.';
			}
		}

		if ( $errors ) {
			$result['error'] = implode( ' ', $errors );
		}
	} catch ( \Throwable $error ) {
		$result['error'] = $error->getMessage();
	}

	return $result;
}

<?php
use function CSS_API_Debugger\inspect_css;

if ( 'cli' !== PHP_SAPI || ! isset( $argv[1] ) ) {
	exit( "Usage: php tests/inspect.php /path/to/wp-includes [snapshot|checkout|native|partial|invalid]\n" );
}

$includes = $argv[1];
$provider = $argv[2] ?? 'snapshot';

require "$includes/compat.php";
require "$includes/compat-utf8.php";
require "$includes/utf8.php";
require "$includes/html-api/class-wp-html-decoder.php";
require __DIR__ . '/../css-api-debugger/inspect.php';

function check( bool $condition, string $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

switch ( $provider ) {
	case 'snapshot':
		$source = 'Snapshot';
		break;
	case 'checkout':
		define( 'WP_CSS_API_DEBUGGER_PATH', $includes );
		$source = 'Local checkout';
		break;
	case 'native':
	case 'partial':
		require "$includes/css-api/class-wp-css-token.php";
		require "$includes/css-api/class-wp-css-token-processor.php";
		require "$includes/css-api/class-wp-css-token-serializer.php";
		require "$includes/css-api/class-wp-css-builder.php";
		if ( 'native' === $provider ) {
			require "$includes/html-api/class-wp-html-style-attribute-processor.php";
		}
		define( 'WP_CSS_API_DEBUGGER_PATH', __DIR__ );
		$source = 'WordPress';
		break;
	case 'invalid':
		define( 'WP_CSS_API_DEBUGGER_PATH', __DIR__ );
		$result = inspect_css( 'color:red', 'attribute' );
		check( false !== strpos( $result['error'], 'WP_CSS_API_DEBUGGER_PATH' ), 'Invalid configuration went unreported.' );
		check( array() === $result['tokens'], 'Unexpected fallback on invalid configuration.' );
		exit( "Invalid path check passed.\n" );
	default:
		throw new InvalidArgumentException( 'Unknown provider.' );
}

$css    = '\63 olor: #abc !important; invalid; width: 1.5em; color:blue';
$result = inspect_css( $css, 'attribute' );
check( 0 === strpos( $result['source'], $source ), 'Wrong API selected.' );
check( 'color' === $result['tokens'][0]['value'], 'Escaped identifier did not decode.' );
check( 'id' === $result['tokens'][3]['flag'], 'Missing hash flag.' );
check( $css === implode( '', array_column( $result['tokens'], 'raw' ) ), 'Raw token text did not reconstruct input.' );
check( 'color: #abc !important; invalid; width: 1.5em; color:blue' === $result['serialized'], 'Incorrect token serialization.' );

if ( 'partial' === $provider ) {
	check( false !== strpos( $result['error'], 'WP_HTML_Style_Attribute_Processor' ), 'Missing style processor went unreported.' );
	check( array() === $result['declarations'], 'Unexpected fallback on partial API.' );
	exit( "Partial API check passed.\n" );
}
if ( 'snapshot' === $provider ) {
	check( ! class_exists( 'WP_CSS_Token_Processor' ), 'Snapshot defined a global API class.' );
	check( 1 === preg_match( '/^Snapshot [0-9a-f]{10}$/', $result['source'] ), 'Missing snapshot revision.' );
}
check( null === $result['error'], $result['error'] ?? '' );
check( array( 'color', 'width', 'color' ) === array_column( $result['declarations'], 'name' ), 'Wrong declaration order or recovery.' );
check( true === $result['declarations'][0]['important'], 'Missing !important flag.' );
check( '#abc' === $result['declarations'][0]['value'], 'Wrong declaration value.' );
check( 'color: #abc !important;' === $result['declarations'][0]['serialized'], 'Wrong declaration serialization.' );

$first = $result['declarations'][0];
check( '#abc' === substr( $css, $first['valueStart'], $first['valueEnd'] - $first['valueStart'] ), 'Wrong value range.' );
$result = inspect_css( 'color:;', 'attribute' );
check( null === $result['declarations'][0]['valueStart'] && null === $result['declarations'][0]['valueEnd'], 'Empty declaration has a value range.' );

$result = inspect_css( '😀:2px', 'value' );
check( 0 === strpos( $result['source'], $source ), 'API selection changed.' );
check( array() === $result['declarations'], 'Unexpected declarations outside attribute mode.' );
check( 4 === $result['tokens'][0]['length'] && 5 === $result['tokens'][2]['start'], 'Wrong UTF-8 byte offsets.' );
check( 'px' === $result['tokens'][2]['unit'], 'Missing dimension unit.' );
check( '2' === $result['tokens'][2]['value'], 'Wrong dimension value.' );
json_encode( $result, JSON_THROW_ON_ERROR );

$result = inspect_css( 'url(unclosed', 'value' );
check( false === $result['tokens'][0]['complete'], 'Incomplete URL token reported complete.' );
check( 'url(unclosed)' === $result['serialized'], 'Missing URL closer.' );

$result = inspect_css( '', 'sheet' );
check( array() === $result['tokens'] && '' === $result['serialized'], 'Unexpected empty input result.' );

$result = inspect_css( str_repeat( ';', 1500 ), 'attribute' );
check( ! $result['truncated'] && 1500 === strlen( $result['serialized'] ), 'Truncated at limit.' );

$result = inspect_css( 'color:red' . str_repeat( ';', 1500 ), 'attribute' );
check( $result['truncated'] && 1500 === count( $result['tokens'] ), 'Token limit missed.' );
check( null === $result['serialized'] && array() === $result['declarations'], 'Truncated result included serialization or declarations.' );

echo "$source checks passed.\n";

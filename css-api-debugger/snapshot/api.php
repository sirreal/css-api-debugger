<?php
/**
 * WordPress CSS API from wordpress-develop f3d202843a3ee7ae9f67fe0b3ed71186fc3eeeef.
 * Generated from Git by scripts/snapshot.sh. GPL-2.0-or-later.
 */
namespace CSS_API_Debugger\Snapshot;

use Generator;
use TypeError;
use WP_HTML_Decoder;

const REVISION = 'f3d202843a3ee7ae9f67fe0b3ed71186fc3eeeef';

/**
 * CSS API: WP_CSS_Token class
 *
 * @package WordPress
 * @subpackage CSS-API
 * @since 7.3.0
 */

/**
 * A token read by WP_CSS_Token_Processor.
 *
 * A token keeps its values after the processor moves to the next token, so
 * callers can collect tokens and read them later. The value is decoded from
 * the CSS source on the first call to get_value().
 *
 * Example:
 *
 * ```php interactive
 * $processor = WP_CSS_Token_Processor::create( 'font-family: "Exo\20 2"' );
 * $tokens    = array();
 * while ( $processor->next_token() ) {
 *     $tokens[] = $processor->get_token();
 * }
 * echo $tokens[3]->get_type() . "\n";
 * echo $tokens[3]->get_value();
 * // Outputs:
 * // string-token
 * // Exo 2
 * ```
 *
 * @since 7.3.0
 *
 * @see WP_CSS_Token_Processor::get_token()
 */
final class WP_CSS_Token {
	/**
	 * CSS source the offsets index.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string
	 */
	private $css;

	/**
	 * Token type.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string
	 * @phpstan-var WP_CSS_Token_Processor::TOKEN_*
	 */
	private $type;

	/**
	 * Byte offset at which the token starts.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int
	 */
	private $start;

	/**
	 * Byte length of the token.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int
	 */
	private $length;

	/**
	 * Type flag of a hash, number or dimension token.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string|null
	 * @phpstan-var 'id'|'unrestricted'|'integer'|'number'|null
	 */
	private $flag;

	/**
	 * Decoded unit of a dimension token.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string|null
	 */
	private $unit;

	/**
	 * Byte offset at which the value of a string, url or comment token starts.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int|null
	 */
	private $value_start;

	/**
	 * Byte length of the value of a string, url or comment token.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int|null
	 */
	private $value_length;

	/**
	 * Whether the token ended at its closing delimiter.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var bool
	 */
	private $is_terminated;

	/**
	 * Decoded value, or false before the first call to get_value().
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string|null|false
	 */
	private $value = false;

	/**
	 * Constructor.
	 *
	 * Use WP_CSS_Token_Processor::get_token() to create tokens.
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @param string      $css           CSS source the offsets index.
	 * @param string      $type          Token type, one of the WP_CSS_Token_Processor::TOKEN_* constants.
	 * @param int         $start         Byte offset at which the token starts.
	 * @param int         $length        Byte length of the token.
	 * @param string|null $flag          Type flag of a hash, number or dimension token.
	 * @param string|null $unit          Decoded unit of a dimension token.
	 * @param int|null    $value_start   Byte offset at which the value of a string, url or comment token starts.
	 * @param int|null    $value_length  Byte length of the value of a string, url or comment token.
	 * @param bool        $is_terminated Whether the token ended at its closing delimiter.
	 */
	public function __construct(
		string $css,
		string $type,
		int $start,
		int $length,
		?string $flag,
		?string $unit,
		?int $value_start,
		?int $value_length,
		bool $is_terminated
	) {
		$this->css           = $css;
		$this->type          = $type;
		$this->start         = $start;
		$this->length        = $length;
		$this->flag          = $flag;
		$this->unit          = $unit;
		$this->value_start   = $value_start;
		$this->value_length  = $value_length;
		$this->is_terminated = $is_terminated;
	}

	/**
	 * Gets the token type.
	 *
	 * @since 7.3.0
	 *
	 * @return string One of the WP_CSS_Token_Processor::TOKEN_* constants.
	 * @phpstan-return WP_CSS_Token_Processor::TOKEN_*
	 */
	public function get_type(): string {
		return $this->type;
	}

	/**
	 * Gets the type flag.
	 *
	 * Hash tokens have an "id" or "unrestricted" flag. Number and dimension
	 * tokens have an "integer" or "number" flag. Other tokens have none.
	 *
	 * @since 7.3.0
	 *
	 * @return string|null The type flag, or null.
	 * @phpstan-return 'id'|'unrestricted'|'integer'|'number'|null
	 */
	public function get_flag(): ?string {
		return $this->flag;
	}

	/**
	 * Gets the decoded value.
	 *
	 * The value is the token's text after input preprocessing and escape
	 * decoding, without its delimiters:
	 *
	 * - ident, delim: the whole token.
	 * - function: the name, without `(`.
	 * - at-keyword, hash: the name, without `@` or `#`.
	 * - string, url: the contents, without quotes or `url(` and `)`.
	 * - comment: the text between `/*` and `*` `/`. Comments contain no
	 *   escapes, so only preprocessing applies.
	 * - number, percentage, dimension: the number as written in the source,
	 *   without `%` or the unit. CSS Syntax 3 parses it as a number; this
	 *   method keeps the text.
	 * - Every other type, including bad-string and bad-url: null.
	 *
	 * The value is decoded on the first call and kept for later calls.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * $processor = WP_CSS_Token_Processor::create( '"a\\62 c"' );
	 * $processor->next_token();
	 * echo $processor->get_token()->get_value();
	 * // Outputs: abc
	 * ```
	 *
	 * @since 7.3.0
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#tokenization
	 *
	 * @return string|null The decoded value, or null for token types without a value.
	 */
	public function get_value(): ?string {
		if ( false === $this->value ) {
			$this->value = $this->decode_value();
		}

		return $this->value;
	}

	/**
	 * Gets the decoded unit of a dimension token.
	 *
	 * @since 7.3.0
	 *
	 * @return string|null The unit, or null for other token types.
	 */
	public function get_unit(): ?string {
		return $this->unit;
	}

	/**
	 * Gets the byte offset at which the token starts in the CSS source.
	 *
	 * @since 7.3.0
	 *
	 * @return int Byte offset.
	 */
	public function get_start(): int {
		return $this->start;
	}

	/**
	 * Gets the byte length of the token in the CSS source.
	 *
	 * @since 7.3.0
	 *
	 * @return int Byte length.
	 */
	public function get_length(): int {
		return $this->length;
	}

	/**
	 * Reports whether the input supplied a complete token.
	 *
	 * A comment, string, URL or bad URL is incomplete if the input ends
	 * before its closing delimiter. An identifier, hash, at-keyword or
	 * dimension is incomplete if the input ends inside an escape.
	 * In either case, appending a semicolon makes it part of the token.
	 *
	 * A complete token can still be a parse error, such as a bad URL
	 * ending in `)`. The function token `calc(` is complete even if the
	 * function has no closing parenthesis. Adjacent tokens may still
	 * need a separator.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * $processor = WP_CSS_Token_Processor::create( 'Inter\\' );
	 * $processor->next_token();
	 * var_dump( $processor->get_token()->is_complete_token() );
	 * // Outputs:
	 * // bool(false)
	 * ```
	 *
	 * @since 7.3.0
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-comment
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-string-token
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-url-token
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-escaped-code-point
	 *
	 * @return bool Whether the token is complete.
	 */
	public function is_complete_token(): bool {
		if ( ! $this->is_terminated ) {
			return false;
		}

		$end = $this->start + $this->length;
		if ( strlen( $this->css ) !== $end || '\\' !== $this->css[ $end - 1 ] ) {
			return true;
		}

		// Each pair of backslashes represents one escaped backslash.
		$at = $end - 1;
		while ( $at > $this->start && '\\' === $this->css[ $at - 1 ] ) {
			--$at;
		}

		return 0 === ( $end - $at ) % 2;
	}

	/**
	 * Decodes the value from the CSS source.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return string|null The decoded value, or null for token types without a value.
	 */
	private function decode_value(): ?string {
		switch ( $this->type ) {
			case WP_CSS_Token_Processor::TOKEN_HASH:
			case WP_CSS_Token_Processor::TOKEN_AT_KEYWORD:
				// The value starts after the `#` or `@`.
				return WP_CSS_Token_Processor::decode_range( $this->css, $this->start + 1, $this->length - 1 );

			case WP_CSS_Token_Processor::TOKEN_FUNCTION:
				// The value ends before the `(`.
				return WP_CSS_Token_Processor::decode_range( $this->css, $this->start, $this->length - 1 );

			case WP_CSS_Token_Processor::TOKEN_IDENT:
			case WP_CSS_Token_Processor::TOKEN_DELIM:
				return WP_CSS_Token_Processor::decode_range( $this->css, $this->start, $this->length );

			case WP_CSS_Token_Processor::TOKEN_STRING:
				return WP_CSS_Token_Processor::decode_range( $this->css, $this->value_start, $this->value_length, true );

			case WP_CSS_Token_Processor::TOKEN_URL:
				return WP_CSS_Token_Processor::decode_range( $this->css, $this->value_start, $this->value_length );

			case WP_CSS_Token_Processor::TOKEN_COMMENT:
				return WP_CSS_Token_Processor::preprocess_range( $this->css, $this->value_start, $this->value_length );

			case WP_CSS_Token_Processor::TOKEN_NUMBER:
				// Numbers are ASCII and have no escapes.
				return substr( $this->css, $this->start, $this->length );

			case WP_CSS_Token_Processor::TOKEN_PERCENTAGE:
				// The value ends before the `%`.
				return substr( $this->css, $this->start, $this->length - 1 );

			case WP_CSS_Token_Processor::TOKEN_DIMENSION:
				// The value ends before the unit.
				return substr( WP_CSS_Token_Processor::decode_range( $this->css, $this->start, $this->length ), 0, -strlen( $this->unit ) );

			default:
				return null;
		}
	}
}

/**
 * CSS API: WP_CSS_Token_Processor class
 *
 * @package WordPress
 * @subpackage CSS-API
 * @since 7.3.0
 */

/**
 * Tokenizes CSS according to the CSS Syntax Level 3 specification.
 *
 * This class follows the algorithm in https://www.w3.org/TR/css-syntax-3/ and
 * exposes a pull-based API so callers can stream over large stylesheets without
 * allocating every token up front. Each call to next_token() advances the cursor
 * and fills in metadata (type, value, raw slice, byte offsets) that the getter
 * methods read.
 *
 * ## Design choices
 *
 * ### On-the-fly normalization
 *
 * The CSS Spec requires the following normalization step:
 *
 * > Replace any U+000D CARRIAGE RETURN (CR) code points, U+000C FORM FEED (FF)
 * > code points, or pairs of U+000D CARRIAGE RETURN (CR) followed by U+000A LINE
 * > FEED (LF) in input by a single U+000A LINE FEED (LF) code point.
 * > Replace any U+0000 NULL or surrogate code points in input with U+FFFD REPLACEMENT
 * > CHARACTER (�).
 *
 * This processor delays normalization as much as possible. That keeps the raw byte
 * positions intact for accurate rewrites; WP_CSS_Token::get_value() normalizes and
 * decodes a token's value when it is asked for.
 * For example, `url(a<NUL>b)` is a URL token whose value is `a�b`, where `<NUL>`
 * means one zero byte in the source. That byte stays in the raw token, so later
 * edits still use byte offsets from the original input.
 *
 * ### No EOF token
 *
 * The EOF token is a CSS parsing concept, not CSS tokenization concept. Therefore,
 * this processor does not produce it.
 *
 * ### UTF-8 handling
 *
 * Only UTF-8 strings are supported. Invalid sequences are replaced with U+FFFD (�)
 * by the maximal subpart rule of the Unicode Standard, section 3.9.6, U+FFFD
 * Substitution of Maximal Subparts.
 *
 * ## Usage
 *
 * Basic iteration:
 *
 * ```php interactive
 * $processor = WP_CSS_Token_Processor::create( 'width: 10px;' );
 * while ( $processor->next_token() ) {
 *     echo $processor->get_token_type() . "\n";
 * }
 * // Outputs:
 * // ident-token
 * // colon-token
 * // whitespace-token
 * // dimension-token
 * // semicolon-token
 * ```
 *
 * Gathering diagnostics with byte offsets:
 *
 * ```php interactive
 * $css       = "color: red;\ncolor: \"re\nd\";";
 * $processor = WP_CSS_Token_Processor::create( $css );
 * while ( $processor->next_token() ) {
 *     if ( WP_CSS_Token_Processor::TOKEN_BAD_STRING === $processor->get_token_type() ) {
 *         echo "Bad string at byte {$processor->get_token_start()}, {$processor->get_token_length()} bytes long.\n";
 *     }
 * }
 * // Outputs: "Bad string at byte 19, 3 bytes long."
 * ```
 *
 * @since 7.3.0
 *
 * @link https://www.w3.org/TR/css-syntax-3/#tokenization
 * @link https://www.unicode.org/versions/Unicode18.0.0/core-spec/chapter-3/#G66453
 */
final class WP_CSS_Token_Processor {
	/**
	 * Token type constants matching the CSS Syntax Level 3 specification.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#tokenization
	 */
	public const TOKEN_WHITESPACE = 'whitespace-token';

	/**
	 * Comment tokens, which open with `/` `*` and close with `*` `/`.
	 *
	 * The specification's tokenizer produces no comment tokens. This processor
	 * does, so callers can find comments by their byte offsets. CSS Syntax
	 * Level 3 §9 allows this:
	 *
	 * > Implementations may preserve the contents of comments and their location in the token stream.
	 * > If they do, this preserved information must have no effect on the parsing step.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#serialization
	 */
	public const TOKEN_COMMENT = 'comment';

	/**
	 * String tokens, such as `"hello"` and `'world'`.
	 *
	 * @see WP_CSS_Token_Processor::TOKEN_BAD_STRING
	 * @link https://www.w3.org/TR/css-syntax-3/#typedef-string-token
	 */
	public const TOKEN_STRING = 'string-token';

	/**
	 * BAD-STRING tokens occur when a string contains an unescaped newline.
	 *
	 * These are valid strings; the last contains an escaped newline:
	 *
	 *     "hello" 'world' "line1\Aline2"
	 *
	 * This string produces a bad-string token, because a literal newline ends it:
	 *
	 *     "hello
	 *     world"
	 *
	 * The processor stops at the newline and produces a bad-string token for error recovery.
	 *
	 * @see WP_CSS_Token_Processor::TOKEN_STRING
	 * @link https://www.w3.org/TR/css-syntax-3/#typedef-bad-string-token
	 */
	public const TOKEN_BAD_STRING = 'bad-string-token';

	/**
	 * Hash tokens, such as `#fff` and `#header`.
	 *
	 * A hash token has an "id" or "unrestricted" type flag.
	 *
	 * @see WP_CSS_Token_Processor::HASH_TOKEN_ID
	 * @see WP_CSS_Token_Processor::HASH_TOKEN_UNRESTRICTED
	 * @link https://www.w3.org/TR/css-syntax-3/#typedef-hash-token
	 */
	public const TOKEN_HASH = 'hash-token';

	/**
	 * Type flag of a hash token whose name would start an identifier, such as `#header`.
	 *
	 * @see WP_CSS_Token_Processor::TOKEN_HASH
	 */
	public const HASH_TOKEN_ID = 'id';

	/**
	 * Type flag of a hash token whose name would not start an identifier, such as `#123`.
	 *
	 * @see WP_CSS_Token_Processor::TOKEN_HASH
	 */
	public const HASH_TOKEN_UNRESTRICTED = 'unrestricted';

	public const TOKEN_DELIM         = 'delim-token';
	public const TOKEN_NUMBER        = 'number-token';
	public const TOKEN_PERCENTAGE    = 'percentage-token';
	public const TOKEN_DIMENSION     = 'dimension-token';
	public const TOKEN_AT_KEYWORD    = 'at-keyword-token';
	public const TOKEN_COLON         = 'colon-token';
	public const TOKEN_SEMICOLON     = 'semicolon-token';
	public const TOKEN_COMMA         = 'comma-token';
	public const TOKEN_LEFT_PAREN    = '(-token';
	public const TOKEN_RIGHT_PAREN   = ')-token';
	public const TOKEN_LEFT_BRACKET  = '[-token';
	public const TOKEN_RIGHT_BRACKET = ']-token';
	public const TOKEN_LEFT_BRACE    = '{-token';
	public const TOKEN_RIGHT_BRACE   = '}-token';
	public const TOKEN_FUNCTION      = 'function-token';

	/**
	 * URL tokens represent unquoted URLs in url() notation.
	 *
	 * For example, `url(image.jpg)` is a URL token.
	 *
	 * Quoted URLs like `url( "https://example.com" )` are handled as a function
	 * token, _not_ a URL token.
	 *
	 * Bad URL tokens are created when invalid characters are encountered in
	 * a URL token.
	 *
	 * @see WP_CSS_Token_Processor::TOKEN_BAD_URL
	 * @see WP_CSS_Token_Processor::TOKEN_FUNCTION
	 * @link https://www.w3.org/TR/css-syntax-3/#typedef-url-token
	 */
	public const TOKEN_URL = 'url-token';

	/**
	 * BAD-URL tokens occur when a URL contains invalid characters.
	 *
	 * Invalid characters include quotes (`"`), apostrophes (`'`) and opening
	 * parentheses (`(`), as in `url(image(.jpg)` or `url(image".jpg)`.
	 *
	 * When detected, the processor consumes everything up to `)` or EOF.
	 * This prevents the bad URL from breaking subsequent tokens.
	 *
	 * @see WP_CSS_Token_Processor::TOKEN_URL
	 * @link https://www.w3.org/TR/css-syntax-3/#typedef-bad-url-token
	 */
	public const TOKEN_BAD_URL = 'bad-url-token';

	/**
	 * Identifier tokens, such as `color`, `margin-top`, `red`,
	 * `inherit`, `--my-var`, `\x-escaped`, `über` (Unicode), etc.
	 *
	 * There are restrictions on the codepoints that start or are contained in
	 * an identifier, and identifiers may contain escape sequences.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#typedef-ident-token
	 */
	public const TOKEN_IDENT = 'ident-token';

	/**
	 * CDC (Comment Delimiter Close) token: `-->`
	 *
	 * Legacy token from when CSS was embedded in HTML `<style>` tags
	 * and needed to be hidden from old browsers using HTML comments:
	 *
	 *     <style>
	 *     <!--
	 *     body { color: red; }
	 *     -->
	 *     </style>
	 *
	 * Modern CSS no longer needs these, but they're preserved for compatibility.
	 * In stylesheets, they're typically treated like whitespace.
	 *
	 * @see WP_CSS_Token_Processor::TOKEN_CDO
	 * @link https://www.w3.org/TR/css-syntax-3/#typedef-cdc-token
	 */
	public const TOKEN_CDC = 'CDC-token';

	/**
	 * CDO (Comment Delimiter Open) token: `<!--`
	 *
	 * Legacy token from when CSS was embedded in HTML `<style>` tags.
	 * TOKEN_CDC describes the HTML comment compatibility.
	 *
	 * @see WP_CSS_Token_Processor::TOKEN_CDC
	 * @link https://www.w3.org/TR/css-syntax-3/#typedef-cdo-token
	 */
	public const TOKEN_CDO = 'CDO-token';

	/**
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string
	 */
	private $css;

	/**
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int
	 */
	private $length = 0;

	/**
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int
	 */
	private $at = 0;

	/**
	 * Byte offset of the first token in the processor's range.
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @var int
	 */
	private $range_start = 0;

	/**
	 * Byte offset at which the processor's range ends.
	 *
	 * The processor produces no token that starts at or after this offset.
	 * A token that starts before it is produced whole, even when it ends
	 * after it.
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @var int
	 */
	private $range_end = 0;

	/**
	 * The type of the current token. One of the self::TOKEN_* constants.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string|null
	 * @phpstan-var self::TOKEN_*|null
	 */
	private $token_type = null;

	/**
	 * The type flag for the current token, if any.
	 *
	 * Hash tokens carry an "id" or "unrestricted" flag. Per CSS Syntax Level 3,
	 * `<number-token>` and `<dimension-token>` have a type flag indicating whether
	 * the number was written as an integer or a number (with decimal point or
	 * exponent). `<percentage-token>` does not have a type flag.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-number
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string|null
	 * @phpstan-var 'id'|'unrestricted'|'integer'|'number'|null
	 */
	private $token_type_flag = null;

	/**
	 * The byte offset at which the current token starts.
	 *
	 * Example:
	 *
	 *     background: url( a.png );
	 *                 ↑
	 *     The url token starts at byte 12.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int|null
	 */
	private $token_starts_at = null;

	/**
	 * The byte length of the current token.
	 *
	 * Example:
	 *
	 *     background: url( a.png );
	 *                 ╰────┬─────╯
	 *     The url token is 12 bytes long.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int|null
	 */
	private $token_length = null;

	/**
	 * The byte offset at which the value of the current token starts.
	 *
	 * It is used for string, url and comment tokens. The value of a string
	 * token excludes its quotes; the value of a url token excludes `url(`, `)`
	 * and the whitespace inside them; the value of a comment excludes its
	 * delimiters. For example:
	 *
	 *     background: url( a.png );
	 *                      ↑
	 *     The url value starts at byte 17.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int|null
	 */
	private $token_value_starts_at = null;

	/**
	 * The byte length of the value of the current token.
	 *
	 * It is used for string, url and comment tokens. For example:
	 *
	 *     background: url( a.png );
	 *                      ╰─┬─╯
	 *     The url value is 5 bytes long.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int|null
	 */
	private $token_value_length = null;

	/**
	 * The current token, created on the first call to get_token().
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var WP_CSS_Token|null
	 */
	private $token = null;

	/**
	 * The unit of the current token, e.g. "px", "em", "deg", etc.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string|null
	 */
	private $token_unit = null;

	/**
	 * Whether the current token ended at its closing delimiter.
	 *
	 * Comment, string, url and bad-url tokens end at `*` `/`, the matching
	 * quote or `)`. If the input ends first, the tokenizer emits the token
	 * with this flag set to false. Other token types have no closing delimiter.
	 *
	 *     color: "red
	 *            ╰─┬╯
	 *     The string token is not terminated: the input ends before the closing quote.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var bool
	 */
	private $token_is_terminated = true;

	/**
	 * Constructor.
	 *
	 * Use create() or create_range_processor() to create a processor.
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @see WP_CSS_Token_Processor::create()
	 * @see WP_CSS_Token_Processor::create_range_processor()
	 *
	 * @param string $css CSS source to tokenize.
	 */
	private function __construct( string $css ) {
		$this->css       = $css;
		$this->length    = strlen( $css );
		$this->range_end = $this->length;
	}

	/**
	 * Creates a processor over a string of CSS.
	 *
	 * The CSS is read as UTF-8. Convert CSS in another encoding to UTF-8 first.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * $processor = WP_CSS_Token_Processor::create( 'width: 10px;' );
	 * $processor->next_token();
	 * echo $processor->get_token_type();
	 * // Outputs: ident-token
	 * ```
	 *
	 * @since 7.3.0
	 *
	 * @param string $css CSS source to tokenize.
	 * @return self The created processor.
	 */
	public static function create( string $css ): self {
		return new self( $css );
	}

	/**
	 * Creates a processor over a byte range of this processor's CSS.
	 *
	 * The new processor reads the same string as this one. Token offsets
	 * index the whole string. The range must lie inside this processor's
	 * range. A processor from create() has the whole string as its range.
	 *
	 * The same bytes tokenized as a string of their own can differ. A `\`
	 * followed by a newline is a delim token, but a `\` at the end of the
	 * input starts an escape:
	 *
	 * ```php interactive
	 * $css       = "--x: a\\\n;";
	 * $processor = WP_CSS_Token_Processor::create( $css );
	 *
	 * // The range covers the bytes `a\`.
	 * $value = $processor->create_range_processor( 5, 2 );
	 * while ( $value->next_token() ) {
	 *     echo $value->get_token_type() . ' at byte ' . $value->get_token_start() . "\n";
	 * }
	 * // Outputs:
	 * // ident-token at byte 5
	 * // delim-token at byte 6
	 *
	 * $alone = WP_CSS_Token_Processor::create( substr( $css, 5, 2 ) );
	 * while ( $alone->next_token() ) {
	 *     echo $alone->get_token_type() . ' at byte ' . $alone->get_token_start() . "\n";
	 * }
	 * // Outputs:
	 * // ident-token at byte 0
	 * ```
	 *
	 * A range of whole component values returns the tokens that start there
	 * when the original string is tokenized. In `f(x)`, both `f(x)` and `x`
	 * are whole component values.
	 *
	 * If a range within the byte bounds breaks these rules, its tokens are
	 * unspecified. Iteration still ends. Each token starts within the range
	 * and ends at or before the end of the string.
	 *
	 * Two ranges that split component values:
	 *
	 *     content: "a;b"; color: red;
	 *                ╰┬╯
	 *     Starts inside the string `"a;b"`. The range reads `;` as a
	 *     semicolon, and its `"` opens a new string through the end of
	 *     the input.
	 *
	 *     width: calc( 1px + 2px );
	 *            ╰───┬───╯
	 *     Ends inside `calc()`. The range includes the function token
	 *     and omits its closing `)`.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#component-value
	 *
	 * @since 7.3.0
	 *
	 * @param int $start  Byte offset where the range begins.
	 * @param int $length Byte length of the range.
	 * @return self|null The created processor, or null when the range is not
	 *                     inside this processor's range.
	 */
	public function create_range_processor( int $start, int $length ): ?self {
		if ( $start < $this->range_start || $length < 0 || $length > $this->range_end - $start ) {
			_doing_it_wrong(
				__METHOD__,
				'The range must lie inside the CSS string and inside the range of the processor that creates it.',
				'7.3.0'
			);
			return null;
		}

		$processor              = new self( $this->css );
		$processor->at          = $start;
		$processor->range_start = $start;
		$processor->range_end   = $start + $length;
		return $processor;
	}

	/**
	 * Moves to the next token in the CSS stream.
	 *
	 * Implements the main tokenization loop, consuming the next token from the input stream.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-token
	 *
	 * @since 7.3.0
	 *
	 * @return bool Whether a token was found.
	 *
	 * @phpstan-impure
	 */
	public function next_token(): bool {
		$this->after_token();

		// Stop at a token that starts at or after the end of the range.
		if ( $this->at >= $this->range_end ) {
			return false;
		}

		/*
		 * CSS comments. The specification does not produce comment tokens; this
		 * processor does.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#consume-comment
		 */
		if (
			$this->at + 1 < $this->length &&
			'/' === $this->css[ $this->at ] &&
			'*' === $this->css[ $this->at + 1 ]
		) {
			$this->token_type            = self::TOKEN_COMMENT;
			$this->token_starts_at       = $this->at;
			$this->token_value_starts_at = $this->at + 2;

			$end = strpos( $this->css, '*/', $this->at + 2 );
			if ( false === $end ) {
				// The comment runs to the end of the input.
				$this->token_is_terminated = false;
				$this->at                  = $this->length;
				$value_ends_at             = $this->length;
			} else {
				$this->at      = $end + 2;
				$value_ends_at = $end;
			}
			$this->token_length       = $this->at - $this->token_starts_at;
			$this->token_value_length = $value_ends_at - $this->token_value_starts_at;
			return true;
		}

		/*
		 * Whitespace tokens.
		 *
		 * The spec defines U+000A LINE FEED, U+0009 CHARACTER TABULATION, and U+0020 SPACE as whitespace.
		 * In addition, U+000D CARRIAGE RETURN and U+000C FORM FEED are handled here, which the preprocessing
		 * phase would convert to U+000A LINE FEED.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#newline
		 * @link https://www.w3.org/TR/css-syntax-3/#whitespace
		 */
		$whitespace_length = strspn( $this->css, "\t\n\f\r ", $this->at );
		if ( $whitespace_length > 0 ) {
			$this->token_type      = self::TOKEN_WHITESPACE;
			$this->token_length    = $whitespace_length;
			$this->token_starts_at = $this->at;
			$this->at             += $whitespace_length;
			return true;
		}

		/*
		 * String tokens with either " or ' as delimiters.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#consume-string-token
		 */
		if ( '"' === $this->css[ $this->at ] || "'" === $this->css[ $this->at ] ) {
			return $this->consume_string();
		}

		$char                  = $this->css[ $this->at ];
		$this->token_starts_at = $this->at;

		/*
		 * U+0023 NUMBER SIGN (#)
		 *
		 * A hash token is created when # is followed by an ident code point or valid escape.
		 * This is commonly used for hex colors (#fff) or ID selectors (#header).
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#consume-token
		 */
		if ( '#' === $char ) {
			if ( $this->at + 1 < $this->length ) {
				if (
					$this->consume_ident_codepoint( $this->at + 1 ) > 0 ||
					// The next two input code points are a valid escape.
					self::is_valid_escape( $this->css, $this->at + 1 )
				) {
					// Create a <hash-token>.
					++$this->at;

					// > If the next 3 input code points would start an ident sequence,
					// > set the <hash-token>'s type flag to "id".
					$this->token_type_flag = $this->check_if_3_code_points_start_an_ident_sequence( $this->at )
						? self::HASH_TOKEN_ID
						: self::HASH_TOKEN_UNRESTRICTED;

					// Consume an ident sequence, and set the <hash-token>'s value to the returned string.
					$this->consume_ident_sequence();
					$this->token_type   = self::TOKEN_HASH;
					$this->token_length = $this->at - $this->token_starts_at;
					return true;
				}
			}
			// Otherwise, return a <delim-token> with its value set to the current input code point.
			++$this->at;
			$this->token_type   = self::TOKEN_DELIM;
			$this->token_length = 1;
			return true;
		}

		/*
		 * Simple single-byte tokens
		 *
		 * These characters form their own tokens when encountered.
		 * Note: ( tokens here are not function tokens - those are handled
		 * in consume_ident_like() when ( follows an identifier.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#tokenization
		 */
		$simple = array(
			'(' => self::TOKEN_LEFT_PAREN,
			')' => self::TOKEN_RIGHT_PAREN,
			',' => self::TOKEN_COMMA,
			':' => self::TOKEN_COLON,
			';' => self::TOKEN_SEMICOLON,
			'[' => self::TOKEN_LEFT_BRACKET,
			']' => self::TOKEN_RIGHT_BRACKET,
			'{' => self::TOKEN_LEFT_BRACE,
			'}' => self::TOKEN_RIGHT_BRACE,
		);
		if ( isset( $simple[ $char ] ) ) {
			++$this->at;
			$this->token_type   = $simple[ $char ];
			$this->token_length = 1;
			return true;
		}

		/*
		 * U+0040 COMMERCIAL AT (@)
		 *
		 * An at-keyword is @ followed by an identifier, used for at-rules like
		 * @media, @import, @keyframes, etc.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#consume-token
		 */
		if ( '@' === $char ) {
			++$this->at;
			// If the next 3 input code points after the @ would start an ident sequence,
			// consume an ident sequence, create an <at-keyword-token> with its value set to the returned value,
			// and return it.
			if ( $this->check_if_3_code_points_start_an_ident_sequence( $this->at ) ) {
				$this->consume_ident_sequence();
				$this->token_type   = self::TOKEN_AT_KEYWORD;
				$this->token_length = $this->at - $this->token_starts_at;
				return true;
			} else {
				// Otherwise, return a <delim-token> with its value set to the current input code point.
				$this->token_type   = self::TOKEN_DELIM;
				$this->token_length = 1;
				return true;
			}
		}

		/*
		 * Numbers start with digits, the plus sign, minus sign, and decimal point.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#starts-with-a-number
		 */
		if ( $this->would_next_3_code_points_start_a_number() ) {
			return $this->consume_numeric();
		}

		/*
		 * U+002D HYPHEN-MINUS (-)
		 */
		if ( '-' === $char ) {
			// This case is covered above:
			// > If the input stream starts with a number.

			/*
			 * If followed by another hyphen and `>`, this is a CDC token (`-->`).
			 *
			 * Comment Delimiter Close - legacy HTML comment syntax in CSS.
			 *
			 * @link https://www.w3.org/TR/css-syntax-3/#CDC-token-diagram
			 */
			if (
				$this->at + 2 < $this->length &&
				'-' === $this->css[ $this->at + 1 ] &&
				'>' === $this->css[ $this->at + 2 ]
			) {
				// Consume them and return a <CDC-token>.
				$this->at          += 3;
				$this->token_type   = self::TOKEN_CDC;
				$this->token_length = 3;
				return true;
			}

			// Otherwise, if the input stream starts with an ident sequence,
			// reconsume the current input code point, consume an ident-like
			// token, and return it.
			if ( $this->check_if_3_code_points_start_an_ident_sequence( $this->at ) ) {
				return $this->consume_ident_like();
			}

			// Otherwise, return a <delim-token> with its value set to the current input code point.
			++$this->at;
			$this->token_type   = self::TOKEN_DELIM;
			$this->token_length = 1;
			return true;
		}

		/*
		 * U+003C LESS-THAN SIGN (<)
		 * If followed by `!--`, this is a CDO token (`<!--`).
		 *
		 * Comment Delimiter Open - legacy HTML comment syntax in CSS.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#CDO-token-diagram
		 */
		if ( '<' === $char && $this->at + 3 < $this->length &&
			'!' === $this->css[ $this->at + 1 ] &&
			'-' === $this->css[ $this->at + 2 ] &&
			'-' === $this->css[ $this->at + 3 ] ) {
			// Consume them and return a <CDO-token>.
			$this->at          += 4;
			$this->token_type   = self::TOKEN_CDO;
			$this->token_length = 4;
			return true;
		}

		/*
		 * Ident-start code point
		 *
		 * If the input stream starts with an ident sequence, reconsume the current
		 * input code point, consume an ident-like token, and return it.
		 *
		 * Could be an identifier, function, or url() token.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#consume-ident-like-token
		 */
		if ( $this->check_if_3_code_points_start_an_ident_sequence( $this->at ) ) {
			return $this->consume_ident_like();
		}

		/*
		 * Delim token (delimiter)
		 *
		 * Any code point that doesn't match above rules becomes a delim token.
		 * Handle multi-byte UTF-8 characters properly.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#typedef-delim-token
		 */
		if ( ord( $char ) >= 0x80 ) {
			$new_at         = $this->at;
			$invalid_length = 0;
			if ( 1 !== _wp_scan_utf8( $this->css, $new_at, $invalid_length, null, 1 ) ) {
				/*
				 * The bytes at the cursor are not a valid UTF-8 sequence. Skip the
				 * $invalid_length bytes of the maximal subpart; decoding replaces them
				 * with U+FFFD.
				 */
				$matched_bytes = $invalid_length;
			} else {
				$matched_bytes = $new_at - $this->at;
			}

			$this->at          += $matched_bytes;
			$this->token_type   = self::TOKEN_DELIM;
			$this->token_length = $matched_bytes;
			return true;
		}

		// Single ASCII delim.
		++$this->at;
		$this->token_type   = self::TOKEN_DELIM;
		$this->token_length = 1;
		return true;
	}

	/**
	 * Gets the current token.
	 *
	 * The token keeps its values after the processor moves on, so callers can
	 * collect tokens and read them later. Calls for the same token return the
	 * same object.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * $processor = WP_CSS_Token_Processor::create( 'a "b"' );
	 * $tokens    = array();
	 * while ( $processor->next_token() ) {
	 *     $tokens[] = $processor->get_token();
	 * }
	 * echo $tokens[2]->get_value();
	 * // Outputs: "b"
	 * ```
	 *
	 * @since 7.3.0
	 *
	 * @return WP_CSS_Token|null The current token, or null before the first
	 *                           token and after the last.
	 */
	public function get_token(): ?WP_CSS_Token {
		if ( null === $this->token_type ) {
			return null;
		}

		if ( null === $this->token ) {
			$this->token = new WP_CSS_Token(
				$this->css,
				$this->token_type,
				$this->token_starts_at,
				$this->token_length,
				$this->token_type_flag,
				$this->token_unit,
				$this->token_value_starts_at,
				$this->token_value_length,
				$this->token_is_terminated
			);
		}

		return $this->token;
	}

	/**
	 * Gets the current token type.
	 *
	 * @since 7.3.0
	 *
	 * @return string|null
	 * @phpstan-return self::TOKEN_*|null
	 */
	public function get_token_type(): ?string {
		return $this->token_type;
	}

	/**
	 * Gets the byte offset at which the current token starts.
	 *
	 * @since 7.3.0
	 *
	 * @return int|null
	 */
	public function get_token_start(): ?int {
		return $this->token_starts_at;
	}

	/**
	 * Gets the byte length of the current token.
	 *
	 * @since 7.3.0
	 *
	 * @return int|null
	 */
	public function get_token_length(): ?int {
		return $this->token_length;
	}

	/**
	 * Clears token state between tokens.
	 *
	 * @since 7.3.0
	 * @ignore
	 */
	private function after_token(): void {
		$this->token_type            = null;
		$this->token_type_flag       = null;
		$this->token_starts_at       = null;
		$this->token_length          = null;
		$this->token                 = null;
		$this->token_unit            = null;
		$this->token_is_terminated   = true;
		$this->token_value_starts_at = null;
		$this->token_value_length    = null;
	}

	/**
	 * Consumes a string token.
	 *
	 * Strings are quoted with either " or ' and can contain escape sequences.
	 * Newlines inside strings (without escaping) make the string invalid.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-string-token
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return bool
	 */
	private function consume_string(): bool {
		// Initially create a <string-token> with its value set to the empty string.
		$this->token_starts_at = $this->at;
		$ending_char           = $this->css[ $this->at ];

		// Skip past the opening quote.
		++$this->at;
		$value_starts_at = $this->at;

		// Characters that need special handling: the ending quote, newlines, backslashes.
		$special_chars = "'" === $ending_char ? "'\n\f\r\\" : "\"\n\f\r\\";

		while ( $this->at < $this->length ) {
			// Consume normal characters up to the next special character.
			$normal_len = strcspn( $this->css, $special_chars, $this->at );
			if ( $normal_len > 0 ) {
				$this->at += $normal_len;
			}

			if ( $this->at >= $this->length ) {
				break; // EOF.
			}

			$char = $this->css[ $this->at ];
			switch ( $char ) {
				case $ending_char:
					// Ending quote.
					// Return the <string-token>.
					++$this->at;
					$this->token_type            = self::TOKEN_STRING;
					$this->token_length          = $this->at - $this->token_starts_at;
					$this->token_value_starts_at = $value_starts_at;
					$this->token_value_length    = $this->at - $value_starts_at - 1;
					return true;

				case "\n":
				case "\f":
				case "\r":
					/*
					 * Newline.
					 *
					 * This is a parse error. Reconsume the current input code point,
					 * create a <bad-string-token>, and return it.
					 *
					 * Unescaped newlines are not allowed in strings. To include a newline,
					 * it must be escaped as \A or the string must end and a new one begin.
					 *
					 * @link https://www.w3.org/TR/css-syntax-3/#consume-string-token
					 */
					$this->token_type            = self::TOKEN_BAD_STRING;
					$this->token_length          = $this->at - $this->token_starts_at;
					$this->token_value_starts_at = $value_starts_at;
					$this->token_value_length    = $this->at - $value_starts_at;
					return true;

				case '\\':
					// U+005C REVERSE SOLIDUS (\)
					// If the next input code point is EOF, do nothing.
					++$this->at;
					if ( $this->at >= $this->length ) {
						// Backslash-EOF: do nothing, just consume the backslash.
						continue 2;
					}

					// Otherwise, if the next input code point is a newline, consume it.
					$next = $this->css[ $this->at ];
					if ( "\n" === $next || "\f" === $next ) {
						++$this->at;
						continue 2;
					} elseif ( "\r" === $next ) {
						++$this->at;
						// Handle \r\n as a single newline.
						if ( $this->at < $this->length && "\n" === $this->css[ $this->at ] ) {
							++$this->at;
						}
						continue 2;
					}

					// Otherwise, (the stream starts with a valid escape) consume an escaped
					// code point (just to advance position, don't store the result).
					self::decode_escape_at( $this->css, $this->at, $matched_bytes );
					$this->at += $matched_bytes;
					continue 2;

				default:
					_doing_it_wrong( __METHOD__, 'Unexpected character in string: ' . $char, '7.3.0' );
					break;
			}
		}

		// EOF
		// This is a parse error. Return the <string-token>.
		$this->token_type            = self::TOKEN_STRING;
		$this->token_is_terminated   = false;
		$this->token_length          = $this->at - $this->token_starts_at;
		$this->token_value_starts_at = $value_starts_at;
		$this->token_value_length    = $this->at - $value_starts_at;
		return true;
	}

	/**
	 * Consumes a numeric token (number, percentage, dimension).
	 *
	 * Numbers can be integers or decimals, with optional sign and exponent.
	 * They can be followed by % (percentage) or an identifier (dimension).
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-numeric-token
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-number
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return bool
	 */
	private function consume_numeric(): bool {
		// Consume a number and let number be the result.
		// The type flag defaults to "integer".
		$number_type = 'integer';

		// If the next input code point is U+002B PLUS SIGN (+) or U+002D HYPHEN-MINUS (-),
		// consume it and append it to repr.
		if ( '+' === $this->css[ $this->at ] || '-' === $this->css[ $this->at ] ) {
			++$this->at;
		}

		// While the next input code point is a digit, consume it and append it to repr.
		$digits = strspn( $this->css, '0123456789', $this->at );
		if ( $digits > 0 ) {
			$this->at += $digits;
		}

		// If the next 2 input code points are U+002E FULL STOP (.) followed by a digit, then.
		if (
			$this->at + 1 < $this->length &&
			'.' === $this->css[ $this->at ] &&
			$this->css[ $this->at + 1 ] >= '0' &&
			$this->css[ $this->at + 1 ] <= '9'
		) {
			// Consume them.
			++$this->at;
			// Set type to "number".
			$number_type = 'number';
			// While the next input code point is a digit, consume it and append it to repr.
			$digits = strspn( $this->css, '0123456789', $this->at );
			if ( $digits > 0 ) {
				$this->at += $digits;
			}
		}

		// If the next 2 or 3 input code points are U+0045 LATIN CAPITAL LETTER E (E)
		// or U+0065 LATIN SMALL LETTER E (e), optionally followed by U+002D HYPHEN-MINUS (-)
		// or U+002B PLUS SIGN (+), followed by a digit, then.
		if ( $this->at < $this->length ) {
			$e = $this->css[ $this->at ];
			if ( 'e' === $e || 'E' === $e ) {
				$save_pos = $this->at;
				++$this->at;
				$has_exp = false;

				if ( $this->at < $this->length ) {
					$next = $this->css[ $this->at ];
					if ( ( '+' === $next || '-' === $next ) && $this->at + 1 < $this->length &&
						$this->css[ $this->at + 1 ] >= '0' && $this->css[ $this->at + 1 ] <= '9' ) {
						// Consume them.
						++$this->at;
						$has_exp = true;
					} elseif ( $next >= '0' && $next <= '9' ) {
						$has_exp = true;
					}
				}

				if ( $has_exp ) {
					// Set type to "number".
					$number_type = 'number';
					// While the next input code point is a digit, consume it and append it to repr.
					$digits = strspn( $this->css, '0123456789', $this->at );
					if ( $digits > 0 ) {
						$this->at += $digits;
					}
				} else {
					$this->at = $save_pos;
				}
			}
		}

		/*
		 * This is the end of spec section 4.3.12. Consume a number.
		 * The rest follows section 4.3.3. Consume a numeric token.
		 *
		 * @link https://www.w3.org/TR/css-syntax-3/#consume-numeric-token
		 */

		// If the next 3 input code points would start an ident sequence, then.
		if ( $this->check_if_3_code_points_start_an_ident_sequence( $this->at ) ) {
			// Create a <dimension-token> with the same value and type flag as number,
			// and a unit set initially to the empty string.
			// Consume an ident sequence. Set the <dimension-token>'s unit to the returned value.
			$unit_starts_at = $this->at;
			$this->consume_ident_sequence();
			$this->token_unit      = self::decode_range( $this->css, $unit_starts_at, $this->at - $unit_starts_at );
			$this->token_type      = self::TOKEN_DIMENSION;
			$this->token_type_flag = $number_type;
			$this->token_length    = $this->at - $this->token_starts_at;
			return true;
		}

		// Otherwise, if the next input code point is U+0025 PERCENTAGE SIGN (%), consume it.
		// Create a <percentage-token> with the same value as number, and return it.
		// Note: percentage tokens do not have a type flag per spec.
		if ( $this->at < $this->length && '%' === $this->css[ $this->at ] ) {
			++$this->at;
			$this->token_type   = self::TOKEN_PERCENTAGE;
			$this->token_length = $this->at - $this->token_starts_at;
			return true;
		}

		// Otherwise, create a <number-token> with the same value and type flag as number, and return it.
		$this->token_type      = self::TOKEN_NUMBER;
		$this->token_type_flag = $number_type;
		$this->token_length    = $this->at - $this->token_starts_at;
		return true;
	}

	/**
	 * Consumes an ident-like token (function, url, ident).
	 *
	 * After consuming an identifier, checks if it's followed by '(' to determine
	 * if it's a function or url() token, otherwise it's a plain identifier.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-ident-like-token
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return bool
	 */
	private function consume_ident_like(): bool {
		// Consume an ident sequence, and let string be the result.
		$ident_start = $this->at;
		$this->consume_ident_sequence();

		// If string's value is an ASCII case-insensitive match for "url",
		// and the next input code point is U+0028 LEFT PARENTHESIS (().
		if (
			$this->at < $this->length &&
			'(' === $this->css[ $this->at ] &&
			0 === strcasecmp( self::decode_range( $this->css, $ident_start, $this->at - $ident_start ), 'url' )
		) {
			// Consume it.
			++$this->at;

			// While the next two input code points are whitespace, consume the next input code point.
			$ws_len = strspn( $this->css, "\t\n\f\r ", $this->at );

			// If the next one or two input code points are U+0022 QUOTATION MARK ("),
			// U+0027 APOSTROPHE ('), or whitespace followed by U+0022 QUOTATION MARK (")
			// or U+0027 APOSTROPHE (').
			if ( $this->at + $ws_len < $this->length ) {
				$next = $this->css[ $this->at + $ws_len ];
				if ( '"' === $next || "'" === $next ) {
					// then create a <function-token> with its value set to string and return it.
					$this->token_type   = self::TOKEN_FUNCTION;
					$this->token_length = $this->at - $this->token_starts_at;
					return true;
				}
			}

			// Otherwise, consume a url token, and return it.
			$this->at += $ws_len;
			return $this->consume_url();
		}

		// Otherwise, if the next input code point is U+0028 LEFT PARENTHESIS (().
		if ( $this->at < $this->length && '(' === $this->css[ $this->at ] ) {
			// Consume it.
			++$this->at;
			// Create a <function-token> with its value set to string and return it.
			$this->token_type   = self::TOKEN_FUNCTION;
			$this->token_length = $this->at - $this->token_starts_at;
			return true;
		}

		// Otherwise, create an <ident-token> with its value set to string and return it.
		$this->token_type   = self::TOKEN_IDENT;
		$this->token_length = $this->at - $this->token_starts_at;
		return true;
	}

	/**
	 * Consumes a url token.
	 *
	 * URL tokens can contain unquoted URLs with escape sequences but not quotes,
	 * parentheses, or certain control characters. Invalid characters create a
	 * bad-url token.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-url-token
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return bool
	 */
	private function consume_url(): bool {
		// Initially create a <url-token> with its value set to the empty string.
		// Consume as much whitespace as possible.
		$this->at += strspn( $this->css, "\t\n\f\r ", $this->at );

		$value_starts_at = $this->at;

		// Repeatedly consume the next input code point from the stream.
		while ( $this->at < $this->length ) {
			// These ASCII bytes need no special handling in an unquoted URL.
			$this->at += strspn( $this->css, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-._~:/?#[]@!$&*+,;=%', $this->at );
			if ( $this->at >= $this->length ) {
				break;
			}

			// U+0029 RIGHT PARENTHESIS ())
			// Return the <url-token>.
			if ( ')' === $this->css[ $this->at ] ) {
				++$this->at;
				$this->token_type            = self::TOKEN_URL;
				$this->token_length          = $this->at - $this->token_starts_at;
				$this->token_value_starts_at = $value_starts_at;
				$this->token_value_length    = $this->at - $value_starts_at - 1;
				return true;
			}

			// whitespace
			// Consume as much whitespace as possible. If the next input code point is
			// U+0029 RIGHT PARENTHESIS ()) or EOF, consume it and return the <url-token>
			// (if EOF was encountered, this is a parse error); otherwise, consume the
			// remnants of a bad url, create a <bad-url-token>, and return it.
			$ws_len = strspn( $this->css, "\t\n\f\r ", $this->at );
			if ( $ws_len > 0 ) {
				$value_ends_at = $this->at;
				$this->at     += $ws_len;
				// Accept either ) or EOF after whitespace.
				if ( $this->at >= $this->length ) {
					// EOF is a parse error, but the <url-token> is still returned.
					$this->token_type            = self::TOKEN_URL;
					$this->token_is_terminated   = false;
					$this->token_length          = $this->at - $this->token_starts_at;
					$this->token_value_starts_at = $value_starts_at;
					$this->token_value_length    = $value_ends_at - $value_starts_at;
					return true;
				}

				if ( ')' === $this->css[ $this->at ] ) {
					// Skip the closing parenthesis and return the <url-token>.
					++$this->at;
					$this->token_type            = self::TOKEN_URL;
					$this->token_length          = $this->at - $this->token_starts_at;
					$this->token_value_starts_at = $value_starts_at;
					$this->token_value_length    = $value_ends_at - $value_starts_at;
					return true;
				}

				return $this->consume_remnants_of_bad_url();
			}

			// These codepoints trigger a parse error.
			$byte = ord( $this->css[ $this->at ] );
			if (
				'"' === $this->css[ $this->at ] ||
				"'" === $this->css[ $this->at ] ||
				'(' === $this->css[ $this->at ] ||

				// NUL becomes U+FFFD during CSS preprocessing, so it is valid here.
				// Keep its source byte for offsets; decode_range() replaces it when
				// the caller reads the value. Other non-printable controls stay invalid.
				( $byte >= 0x01 && $byte <= 0x08 ) ||

				// Line Tabulation.
				0x0B === $byte ||

				// Control characters.
				( $byte >= 0x000E && $byte <= 0x001F ) ||

				// Delete.
				0x7F === $byte
			) {
				// Consume the remnants of a bad url,
				// create a <bad-url-token>, and return it.
				return $this->consume_remnants_of_bad_url();
			}

			// U+005C REVERSE SOLIDUS (\)
			// If the stream starts with a valid escape, consume an escaped code point.
			if ( '\\' === $this->css[ $this->at ] ) {
				if ( self::is_valid_escape( $this->css, $this->at ) ) {
					++$this->at;
					self::decode_escape_at( $this->css, $this->at, $matched_bytes );
					$this->at += $matched_bytes;
					continue;
				}
				// Otherwise, this is a parse error. Consume the remnants of a bad url,
				// create a <bad-url-token>, and return it.
				return $this->consume_remnants_of_bad_url();
			}

			$at             = $this->at;
			$invalid_length = 0;
			if ( 1 !== _wp_scan_utf8( $this->css, $at, $invalid_length, null, 1 ) ) {
				/*
				 * The bytes at the cursor are not a valid UTF-8 sequence. Skip the
				 * $invalid_length bytes of the maximal subpart; decoding replaces them
				 * with U+FFFD.
				 */
				$this->at += $invalid_length;
			} else {
				$this->at = $at;
			}
		}

		// EOF
		// This is a parse error. Return the <url-token>.
		$this->token_type            = self::TOKEN_URL;
		$this->token_is_terminated   = false;
		$this->token_length          = $this->at - $this->token_starts_at;
		$this->token_value_starts_at = $value_starts_at;
		$this->token_value_length    = $this->at - $value_starts_at;
		return true;
	}

	/**
	 * Finishes a bad url token by consuming remnants.
	 *
	 * When an invalid character is encountered in a URL, the remainder of
	 * the URL up to the closing `)` or EOF is consumed.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-remnants-of-bad-url
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return bool
	 */
	private function consume_remnants_of_bad_url(): bool {
		// Set to true when a `)` ends the token.
		$this->token_is_terminated = false;

		while ( $this->at < $this->length ) {
			$this->at += strcspn( $this->css, ')\\', $this->at );

			if ( $this->at >= $this->length ) {
				break;
			}

			if ( '\\' === $this->css[ $this->at ] ) {
				++$this->at;
				if ( self::is_valid_escape( $this->css, $this->at - 1 ) ) {
					self::decode_escape_at( $this->css, $this->at, $matched_bytes );
					$this->at += $matched_bytes;
					continue;
				}
			} elseif ( ')' === $this->css[ $this->at ] ) {
				++$this->at;
				$this->token_is_terminated = true;
				break;
			}
		}

		$this->token_type   = self::TOKEN_BAD_URL;
		$this->token_length = $this->at - $this->token_starts_at;
		return true;
	}

	/**
	 * Consumes an identifier sequence.
	 *
	 * Identifiers can contain letters, digits, hyphens, underscores, non-ASCII
	 * characters, and escape sequences. Null bytes are replaced with U+FFFD.
	 *
	 * Advances the cursor past the sequence; the caller decodes the bytes.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-name
	 *
	 * @since 7.3.0
	 * @ignore
	 */
	private function consume_ident_sequence(): void {
		while ( $this->at < $this->length ) {
			// Digits can continue an identifier even when they cannot start one.
			$this->at += strspn( $this->css, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-_', $this->at );
			if ( $this->at >= $this->length ) {
				break;
			}

			$codepoint_bytes = $this->consume_ident_codepoint( $this->at );
			if ( $codepoint_bytes > 0 ) {
				$this->at += $codepoint_bytes;
				continue;
			}

			if ( self::is_valid_escape( $this->css, $this->at ) ) {
				++$this->at;

				self::decode_escape_at( $this->css, $this->at, $matched_bytes );
				$this->at += $matched_bytes;
				continue;
			}

			break;
		}
	}

	/**
	 * Ident-start code point
	 *     A letter, a non-ASCII code point, or U+005F LOW LINE (_).
	 *
	 * Ident code point
	 *     An ident-start code point, a digit, or U+002D HYPHEN-MINUS (-).
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#ident-start-code-point
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return int The number of bytes consumed.
	 */
	private function consume_ident_codepoint( $at ): int {
		// ident code points.
		if ( ( $this->css[ $at ] >= '0' && $this->css[ $at ] <= '9' ) ||
			'-' === $this->css[ $at ] ) {
			return 1;
		}

		return $this->consume_ident_start_codepoint( $at );
	}

	/**
	 * Ident-start code point
	 *     A letter, a non-ASCII code point, or U+005F LOW LINE (_).
	 *
	 * Ident code point
	 *     An ident-start code point, a digit, or U+002D HYPHEN-MINUS (-).
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#ident-start-code-point
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return int The number of bytes consumed.
	 */
	private function consume_ident_start_codepoint( $at ): int {
		if ( $at >= $this->length ) {
			return 0;
		}

		// ASCII codepoints.
		if ( ( $this->css[ $at ] >= 'A' && $this->css[ $at ] <= 'Z' ) ||
			( $this->css[ $at ] >= 'a' && $this->css[ $at ] <= 'z' ) ||
			'_' === $this->css[ $at ] ) {
			return 1;
		}

		// Special case for null bytes – they are replaced with U+FFFD during preprocessing.
		if ( "\x00" === $this->css[ $at ] ) {
			return 1;
		}

		// Other ASCII code points do not start an identifier.
		if ( $this->css[ $at ] < "\x80" ) {
			return 0;
		}

		$new_at         = $at;
		$invalid_length = 0;
		if ( 1 !== _wp_scan_utf8( $this->css, $new_at, $invalid_length, null, 1 ) ) {
			/*
			 * The bytes at $at are not a valid UTF-8 sequence. Their maximal subpart
			 * of $invalid_length bytes counts as one code point; decoding replaces it
			 * with U+FFFD.
			 */
			return $invalid_length;
		}

		$codepoint_byte_length = $new_at - $at;
		$codepoint             = self::utf8_ord( substr( $this->css, $at, $codepoint_byte_length ) );
		if ( $codepoint >= 0x80 ) {
			return $codepoint_byte_length;
		}
		return 0;
	}

	/**
	 * Decodes and normalizes ident-like or string CSS values from a byte range.
	 *
	 * The cursor and WP_CSS_Token both decode with this method.
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @param string $css            CSS source the offsets index.
	 * @param int    $start          Start byte offset.
	 * @param int    $length         Length of the substring to decode.
	 * @param bool   $string_escapes Optional, default false. When true, apply additional escape
	 *                               rules that apply only to string tokens.
	 * @return string Decoded and normalized string.
	 */
	public static function decode_range( string $css, int $start, int $length, bool $string_escapes = false ): string {
		// Fast path: check if any processing is needed.
		$slice         = wp_scrub_utf8( substr( $css, $start, $length ) );
		$special_chars = "\\\r\f\x00";
		if ( false === strpbrk( $slice, $special_chars ) ) {
			// No special chars - return raw substring (almost zero allocations).
			return $slice;
		}

		// Slow path: build decoded string (one allocation).
		$decoded = '';
		$at      = $start;
		$end     = $start + $length;

		while ( $at < $end ) {
			// Find next special character within the token boundary.
			$normal_len = strcspn( $css, $special_chars, $at, $end - $at );
			if ( $normal_len > 0 ) {
				$decoded .= wp_scrub_utf8( substr( $css, $at, $normal_len ) );
				$at      += $normal_len;
			}

			if ( $at >= $end ) {
				break;
			}

			$char = $css[ $at ];

			// Handle escapes (if enabled).
			if ( '\\' === $char ) {
				if ( $string_escapes ) {
					if ( $at + 1 >= $end ) {
						// Backslash-EOF: consume the backslash and stop.
						++$at;
						continue;
					}

					$next = $css[ $at + 1 ];
					if ( "\n" === $next || "\f" === $next ) {
						// Backslash followed by LF or FF is a string line continuation.
						$at += 2;
						continue;
					}

					if ( "\r" === $next ) {
						// Backslash followed by CR or CRLF is a string line continuation.
						$at += 2;
						if ( $at < $end && "\n" === $css[ $at ] ) {
							++$at;
						}
						continue;
					}
				}

				if ( self::is_valid_escape( $css, $at ) ) {
					++$at;
					$decoded .= self::decode_escape_at( $css, $at, $bytes_consumed );
					$at      += $bytes_consumed;
					continue;
				}
				// Invalid escape - consume the backslash and keep going.
				$decoded .= '\\';
				++$at;
				continue;
			}

			// CSS normalization: \r\n, \r, and \f all become \n.
			if ( "\r" === $char ) {
				$decoded .= "\n";
				++$at;
				// Handle \r\n as single newline.
				if ( $at < $end && "\n" === $css[ $at ] ) {
					++$at;
				}
				continue;
			}

			if ( "\f" === $char ) {
				$decoded .= "\n";
				++$at;
				continue;
			}

			// Null bytes become U+FFFD.
			if ( "\x00" === $char ) {
				$decoded .= "\u{FFFD}";
				++$at;
				continue;
			}
		}

		return $decoded;
	}

	/**
	 * Applies CSS input preprocessing to a byte range without decoding escapes.
	 *
	 * CR, CRLF and FF become LF, and NUL and invalid UTF-8 become U+FFFD.
	 * Comments are read with this method because they contain no escapes.
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @param string $css    CSS source the offsets index.
	 * @param int    $start  Start byte offset.
	 * @param int    $length Length of the substring to preprocess.
	 * @return string Preprocessed string.
	 */
	public static function preprocess_range( string $css, int $start, int $length ): string {
		return strtr(
			wp_scrub_utf8( substr( $css, $start, $length ) ),
			array(
				"\r\n" => "\n",
				"\r"   => "\n",
				"\f"   => "\n",
				"\0"   => "\u{FFFD}",
			)
		);
	}

	/**
	 * Decodes an escape sequence starting at the given offset.
	 *
	 * Escape sequences are backslash followed by 1-6 hex digits (with optional
	 * trailing whitespace) or any other character. Invalid code points are
	 * replaced with U+FFFD.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-escaped-code-point
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $css             CSS source.
	 * @param int    $offset          Byte offset (should point to the character after the backslash).
	 * @param int    &$bytes_consumed Output parameter: number of bytes consumed.
	 * @return string The decoded character(s).
	 */
	private static function decode_escape_at( string $css, int $offset, &$bytes_consumed ): string {
		$css_length = strlen( $css );

		// This method assumes the U+005C REVERSE SOLIDUS (\) has already been consumed
		// and the next input code point has already been verified to be part of a valid
		// escape sequence.
		$at = $offset;

		// EOF.
		if ( $at >= $css_length ) {
			// This is a parse error. Return U+FFFD REPLACEMENT CHARACTER (�).
			$bytes_consumed = 0;
			return "\u{FFFD}";
		}

		// Hex digits (CSS spec allows at most 6).
		$hex_len = strspn( $css, '0123456789ABCDEFabcdef', $at, 6 );
		if ( $hex_len > 0 ) {
			$hex = substr( $css, $at, $hex_len );
			$at += $hex_len;

			// If the next input code point is whitespace, consume it as well.
			if ( $at < $css_length ) {
				$next = $css[ $at ];
				if ( "\t" === $next || "\n" === $next || "\f" === $next || ' ' === $next ) {
					++$at;
				} elseif ( "\r" === $next ) {
					++$at;
					// Handle \r\n as a single whitespace – the preprocessing phase would replace \r\n with \n.
					if ( $at < $css_length && "\n" === $css[ $at ] ) {
						++$at;
					}
				}
			}

			$bytes_consumed = $at - $offset;
			$code_point     = hexdec( $hex );
			if (
				$code_point <= 0 ||
				( $code_point >= 0xD800 && $code_point <= 0xDFFF ) ||
				$code_point > 0x10FFFF
			) {
				return "\u{FFFD}";
			}

			// Convert the hex digits to a UTF-8 string.
			return WP_HTML_Decoder::code_point_to_utf8_bytes( $code_point );
		}

		// Anything else.
		// Return the current input code point.
		// Null bytes are replaced with U+FFFD during preprocessing.
		if ( "\x00" === $css[ $at ] ) {
			$bytes_consumed = 1;
			return "\u{FFFD}";
		}

		$new_at         = $at;
		$invalid_length = 0;
		if ( 1 !== _wp_scan_utf8( $css, $new_at, $invalid_length, null, 1 ) ) {
			// Consume the invalid subpart and return U+FFFD.
			$bytes_consumed = $invalid_length;
			return "\u{FFFD}";
		}

		$bytes_consumed = $new_at - $at;
		return substr( $css, $at, $bytes_consumed );
	}

	/**
	 * Checks if current position starts a valid escape sequence.
	 *
	 * A valid escape is a `\` not followed by a newline. A `\` at the end of
	 * the input is a valid escape; consuming it produces U+FFFD.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#starts-with-a-valid-escape
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $css    CSS source.
	 * @param int    $offset Byte offset.
	 * @return bool
	 */
	private static function is_valid_escape( string $css, int $offset ): bool {
		$css_length = strlen( $css );

		// If the first code point is not U+005C REVERSE SOLIDUS (\), return false.
		if ( $offset >= $css_length || '\\' !== $css[ $offset ] ) {
			return false;
		}

		// The end of the input is not a newline.
		if ( $offset + 1 >= $css_length ) {
			return true;
		}

		/*
		 * Otherwise, if the second code point is a newline, return false.
		 * Otherwise, return true.
		 *
		 * Preprocessing turns CR, FF and CRLF into a newline, so the CR check also covers CRLF.
		 */
		return (
			"\n" !== $css[ $offset + 1 ] &&
			"\f" !== $css[ $offset + 1 ] &&
			"\r" !== $css[ $offset + 1 ]
		);
	}

	/**
	 * Checks if the next 3 code points would start a number.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#starts-with-a-number
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return bool
	 */
	private function would_next_3_code_points_start_a_number(): bool {
		if ( $this->at >= $this->length ) {
			return false;
		}

		// Look at the first code point.

		// U+002B PLUS SIGN (+) or U+002D HYPHEN-MINUS (-).
		if ( '+' === $this->css[ $this->at ] || '-' === $this->css[ $this->at ] ) {
			if ( $this->at + 1 >= $this->length ) {
				return false;
			}
			// If the second code point is a digit, return true.
			if ( $this->css[ $this->at + 1 ] >= '0' && $this->css[ $this->at + 1 ] <= '9' ) {
				return true;
			}
			// Otherwise, the second code point must be a full stop (.) and the third code point must be a digit.
			if ( '.' === $this->css[ $this->at + 1 ] && $this->at + 2 < $this->length ) {
				return $this->css[ $this->at + 2 ] >= '0' && $this->css[ $this->at + 2 ] <= '9';
			}

			// Otherwise, return false.
			return false;
		}

		// U+002E FULL STOP (.).
		if ( '.' === $this->css[ $this->at ] ) {
			if ( $this->at + 1 >= $this->length ) {
				return false;
			}
			return $this->css[ $this->at + 1 ] >= '0' && $this->css[ $this->at + 1 ] <= '9';
		}

		// Digit.
		if ( $this->css[ $this->at ] >= '0' && $this->css[ $this->at ] <= '9' ) {
			return true;
		}

		// Anything else – return false.
		return false;
	}

	/**
	 * Checks if three code points would start an identifier sequence.
	 *
	 * This implements the CSS spec's "Check if three code points would start an ident sequence"
	 * algorithm, which checks the code point at $offset and the following two code points.
	 *
	 * NOTE: "Three code points" means three Unicode code points, not three bytes.
	 * Multi-byte UTF-8 sequences count as single code points.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#would-start-an-identifier
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param int $offset Byte offset of the first code point to check.
	 * @return bool
	 */
	private function check_if_3_code_points_start_an_ident_sequence( int $offset ): bool {
		if ( $offset >= $this->length ) {
			return false;
		}

		if ( '-' === $this->css[ $offset ] ) {
			// If the second code point is a U+002D HYPHEN-MINUS (-), return true.
			// e.g. --custom-property.
			if ( $offset + 1 < $this->length && '-' === $this->css[ $offset + 1 ] ) {
				return true;
			}
			// Otherwise, check if the second code point is an ident-START code point or valid escape.
			// Note: After a hyphen, only ident-START code points are valid, NOT digits or hyphens.
			++$offset;
		}

		return $this->consume_ident_start_codepoint( $offset ) > 0 || self::is_valid_escape( $this->css, $offset );
	}

	/**
	 * Convert a UTF-8 byte sequence to its Unicode codepoint.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param  string $character  UTF-8 encoded byte sequence representing a single Unicode character.
	 *
	 * @return int Unicode codepoint.
	 */
	private static function utf8_ord( string $character ): int {
		// Convert the byte sequence to its binary representation.
		$bytes = unpack( 'C*', $character );

		// Initialize the codepoint.
		$codepoint = 0;

		// Calculate the codepoint based on the number of bytes.
		if ( 1 === count( $bytes ) ) {
			$codepoint = $bytes[1];
		} elseif ( 2 === count( $bytes ) ) {
			$codepoint = ( ( $bytes[1] & 0x1F ) << 6 ) | ( $bytes[2] & 0x3F );
		} elseif ( 3 === count( $bytes ) ) {
			$codepoint = ( ( $bytes[1] & 0x0F ) << 12 ) | ( ( $bytes[2] & 0x3F ) << 6 ) | ( $bytes[3] & 0x3F );
		} elseif ( 4 === count( $bytes ) ) {
			$codepoint = ( ( $bytes[1] & 0x07 ) << 18 ) | ( ( $bytes[2] & 0x3F ) << 12 ) | ( ( $bytes[3] & 0x3F ) << 6 ) | ( $bytes[4] & 0x3F );
		}

		return $codepoint;
	}
}

/**
 * CSS API: WP_CSS_Token_Serializer class
 *
 * @package WordPress
 * @subpackage CSS-API
 * @since 7.3.0
 */

/**
 * Writes tokens read by WP_CSS_Token_Processor as CSS text.
 *
 * This class is not a public API. Its methods are public so other core
 * classes can call them.
 *
 * The output parses to the same CSS as the tokens. Which characters are
 * escaped may change.
 *
 * @since 7.3.0
 * @access private
 * @ignore
 *
 * @see WP_CSS_Token_Processor
 * @see WP_CSS_Builder
 */
class WP_CSS_Token_Serializer {
	/**
	 * Token pairs that must be written with a comment between them.
	 *
	 * Keys are the first token and values list the second; a delim token is
	 * named by its value, every other token by its type.
	 *
	 * @see WP_CSS_Token_Serializer::serialize()
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var array<string, string[]>
	 */
	private const MARKED_PAIRS = array(
		WP_CSS_Token_Processor::TOKEN_IDENT      => array(
			WP_CSS_Token_Processor::TOKEN_IDENT,
			WP_CSS_Token_Processor::TOKEN_FUNCTION,
			WP_CSS_Token_Processor::TOKEN_URL,
			WP_CSS_Token_Processor::TOKEN_BAD_URL,
			'-',
			WP_CSS_Token_Processor::TOKEN_NUMBER,
			WP_CSS_Token_Processor::TOKEN_PERCENTAGE,
			WP_CSS_Token_Processor::TOKEN_DIMENSION,
			WP_CSS_Token_Processor::TOKEN_CDC,
			WP_CSS_Token_Processor::TOKEN_LEFT_PAREN,
		),
		WP_CSS_Token_Processor::TOKEN_AT_KEYWORD => self::IDENT_LIKE_FOLLOWERS,
		WP_CSS_Token_Processor::TOKEN_HASH       => self::IDENT_LIKE_FOLLOWERS,
		WP_CSS_Token_Processor::TOKEN_DIMENSION  => self::IDENT_LIKE_FOLLOWERS,
		'#'                                      => self::IDENT_LIKE_FOLLOWERS,
		'-'                                      => self::IDENT_LIKE_FOLLOWERS,
		WP_CSS_Token_Processor::TOKEN_NUMBER     => array(
			WP_CSS_Token_Processor::TOKEN_IDENT,
			WP_CSS_Token_Processor::TOKEN_FUNCTION,
			WP_CSS_Token_Processor::TOKEN_URL,
			WP_CSS_Token_Processor::TOKEN_BAD_URL,
			WP_CSS_Token_Processor::TOKEN_NUMBER,
			WP_CSS_Token_Processor::TOKEN_PERCENTAGE,
			WP_CSS_Token_Processor::TOKEN_DIMENSION,
			WP_CSS_Token_Processor::TOKEN_CDC,
			'%',
		),
		'@'                                      => array(
			WP_CSS_Token_Processor::TOKEN_IDENT,
			WP_CSS_Token_Processor::TOKEN_FUNCTION,
			WP_CSS_Token_Processor::TOKEN_URL,
			WP_CSS_Token_Processor::TOKEN_BAD_URL,
			'-',
			WP_CSS_Token_Processor::TOKEN_CDC,
		),
		'.'                                      => self::NUMERIC_TOKENS,
		'+'                                      => self::NUMERIC_TOKENS,
		'/'                                      => array( '*' ),
	);

	/**
	 * Second tokens of the marked pairs shared by the at-keyword, hash,
	 * dimension, `#` and `-` rows.
	 *
	 * @see WP_CSS_Token_Serializer::MARKED_PAIRS
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string[]
	 */
	private const IDENT_LIKE_FOLLOWERS = array(
		WP_CSS_Token_Processor::TOKEN_IDENT,
		WP_CSS_Token_Processor::TOKEN_FUNCTION,
		WP_CSS_Token_Processor::TOKEN_URL,
		WP_CSS_Token_Processor::TOKEN_BAD_URL,
		'-',
		WP_CSS_Token_Processor::TOKEN_NUMBER,
		WP_CSS_Token_Processor::TOKEN_PERCENTAGE,
		WP_CSS_Token_Processor::TOKEN_DIMENSION,
		WP_CSS_Token_Processor::TOKEN_CDC,
	);

	/**
	 * Second tokens of the marked pairs in the `.` and `+` rows.
	 *
	 * @see WP_CSS_Token_Serializer::MARKED_PAIRS
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string[]
	 */
	private const NUMERIC_TOKENS = array(
		WP_CSS_Token_Processor::TOKEN_NUMBER,
		WP_CSS_Token_Processor::TOKEN_PERCENTAGE,
		WP_CSS_Token_Processor::TOKEN_DIMENSION,
	);

	/**
	 * Text of the token types that have no value.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var array<string, string>
	 */
	private const FIXED_TEXT = array(
		WP_CSS_Token_Processor::TOKEN_COLON         => ':',
		WP_CSS_Token_Processor::TOKEN_SEMICOLON     => ';',
		WP_CSS_Token_Processor::TOKEN_COMMA         => ',',
		WP_CSS_Token_Processor::TOKEN_LEFT_PAREN    => '(',
		WP_CSS_Token_Processor::TOKEN_RIGHT_PAREN   => ')',
		WP_CSS_Token_Processor::TOKEN_LEFT_BRACKET  => '[',
		WP_CSS_Token_Processor::TOKEN_RIGHT_BRACKET => ']',
		WP_CSS_Token_Processor::TOKEN_LEFT_BRACE    => '{',
		WP_CSS_Token_Processor::TOKEN_RIGHT_BRACE   => '}',
		WP_CSS_Token_Processor::TOKEN_CDO           => '<!--',
		WP_CSS_Token_Processor::TOKEN_CDC           => '-->',
		WP_CSS_Token_Processor::TOKEN_BAD_STRING    => "\"\n",
		WP_CSS_Token_Processor::TOKEN_BAD_URL       => 'url(()',
	);

	/**
	 * Closing character of each token type that opens a block.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var array<string, string>
	 */
	private const BLOCK_CLOSERS = array(
		WP_CSS_Token_Processor::TOKEN_FUNCTION     => ')',
		WP_CSS_Token_Processor::TOKEN_LEFT_PAREN   => ')',
		WP_CSS_Token_Processor::TOKEN_LEFT_BRACKET => ']',
		WP_CSS_Token_Processor::TOKEN_LEFT_BRACE   => '}',
	);

	/**
	 * Serializes tokens as CSS text that parses to the same CSS.
	 *
	 * This follows CSS Syntax Level 3 §9 Serialization:
	 *
	 * > The only requirement for serialization is that it must "round-trip" with parsing,
	 * > that is, parsing the stylesheet must produce the same data structures as
	 * > parsing, serializing, and parsing again,
	 * > except for consecutive <whitespace-token>s,
	 * > which may be collapsed into a single token.
	 *
	 * Comment tokens are dropped. Each run of whitespace, including a run
	 * broken by comments, is written as one space; a run is never removed.
	 *
	 * Tokens are written from their decoded values. Identifiers, function
	 * names, at-keywords, hash names, dimension units, strings and url values
	 * are escaped again, so `\66 oo` becomes `foo` and `"a&b"` becomes `"a\26 b"`.
	 *
	 * > A <delim-token> containing U+005C REVERSE SOLIDUS (\)
	 * > must be serialized as U+005C REVERSE SOLIDUS
	 * > followed by a newline.
	 * > (The tokenizer only ever emits such a token followed by a <whitespace-token>
	 * > that starts with a newline.)
	 *
	 * > A <hash-token> with the "unrestricted" type flag may not need
	 * > as much escaping as the same token with the "id" type flag.
	 *
	 * A hash with the "id" flag is escaped as an identifier, so `#\31 a` stays
	 * `#\31 a`. A hash with the "unrestricted" flag may start with a digit or
	 * `-`, so `#1a` stays `#1a`.
	 *
	 * > The unit of a <dimension-token> may need escaping
	 * > to disambiguate with scientific notation.
	 *
	 * A unit that starts with `e`, an optional `-`, and a digit has the `e`
	 * escaped, so the unit `e3` is written `1\65 3`, not `1e3`.
	 *
	 * > For any consecutive pair of tokens,
	 * > if the first token shows up in the row headings of the following table,
	 * > and the second token shows up in the column headings,
	 * > and there’s a ✗ in the cell denoted by the intersection of the chosen row and column,
	 * > the pair of tokens must be serialized with a comment between them.
	 * >
	 * > Single characters in the row and column headings represent a <delim-token> with that value,
	 * > except for "(",
	 * > which represents a (-token.
	 *
	 *     ┌────────────┬───────┬──────────┬─────┬─────────┬───┬────────┬────────────┬───────────┬─────┬───┬───┬───┐
	 *     │            │ ident │ function │ url │ bad url │ - │ number │ percentage │ dimension │ CDC │ ( │ * │ % │
	 *     ├────────────┼───────┼──────────┼─────┼─────────┼───┼────────┼────────────┼───────────┼─────┼───┼───┼───┤
	 *     │ ident      │   ✗   │    ✗     │  ✗  │    ✗    │ ✗ │   ✗    │     ✗      │     ✗     │  ✗  │ ✗ │   │   │
	 *     │ at-keyword │   ✗   │    ✗     │  ✗  │    ✗    │ ✗ │   ✗    │     ✗      │     ✗     │  ✗  │   │   │   │
	 *     │ hash       │   ✗   │    ✗     │  ✗  │    ✗    │ ✗ │   ✗    │     ✗      │     ✗     │  ✗  │   │   │   │
	 *     │ dimension  │   ✗   │    ✗     │  ✗  │    ✗    │ ✗ │   ✗    │     ✗      │     ✗     │  ✗  │   │   │   │
	 *     │ #          │   ✗   │    ✗     │  ✗  │    ✗    │ ✗ │   ✗    │     ✗      │     ✗     │  ✗  │   │   │   │
	 *     │ -          │   ✗   │    ✗     │  ✗  │    ✗    │ ✗ │   ✗    │     ✗      │     ✗     │  ✗  │   │   │   │
	 *     │ number     │   ✗   │    ✗     │  ✗  │    ✗    │   │   ✗    │     ✗      │     ✗     │  ✗  │   │   │ ✗ │
	 *     │ @          │   ✗   │    ✗     │  ✗  │    ✗    │ ✗ │        │            │           │  ✗  │   │   │   │
	 *     │ .          │       │          │     │         │   │   ✗    │     ✗      │     ✗     │     │   │   │   │
	 *     │ +          │       │          │     │         │   │   ✗    │     ✗      │     ✗     │     │   │   │   │
	 *     │ /          │       │          │     │         │   │        │            │           │     │   │ ✗ │   │
	 *     └────────────┴───────┴──────────┴─────┴─────────┴───┴────────┴────────────┴───────────┴─────┴───┴───┴───┘
	 *
	 * Comments are not preserved, so an empty CSS comment is written between
	 * the tokens of a marked pair when no whitespace is between them.
	 *
	 * The table compares token types in pairs, so it misses two sequences that
	 * the tokenizer reads as a CDO or CDC token: `<`, `!` and a token that
	 * starts with `--`, which spell `<!--`, and an ident `--` followed by `>`,
	 * which spell `-->`. An empty CSS comment is written before the last token
	 * of each.
	 *
	 * Bad-string and bad-url tokens have no value. A bad string is written as
	 * a quote followed by a newline, where the tokenizer ends one; a bad url is
	 * written as `url(()`. Both re-tokenize as the same bad token. If a later
	 * step replaces the newline after a bad string with a space, the quote
	 * starts a string that includes the text after it.
	 *
	 * Strings and urls cut off by the end of the input are written closed.
	 * Blocks still open at the end are closed in reverse order, so `a(b[c` is
	 * written `a(b[c])`.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * $processor = WP_CSS_Token_Processor::create( 'url( a&b ) calc(1px  +  2px' );
	 * $tokens    = array();
	 * while ( $processor->next_token() ) {
	 *     $tokens[] = $processor->get_token();
	 * }
	 * echo WP_CSS_Token_Serializer::serialize( $tokens );
	 * // Outputs: "url(a\26 b) calc(1px + 2px)"
	 * ```
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#serialization
	 *
	 * @since 7.3.0
	 *
	 * @param iterable<WP_CSS_Token> $tokens Tokens read by WP_CSS_Token_Processor::get_token().
	 * @return string CSS text.
	 */
	public static function serialize( iterable $tokens ): string {
		$output = '';

		// Closing characters of the open blocks, innermost last, and how many are open.
		$closers = '';
		$depth   = 0;

		// Pair key of the last token written, or the whitespace type after a space.
		$last = null;

		// Text of the last two tokens written, or a space after whitespace.
		$last_text        = '';
		$before_last_text = '';

		foreach ( $tokens as $token ) {
			$type = $token->get_type();

			if ( WP_CSS_Token_Processor::TOKEN_COMMENT === $type ) {
				continue;
			}

			if ( WP_CSS_Token_Processor::TOKEN_WHITESPACE === $type ) {
				if ( WP_CSS_Token_Processor::TOKEN_WHITESPACE !== $last ) {
					$output          .= ' ';
					$last             = WP_CSS_Token_Processor::TOKEN_WHITESPACE;
					$before_last_text = $last_text;
					$last_text        = ' ';
				}
				continue;
			}

			$key  = WP_CSS_Token_Processor::TOKEN_DELIM === $type ? $token->get_value() : $type;
			$text = self::serialize_token( $token );

			if (
				( null !== $last && isset( self::MARKED_PAIRS[ $last ] ) && in_array( $key, self::MARKED_PAIRS[ $last ], true ) ) ||
				// The table misses `<`, `!`, `--x`, which reads as `<!--`, and `--`, `>`, which reads as `-->`.
				( '<' === $before_last_text && '!' === $last_text && 0 === strncmp( $text, '--', 2 ) ) ||
				( '--' === $last_text && '>' === $text )
			) {
				$output .= '/**/';
			}

			$output          .= $text;
			$last             = $key;
			$before_last_text = $last_text;
			$last_text        = $text;

			if ( isset( self::BLOCK_CLOSERS[ $type ] ) ) {
				$closers[ $depth ] = self::BLOCK_CLOSERS[ $type ];
				++$depth;
			} elseif ( $depth > 0 && $closers[ $depth - 1 ] === $text ) {
				// Only a closing token that matches the innermost block closes it.
				--$depth;
			}
		}

		$output .= strrev( substr( $closers, 0, $depth ) );
		return $output;
	}

	/**
	 * Serializes one token other than whitespace or a comment.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param WP_CSS_Token $token Token.
	 * @return string CSS text.
	 */
	private static function serialize_token( WP_CSS_Token $token ): string {
		$value = $token->get_value();

		switch ( $token->get_type() ) {
			case WP_CSS_Token_Processor::TOKEN_IDENT:
				return self::escape_ident( $value );

			case WP_CSS_Token_Processor::TOKEN_FUNCTION:
				return self::escape_ident( $value ) . '(';

			case WP_CSS_Token_Processor::TOKEN_AT_KEYWORD:
				return '@' . self::escape_ident( $value );

			case WP_CSS_Token_Processor::TOKEN_HASH:
				return WP_CSS_Token_Processor::HASH_TOKEN_ID === $token->get_flag()
					? '#' . self::escape_ident( $value )
					: '#' . self::escape_name( $value );

			case WP_CSS_Token_Processor::TOKEN_STRING:
				return self::escape_string( $value );

			case WP_CSS_Token_Processor::TOKEN_URL:
				return self::escape_url( $value );

			case WP_CSS_Token_Processor::TOKEN_NUMBER:
				return $value;

			case WP_CSS_Token_Processor::TOKEN_PERCENTAGE:
				return $value . '%';

			case WP_CSS_Token_Processor::TOKEN_DIMENSION:
				$unit = self::escape_ident( $token->get_unit() );
				// A unit that starts with `e`, an optional `-`, and a digit would read as an exponent.
				if ( 1 === preg_match( '/^[eE]-?[0-9]/', $unit ) ) {
					$unit = sprintf( '\\%x ', ord( $unit[0] ) ) . substr( $unit, 1 );
				}
				return $value . $unit;

			case WP_CSS_Token_Processor::TOKEN_DELIM:
				return '\\' === $value ? "\\\n" : $value;

			default:
				return self::FIXED_TEXT[ $token->get_type() ];
		}
	}

	/**
	 * Escapes a decoded value as identifier text.
	 *
	 * Characters not valid in CSS identifiers are hex-escaped, as are the
	 * characters escape_string() escapes for HTML and CSS.
	 *
	 * An empty value returns an empty string. Callers that require an ident
	 * token must reject an empty value.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#escaping
	 * @link https://www.w3.org/TR/css-syntax-3/#would-start-an-identifier
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @param string $value Decoded value.
	 * @return string Identifier text.
	 */
	public static function escape_ident( string $value ): string {
		// A lone `-` cannot start an identifier.
		if ( '-' === $value ) {
			return '\\2d ';
		}

		// Neither can a digit or a `-` followed by a digit, so the digit is escaped.
		$digit_at = ( isset( $value[0] ) && '-' === $value[0] ) ? 1 : 0;
		if ( isset( $value[ $digit_at ] ) && $value[ $digit_at ] >= '0' && $value[ $digit_at ] <= '9' ) {
			return substr( $value, 0, $digit_at ) . sprintf( '\\%x ', ord( $value[ $digit_at ] ) ) . self::escape_name( substr( $value, $digit_at + 1 ) );
		}

		return self::escape_name( $value );
	}

	/**
	 * Escapes a decoded value as a quoted string.
	 *
	 * Quotes, `\` and the control characters U+0001 to U+001F and U+007F are
	 * hex-escaped. So are `< > & , ; { }`, which may be problematic in HTML or
	 * for rudimentary CSS processors. The string reads back as the same value,
	 * except that NULL becomes U+FFFD.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#escaping
	 * @link https://drafts.csswg.org/cssom/#serialize-a-string
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @see WP_CSS_Builder::string()
	 *
	 * @param string $value Decoded value.
	 * @return string Quoted string text.
	 */
	public static function escape_string( string $value ): string {
		$value  = wp_scrub_utf8( $value );
		$result = '';
		$length = strlen( $value );

		for ( $i = 0; $i < $length; $i++ ) {
			$byte = ord( $value[ $i ] );

			// CSS cannot represent NULL; preprocessing replaces it with U+FFFD.
			if ( 0x00 === $byte ) {
				$result .= "\u{FFFD}";
				continue;
			}

			if (
				$byte < 0x20 ||
				0x7F === $byte ||
				false !== strpos( '"\'\\<>&,;{}', $value[ $i ] )
			) {
				$result .= sprintf( '\\%x ', $byte );
				continue;
			}

			$result .= $value[ $i ];
		}

		return "\"{$result}\"";
	}

	/**
	 * Escapes every code point that cannot appear in an identifier.
	 *
	 * Letters, digits, `-`, `_` and the non-ASCII ident code points are
	 * written as they are; every other code point is hex-escaped. Unlike
	 * escape_ident(), a leading digit or `-` is not escaped, as the name of
	 * a hash token with the "unrestricted" flag requires.
	 *
	 * The tokenizer reads every code point above U+007F as an identifier code
	 * point, as browsers do. CSS Syntax allows fewer, so the others are escaped
	 * and the output reads the same under both rules.
	 *
	 * @link https://drafts.csswg.org/css-syntax-3/#non-ascii-ident-code-point
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $value Decoded name.
	 * @return string Escaped name.
	 */
	private static function escape_name( string $value ): string {
		$value  = wp_scrub_utf8( $value );
		$result = '';
		$length = strlen( $value );

		for ( $i = 0; $i < $length; $i++ ) {
			$byte = ord( $value[ $i ] );

			if ( 0x00 === $byte ) {
				$result .= "\u{FFFD}";
				continue;
			}

			if ( $byte >= 0x80 ) {
				// The value is valid UTF-8, so the leading byte gives the sequence length.
				$sequence_length = $byte >= 0xF0 ? 4 : ( $byte >= 0xE0 ? 3 : 2 );
				$code_point      = $byte & ( 0xFF >> ( $sequence_length + 1 ) );
				for ( $j = 1; $j < $sequence_length; $j++ ) {
					$code_point = ( $code_point << 6 ) | ( ord( $value[ $i + $j ] ) & 0x3F );
				}

				$result .= self::is_non_ascii_ident_code_point( $code_point )
					? substr( $value, $i, $sequence_length )
					: sprintf( '\\%x ', $code_point );
				$i      += $sequence_length - 1;
				continue;
			}

			if (
				( $byte >= 0x30 && $byte <= 0x39 ) || // 0-9
				( $byte >= 0x41 && $byte <= 0x5A ) || // A-Z
				( $byte >= 0x61 && $byte <= 0x7A ) || // a-z
				0x5F === $byte || // _
				0x2D === $byte // -
			) {
				$result .= $value[ $i ];
				continue;
			}

			$result .= sprintf( '\\%x ', $byte );
		}

		return $result;
	}

	/**
	 * Reports whether a code point above U+007F is a non-ASCII ident code point.
	 *
	 * @link https://drafts.csswg.org/css-syntax-3/#non-ascii-ident-code-point
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param int $code_point Code point above U+007F.
	 * @return bool Whether the code point may appear unescaped in an identifier.
	 */
	private static function is_non_ascii_ident_code_point( int $code_point ): bool {
		return (
			0xB7 === $code_point ||
			( $code_point >= 0xC0 && $code_point <= 0xD6 ) ||
			( $code_point >= 0xD8 && $code_point <= 0xF6 ) ||
			( $code_point >= 0xF8 && $code_point <= 0x37D ) ||
			( $code_point >= 0x37F && $code_point <= 0x1FFF ) ||
			0x200C === $code_point ||
			0x200D === $code_point ||
			0x203F === $code_point ||
			0x2040 === $code_point ||
			( $code_point >= 0x2070 && $code_point <= 0x218F ) ||
			( $code_point >= 0x2C00 && $code_point <= 0x2FEF ) ||
			( $code_point >= 0x3001 && $code_point <= 0xD7FF ) ||
			( $code_point >= 0xF900 && $code_point <= 0xFDCF ) ||
			( $code_point >= 0xFDF0 && $code_point <= 0xFFFD ) ||
			$code_point >= 0x10000
		);
	}

	/**
	 * Escapes a decoded value as an unquoted url.
	 *
	 * The code points an unquoted url cannot contain are hex-escaped: quotes,
	 * parentheses, `\`, whitespace and non-printable code points. So are the
	 * code points escape_string() escapes for HTML and CSS: `< > & , ; { }`.
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#consume-url-token
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $value Decoded value.
	 * @return string Url text, including `url(` and `)`.
	 */
	private static function escape_url( string $value ): string {
		$value  = wp_scrub_utf8( $value );
		$result = '';
		$length = strlen( $value );

		for ( $i = 0; $i < $length; $i++ ) {
			$byte = ord( $value[ $i ] );

			if ( 0x00 === $byte ) {
				$result .= "\u{FFFD}";
				continue;
			}

			if (
				$byte <= 0x20 ||
				0x7F === $byte ||
				false !== strpos( '"\'()\\<>&,;{}', $value[ $i ] )
			) {
				$result .= sprintf( '\\%x ', $byte );
				continue;
			}

			$result .= $value[ $i ];
		}

		return "url({$result})";
	}
}

/**
 * CSS API: WP_CSS_Builder class
 *
 * @package WordPress
 * @subpackage CSS-API
 * @since 7.3.0
 */

/**
 * Writes PHP values as CSS text.
 *
 * Each method returns CSS text that reads back as the given value: a string
 * token, a `url()` function holding a string token, or an identifier. Combine
 * the results with literal CSS to write a value with parts that come from
 * input.
 *
 * Example:
 *
 * ```php interactive
 * $image_url = 'https://example.com/a (1) "b".jpg';
 * echo 'background-image: ' . WP_CSS_Builder::url( $image_url );
 * // Outputs: background-image: url("https://example.com/a (1) \22 b\22 .jpg")
 * ```
 *
 * The characters escaped beyond those CSS requires may change; the value
 * the text reads back as does not.
 *
 * @since 7.3.0
 *
 * @see WP_CSS_Token_Serializer
 */
class WP_CSS_Builder {
	/**
	 * Writes a value as a quoted CSS string.
	 *
	 * Quotes, `\` and control characters are hex-escaped, as are `< > & , ;
	 * { }`, which may be problematic in HTML or for rudimentary CSS
	 * processors. CSS cannot represent NULL, so it reads back as U+FFFD.
	 * Invalid UTF-8 reads back as U+FFFD.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * echo 'content: ' . WP_CSS_Builder::string( 'Say "hi"' );
	 * // Outputs: content: "Say \22 hi\22 "
	 * ```
	 *
	 * @since 7.3.0
	 *
	 * @param string $value Value the string should read back as.
	 * @return string Quoted CSS string.
	 */
	public static function string( string $value ): string {
		return WP_CSS_Token_Serializer::escape_string( $value );
	}

	/**
	 * Writes a URL as a CSS `url()` function holding a quoted string.
	 *
	 * The URL is written as string() writes it. It is not validated or
	 * sanitized; pass it through esc_url() or sanitize_url() first when it
	 * comes from input.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * echo WP_CSS_Builder::url( 'https://example.com/a(1).png' );
	 * // Outputs: url("https://example.com/a(1).png")
	 * ```
	 *
	 * @since 7.3.0
	 *
	 * @link https://www.w3.org/TR/css-values-4/#urls
	 *
	 * @param string $url URL the function should read back as.
	 * @return string CSS `url()` function.
	 */
	public static function url( string $url ): string {
		return 'url(' . self::string( $url ) . ')';
	}

	/**
	 * Writes a value as a CSS identifier.
	 *
	 * Code points that cannot appear in an identifier at their position are
	 * hex-escaped, as are the characters string() escapes. Use it for a
	 * property name, a custom property name in `var()`, or a keyword or
	 * family name written without quotes.
	 *
	 * An empty value returns an empty string, which is not an identifier.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * echo 'font-family: ' . WP_CSS_Builder::ident( '1st Font' );
	 * // Outputs: font-family: \31 st\20 Font
	 * ```
	 *
	 * @since 7.3.0
	 *
	 * @link https://www.w3.org/TR/css-syntax-3/#ident-token-diagram
	 *
	 * @param string $value Value the identifier should read back as.
	 * @return string CSS identifier, or an empty string for an empty value.
	 */
	public static function ident( string $value ): string {
		return WP_CSS_Token_Serializer::escape_ident( $value );
	}
}

/**
 * HTML API: WP_HTML_Style_Attribute_Processor class
 *
 * @package WordPress
 * @subpackage HTML-API
 * @since 7.3.0
 */

/**
 * Core class used to inspect and modify CSS declarations in an HTML style attribute.
 *
 * The processor operates on the decoded CSS text value of a style attribute:
 * the CSS declaration-list contents of a declaration block, excluding the
 * delimiting braces. It does not parse HTML attribute syntax, decode character
 * references, or operate on raw HTML markup.
 *
 * Values read from {@see WP_HTML_Tag_Processor::get_attribute()} can be passed
 * to the constructor, and values returned by
 * {@see WP_HTML_Style_Attribute_Processor::get_updated_style()} can be passed
 * back to {@see WP_HTML_Tag_Processor::set_attribute()}. A missing (`null`) or
 * boolean (`true`) style attribute gives an empty style.
 *
 * Unlike associative-array based style helpers, this processor preserves the
 * declaration list model of CSS. Multiple declarations with the same property
 * name remain separate entries and can be inspected or changed individually.
 *
 * ## Setting a property
 *
 * Append the new declaration first. If the append succeeds, remove every
 * matching declaration in the input. The cursor skips appended declarations,
 * so the new declaration stays in place.
 *
 * ```php interactive
 * $replace_background_image = static function ( string $css, string $url ): string {
 *     $styles = new WP_HTML_Style_Attribute_Processor( $css );
 *     if ( ! $styles->append_declaration( 'background-image', WP_CSS_Builder::url( $url ) ) ) {
 *         return $css;
 *     }
 *
 *     while ( $styles->next_declaration( 'background-image' ) ) {
 *         if ( ! $styles->remove_declaration() ) {
 *             return $css;
 *         }
 *     }
 *
 *     $updated = $styles->get_updated_style();
 *     return null === $styles->get_last_error() ? $updated : $css;
 * };
 *
 * $css = 'background-image: url(a.png); color: red';
 * echo $replace_background_image( $css, 'https://example.com/b.png' );
 * // Outputs: color: red; background-image: url("https://example.com/b.png");
 * ```
 *
 * To set several properties, append all the new declarations before removing
 * any. The cursor moves forward only, so check all the names in one loop.
 * Use lowercase keys for ordinary properties and preserve the case of custom
 * property names to match get_property_name().
 * If any edit fails or the processor stops, keep the input unchanged.
 *
 * ```php interactive
 * $replace_properties = static function ( string $css, array $values ): string {
 *     $styles = new WP_HTML_Style_Attribute_Processor( $css );
 *     foreach ( $values as $name => $value ) {
 *         if ( ! $styles->append_declaration( $name, $value ) ) {
 *             return $css;
 *         }
 *     }
 *
 *     while ( $styles->next_declaration() ) {
 *         if ( isset( $values[ $styles->get_property_name() ] ) && ! $styles->remove_declaration() ) {
 *             return $css;
 *         }
 *     }
 *
 *     $updated = $styles->get_updated_style();
 *     return null === $styles->get_last_error() ? $updated : $css;
 * };
 *
 * $css    = 'color: red; width: 1px; COLOR: blue; height: 2px';
 * $values = array(
 *     'color' => 'green',
 *     'width' => '2px',
 * );
 * echo $replace_properties( $css, $values );
 * // Outputs: height: 2px; color: green; width: 2px;
 * ```
 *
 * At equal priority, the appended declaration overrides earlier declarations
 * that set the same property, including shorthands.
 *
 * - In `background-image: url(a); background: red`, setting `background-image`
 *   to `url(b)` gives `background: red; background-image: url(b);`, which shows
 *   image b.
 * - In `background-color: blue`, setting `background` to `url(c)` gives
 *   `background-color: blue; background: url(c);`. The shorthand resets the
 *   color.
 *
 * set_value() keeps the declaration where it is, so a later shorthand still
 * overrides it.
 *
 * ## Updated style
 *
 * Without edits, get_updated_style() returns the style unchanged. After an
 * edit, it returns the declarations CSS keeps, each ending in `;`, separated
 * by one space. Text CSS ignores, and comments and whitespace between
 * declarations, are left out.
 *
 * The processor reads the style once, forward, and keeps only the current
 * declaration. Its memory grows with the output and the appended
 * declarations, not with the number of declarations it reads.
 *
 * @since 7.3.0
 *
 * @see WP_CSS_Builder
 *
 * @phpstan-type Declaration array{name:string, name_start:int, value_start:int, value_end:int, important_start:int|null, important_end:int|null, after:int, text_end:int, closer:string|null, value_closer:string, semicolon:bool}
 */
class WP_HTML_Style_Attribute_Processor {
	/**
	 * CSS whitespace characters.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string
	 */
	private const WHITESPACE = " \t\n\r\f";

	/**
	 * Closing characters of the tokens that open a block.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var array<string, string>
	 */
	private const BLOCK_CLOSERS = array(
		WP_CSS_Token_Processor::TOKEN_FUNCTION     => ')',
		WP_CSS_Token_Processor::TOKEN_LEFT_PAREN   => ')',
		WP_CSS_Token_Processor::TOKEN_LEFT_BRACKET => ']',
		WP_CSS_Token_Processor::TOKEN_LEFT_BRACE   => '}',
	);

	/**
	 * Characters of the tokens that close a block.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var array<string, string>
	 */
	private const CLOSING_CHARACTERS = array(
		WP_CSS_Token_Processor::TOKEN_RIGHT_PAREN   => ')',
		WP_CSS_Token_Processor::TOKEN_RIGHT_BRACKET => ']',
		WP_CSS_Token_Processor::TOKEN_RIGHT_BRACE   => '}',
	);

	/**
	 * Most blocks the processor reads open at once.
	 *
	 * @since 7.3.0
	 *
	 * @var int
	 */
	const MAX_NESTING_DEPTH = 10000;

	/**
	 * Indicates that the style opens more than MAX_NESTING_DEPTH blocks at
	 * once, and the processor has stopped.
	 *
	 * @since 7.3.0
	 *
	 * @see WP_HTML_Style_Attribute_Processor::get_last_error()
	 *
	 * @var string
	 */
	const ERROR_EXCEEDED_MAX_NESTING_DEPTH = 'exceeded-max-nesting-depth';

	/**
	 * Decoded style attribute value.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string
	 */
	private $style;

	/**
	 * Tokenizer over the style, positioned after the current declaration.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var WP_CSS_Token_Processor
	 */
	private $scanner;

	/**
	 * Byte offset in the style where the scanner reads next.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int
	 */
	private $cursor_at = 0;

	/**
	 * Current declaration, or null when the cursor is not on a declaration.
	 *
	 * The offsets index the style, or the current declaration's text after
	 * an edit.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @see WP_HTML_Style_Attribute_Processor::scan_declaration()
	 *
	 * @var array|null
	 * @phpstan-var Declaration|null
	 */
	private $current = null;

	/**
	 * Text of the current declaration after an edit, or null when its offsets
	 * index the style.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string|null
	 */
	private $current_text = null;

	/**
	 * Updated style text of the declarations before the current one, or null
	 * when nothing has been edited.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string|null
	 */
	private $output = null;

	/**
	 * Why the processor stopped, or null when it has not.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string|null
	 */
	private $last_error = null;

	/**
	 * Byte offset in the style where the text the processor stopped in
	 * starts, or null when it has not stopped.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int|null
	 */
	private $stopped_at = null;

	/**
	 * Byte offset in the text where the last scan_declaration() call reached
	 * the depth limit, or null when it did not.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var int|null
	 */
	private $limit_at = null;

	/**
	 * Whether the style after the cursor stays within the depth limit, or
	 * null before append_declaration() first reads it.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var bool|null
	 */
	private $is_rest_within_limit = null;

	/**
	 * Appended declarations, separated by a space.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @var string
	 */
	private $appended = '';

	/**
	 * Constructor.
	 *
	 * `true` and `null` give an empty style.
	 *
	 * @since 7.3.0
	 *
	 * @param string|true|null $decoded_css_text Decoded CSS text value from a style attribute.
	 */
	public function __construct( $decoded_css_text ) {
		if ( true === $decoded_css_text || null === $decoded_css_text ) {
			$decoded_css_text = '';
		}

		if ( ! is_string( $decoded_css_text ) ) {
			throw new TypeError( __METHOD__ . '(): Argument #1 ($decoded_css_text) must be of type string|true|null' );
		}

		$this->style   = $decoded_css_text;
		$this->scanner = WP_CSS_Token_Processor::create( $decoded_css_text );
	}

	/**
	 * Gives the clone an independent cursor at the same declaration.
	 *
	 * @since 7.3.0
	 */
	public function __clone() {
		$this->scanner = clone $this->scanner;
	}

	/**
	 * Moves to the next declaration in the style attribute value.
	 *
	 * When a property name is provided, normal CSS properties are matched
	 * ASCII-case-insensitively while custom properties are matched exactly.
	 *
	 * The cursor reads the style passed to the constructor. It does not visit
	 * declarations added by append_declaration().
	 *
	 * When the style opens more than MAX_NESTING_DEPTH blocks at once, the
	 * processor stops: this and every later call return false, and
	 * get_last_error() returns ERROR_EXCEEDED_MAX_NESTING_DEPTH.
	 *
	 * @since 7.3.0
	 *
	 * @param string|null $property_name Optional declaration property name to match.
	 * @return bool Whether a matching declaration was found.
	 */
	public function next_declaration( ?string $property_name = null ): bool {
		if ( null !== $this->last_error ) {
			return false;
		}

		if ( null !== $this->current ) {
			if ( null !== $this->output ) {
				self::join( $this->output, $this->get_declaration_text( $this->current, $this->current_text ?? $this->style ) );
			}
			$this->current      = null;
			$this->current_text = null;
		}

		while ( null !== ( $declaration = $this->scan_declaration( $this->scanner, $this->style ) ) ) {
			$this->cursor_at = $declaration['after'];

			if (
				null === $property_name ||
				$this->matches_property_name( $declaration['name'], $property_name )
			) {
				$this->current = $declaration;
				return true;
			}

			if ( null !== $this->output ) {
				self::join( $this->output, $this->get_declaration_text( $declaration, $this->style ) );
			}
		}

		if ( null !== $this->limit_at ) {
			$this->stop( $this->limit_at );
		}

		$this->cursor_at = $this->stopped_at ?? strlen( $this->style );
		return false;
	}

	/**
	 * Gets the current declaration's property name.
	 *
	 * @since 7.3.0
	 *
	 * @return string|null Property name, or null when not on a declaration.
	 */
	public function get_property_name(): ?string {
		return null === $this->current ? null : $this->current['name'];
	}

	/**
	 * Indicates whether the current declaration has an !important priority.
	 *
	 * @since 7.3.0
	 *
	 * @return bool|null Whether the current declaration has an !important priority,
	 *                   or null when not on a declaration.
	 */
	public function is_important(): ?bool {
		return null === $this->current ? null : null !== $this->current['important_start'];
	}

	/**
	 * Gets the current declaration's value as CSS tokens, one at a time.
	 *
	 * The generator yields the declaration value only. Leading and trailing
	 * whitespace and comments and the `!important` priority are excluded;
	 * whitespace and comments between value tokens are included. It yields
	 * nothing when the declaration has no value tokens, as in `color:;`.
	 *
	 *     color:  red  blue !important;
	 *             ╰───┬───╯
	 *     The value tokens are `red`, a whitespace token and `blue`.
	 *
	 * Token offsets index the text the tokens are read from. That is the
	 * text passed to the constructor, or, after set_value() or
	 * set_important() changes the current declaration, the declaration's
	 * new text as serialize_declaration() would start it:
	 *
	 *     $styles = new WP_HTML_Style_Attribute_Processor( 'color: red; width: 1px' );
	 *     $styles->next_declaration();
	 *     $styles->set_value( 'blue' );
	 *     // The token `blue` starts at byte 7 of `color: blue;`.
	 *     $styles->next_declaration();
	 *     // The token `1px` starts at byte 19 of the constructor's text.
	 *
	 * The generator reads the text the current declaration has when this
	 * method is called. A change made after the call does not change the
	 * tokens it yields. To read the value after a change, call this method
	 * again.
	 *
	 * Each token is created when the generator reaches it, so reading a value
	 * one token at a time keeps one token in memory. To read the tokens more
	 * than once, collect them with `iterator_to_array()`.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * $styles = new WP_HTML_Style_Attribute_Processor( 'margin: 1px  2px !important' );
	 * $styles->next_declaration();
	 * foreach ( $styles->get_value_tokens() as $token ) {
	 *     echo $token->get_type() . ' at byte ' . $token->get_start() . "\n";
	 * }
	 * // Outputs:
	 * // dimension-token at byte 8
	 * // whitespace-token at byte 11
	 * // dimension-token at byte 13
	 * ```
	 *
	 * @since 7.3.0
	 *
	 * @return Generator<int, WP_CSS_Token, mixed, void>|null Value tokens, or null when not on a declaration.
	 */
	public function get_value_tokens(): ?Generator {
		if ( null === $this->current ) {
			return null;
		}

		return $this->generate_value_tokens( $this->current, $this->current_text ?? $this->style );
	}

	/**
	 * Gets the current declaration's value as serialize_declaration() writes it.
	 *
	 * The value is written from the tokens get_value_tokens() yields:
	 * comments are dropped, each whitespace run becomes one space, and blocks
	 * left open at the end of the style are closed. The `!important`
	 * priority is not part of the value; is_important() reports it. The
	 * value is an empty string when the declaration has no value tokens, as
	 * in `color:;`.
	 *
	 * Example:
	 *
	 * ```php interactive
	 * $styles = new WP_HTML_Style_Attribute_Processor( 'margin: 1px  2px !important; width: calc(1px + (2px' );
	 * while ( $styles->next_declaration() ) {
	 *     echo $styles->get_value() . "\n";
	 * }
	 * // Outputs:
	 * // 1px 2px
	 * // calc(1px + (2px))
	 * ```
	 *
	 * @since 7.3.0
	 *
	 * @see WP_CSS_Token_Serializer::serialize()
	 *
	 * @return string|null Value text, or null when not on a declaration.
	 */
	public function get_value(): ?string {
		if ( null === $this->current ) {
			return null;
		}

		return $this->get_serialized_value( $this->current, $this->current_text ?? $this->style );
	}

	/**
	 * Serializes the current declaration.
	 *
	 * The property name is escaped as an identifier, and the value is written
	 * from its tokens: comments are dropped, each whitespace run becomes one
	 * space, and blocks left open at the end of the style are closed. The
	 * result is `name: value;` or `name: value !important;`, as in CSSOM, and
	 * CSS reads it as the same declaration.
	 *
	 * @since 7.3.0
	 *
	 * @see WP_CSS_Token_Serializer::serialize()
	 *
	 * @return string|null Declaration text, or null when not on a declaration.
	 */
	public function serialize_declaration(): ?string {
		if ( null === $this->current ) {
			return null;
		}

		return $this->serialize_declaration_from_tokens( $this->current, $this->current_text ?? $this->style );
	}

	/**
	 * Sets the value of the current declaration.
	 *
	 * The declaration is written as serialize_declaration() writes it: the
	 * name is escaped as an identifier and the value is written from its
	 * tokens.
	 *
	 * @since 7.3.0
	 *
	 * @param string    $value     CSS declaration value, without the property name.
	 * @param bool|null $important Optional. Whether the declaration should be important.
	 *                             Defaults to preserving the current priority.
	 * @return bool Whether the current declaration was updated.
	 */
	public function set_value( string $value, ?bool $important = null ): bool {
		$declaration = $this->current;
		if ( null === $declaration || null !== $this->last_error || ! $this->is_valid_declaration_value( $value ) ) {
			return false;
		}

		$is_important = $important ?? ( null !== $declaration['important_start'] );
		$serialized   = $this->serialize_value( $value );
		$text         = $this->format_declaration( WP_CSS_Token_Serializer::escape_ident( $declaration['name'] ), $serialized, $is_important );
		$updated      = $this->parse_declaration_text( $text );
		if (
			null === $updated ||
			$updated['name'] !== $declaration['name'] ||
			( null !== $updated['important_start'] ) !== $is_important ||
			self::get_value_text( $updated, $text ) !== $serialized
		) {
			return false;
		}

		$this->replace_current_declaration( $updated, $text );

		return true;
	}

	/**
	 * Sets the !important priority of the current declaration.
	 *
	 * Adding the priority writes ` !important` before the declaration's
	 * final `;`. Removing it ends the declaration after its value.
	 *
	 * On a declaration, the call always succeeds, and the new text reads as a
	 * declaration with the same name and value and the requested priority.
	 * The text before the inserted ` !important` or `;` ends in a token that
	 * the next character does not extend: text left open at the end of the
	 * style is closed first, a token that ends in an escape at the end of the
	 * style is written from its tokens, and a value that ends in a `\` delim
	 * keeps the newline after the `\`.
	 *
	 * @since 7.3.0
	 *
	 * @param bool $important Whether the declaration should be important.
	 * @return bool Whether the current declaration priority is set as requested.
	 */
	public function set_important( bool $important ): bool {
		$declaration = $this->current;
		if ( null === $declaration || null !== $this->last_error ) {
			return false;
		}

		$is_important = null !== $declaration['important_start'];
		if ( $is_important === $important ) {
			return true;
		}

		$source = $this->current_text ?? $this->style;
		$text   = $important
			? substr( $this->get_declaration_text( $declaration, $source ), 0, -1 ) . ' !important;'
			: substr( $source, $declaration['name_start'], $declaration['value_end'] - $declaration['name_start'] ) . $declaration['value_closer'] . ';';

		$updated = $this->scan_declaration( WP_CSS_Token_Processor::create( $text ), $text );

		// The new text must read as a declaration.
		if ( null === $updated ) {
			return false;
		}

		$this->replace_current_declaration( $updated, $text );

		return true;
	}

	/**
	 * Removes the current declaration from the style attribute value.
	 *
	 * Only the current declaration is removed. Other declarations with the same
	 * property name remain in place.
	 *
	 * @since 7.3.0
	 *
	 * @return bool Whether the current declaration was removed.
	 */
	public function remove_declaration(): bool {
		if ( null === $this->current || null !== $this->last_error ) {
			return false;
		}

		$this->start_output();
		$this->current      = null;
		$this->current_text = null;

		return true;
	}

	/**
	 * Appends a declaration to the style attribute value.
	 *
	 * Appending does not remove or replace existing declarations with the same
	 * property name. The declaration is written as serialize_declaration()
	 * writes it: the name is escaped as an identifier and the value is
	 * written from its tokens.
	 *
	 * The cursor does not visit appended declarations. To read them, create
	 * a processor for the text get_updated_style() returns.
	 *
	 * When the style after the cursor is longer than MAX_NESTING_DEPTH
	 * bytes, the first append reads it to its end, keeping no tokens. A
	 * shorter text is not read, since each block it opens takes at least one
	 * byte. When the text opens more than MAX_NESTING_DEPTH blocks at once,
	 * this and every later append return false and append nothing. The
	 * processor does not stop until the cursor or get_updated_style()
	 * reaches that text. An append that returns true is in the output of
	 * get_updated_style().
	 *
	 * @since 7.3.0
	 *
	 * @param string $property_name CSS property name.
	 * @param string $value         CSS declaration value, without the property name.
	 * @param bool   $important     Optional. Whether the declaration should be important. Default false.
	 * @return bool Whether the declaration was appended.
	 */
	public function append_declaration( string $property_name, string $value, bool $important = false ): bool {
		if (
			null !== $this->last_error ||
			'' === trim( $value, self::WHITESPACE ) ||
			! $this->is_valid_property_name( $property_name ) ||
			! $this->is_valid_declaration_value( $value )
		) {
			return false;
		}

		$name       = $this->is_custom_property_name( $property_name ) ? $property_name : strtolower( $property_name );
		$serialized = $this->serialize_value( $value );
		$text       = $this->format_declaration( WP_CSS_Token_Serializer::escape_ident( $name ), $serialized, $important );
		$parsed     = $this->parse_declaration_text( $text );
		if (
			null === $parsed ||
			$parsed['name'] !== $name ||
			( null !== $parsed['important_start'] ) !== $important ||
			self::get_value_text( $parsed, $text ) !== $serialized ||
			! $this->is_rest_within_limit()
		) {
			return false;
		}

		$this->start_output();
		self::join( $this->appended, $text );

		return true;
	}

	/**
	 * Returns the updated decoded CSS text value for the style attribute.
	 *
	 * Without edits, this is the text passed to the constructor. After an
	 * edit, the style is written as a CSSOM declaration block: each
	 * declaration CSS reads, in order, separated by one space and ending in
	 * `;`. Text CSS ignores, comments and whitespace between declarations
	 * are left out:
	 *
	 *     /* a *\/ color: red /* b *\/ ;  }x;  width: 1px
	 *     Removing `color` gives `width: 1px;`.
	 *
	 * A declaration that was not edited keeps its text from the name to the
	 * end of the value or priority, comments inside the value included. At
	 * the end of the style, the strings, comments, URLs and blocks left open
	 * are closed, and a `\` that ends a string is dropped:
	 *
	 *     --a: f(x /* c
	 *     Appending `e: f` gives `--a: f(x /* c*\/); e: f;`.
	 *
	 * A declaration that ends in an escape at the end of the style, such as
	 * `width: 1px\`, is written as serialize_declaration() writes it. An
	 * edited or appended declaration is written as serialize_declaration()
	 * writes it, except that set_important() keeps the rest of the
	 * declaration's text. When every declaration is removed, the result is
	 * an empty string.
	 *
	 * After an edit, get_updated_style() reads the style after the cursor.
	 * When that text opens more than MAX_NESTING_DEPTH blocks at once, the
	 * processor stops there, as it does when next_declaration() reaches it.
	 * After the processor stops, this is the style passed to the
	 * constructor when nothing was edited. Otherwise it is the updated
	 * style up to the declaration, at-rule or ignored text the processor
	 * stopped in, then the style from the start of that text, unchanged.
	 * That text can contain declarations the processor never read:
	 *
	 *     a: b; width: ((((…; c: d
	 *     Setting `a` to `x` gives `a: x; width: ((((…; c: d`.
	 *
	 * Check get_last_error() to learn whether the processor stopped.
	 *
	 * @since 7.3.0
	 *
	 * @return string Updated decoded CSS text value for the style attribute.
	 */
	public function get_updated_style(): string {
		if ( null === $this->output ) {
			return $this->style;
		}

		$style = $this->output;

		if ( null !== $this->current ) {
			self::join( $style, $this->get_declaration_text( $this->current, $this->current_text ?? $this->style ) );
		}

		$length = ( $this->stopped_at ?? strlen( $this->style ) ) - $this->cursor_at;
		if ( $length > 0 ) {
			$processor = WP_CSS_Token_Processor::create( $this->style )->create_range_processor( $this->cursor_at, $length );
			while ( null !== ( $declaration = $this->scan_declaration( $processor, $this->style ) ) ) {
				self::join( $style, $this->get_declaration_text( $declaration, $this->style ) );
			}

			if ( null !== $this->limit_at ) {
				$this->stop( $this->limit_at );
				$this->output    = $style;
				$this->cursor_at = $this->limit_at;
			}
		}

		if ( null !== $this->stopped_at ) {
			self::join( $style, substr( $this->style, $this->stopped_at ) );
		}

		if ( '' !== $this->appended ) {
			self::join( $style, $this->appended );
		}

		return $style;
	}

	/**
	 * Returns why the processor stopped, if it did.
	 *
	 * The processor stops when next_declaration() or get_updated_style()
	 * reads text that opens more than MAX_NESTING_DEPTH blocks at once. After
	 * that, next_declaration() and the edits return false.
	 * get_updated_style() keeps the edits made before the stop and copies
	 * the style from the start of the text the processor stopped in,
	 * unchanged. That text can contain declarations the processor never
	 * read. To refuse such a style, check this method after
	 * get_updated_style().
	 *
	 * Example:
	 *
	 *     $styles = new WP_HTML_Style_Attribute_Processor( 'width: ' . str_repeat( '(', 10001 ) );
	 *     false === $styles->next_declaration();
	 *     WP_HTML_Style_Attribute_Processor::ERROR_EXCEEDED_MAX_NESTING_DEPTH === $styles->get_last_error();
	 *
	 * @since 7.3.0
	 *
	 * @see WP_HTML_Style_Attribute_Processor::ERROR_EXCEEDED_MAX_NESTING_DEPTH
	 *
	 * @return string|null The error, or null when the processor has not stopped.
	 */
	public function get_last_error(): ?string {
		return $this->last_error;
	}

	/**
	 * Stops the processor at the depth limit.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param int $at Byte offset in the style where the text the processor stopped in starts.
	 */
	private function stop( int $at ): void {
		$this->last_error   = self::ERROR_EXCEEDED_MAX_NESTING_DEPTH;
		$this->stopped_at   = $at;
		$this->current      = null;
		$this->current_text = null;
	}

	/**
	 * Checks whether the style after the cursor stays within the depth limit.
	 *
	 * Reads the rest of the style once, keeping no tokens, when it is longer
	 * than MAX_NESTING_DEPTH bytes.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @return bool Whether the rest of the style opens at most MAX_NESTING_DEPTH blocks at once.
	 */
	private function is_rest_within_limit(): bool {
		if ( null === $this->is_rest_within_limit ) {
			$length = strlen( $this->style ) - $this->cursor_at;

			// Text of at most MAX_NESTING_DEPTH bytes cannot open more blocks than that.
			if ( $length <= self::MAX_NESTING_DEPTH ) {
				$this->is_rest_within_limit = true;
				return true;
			}

			$processor = WP_CSS_Token_Processor::create( $this->style )->create_range_processor( $this->cursor_at, $length );
			while ( null !== $this->scan_declaration( $processor, $this->style ) ) {
				continue;
			}

			$this->is_rest_within_limit = null === $this->limit_at;
		}

		return $this->is_rest_within_limit;
	}

	/**
	 * Reads tokens up to the end of the next declaration CSS keeps.
	 *
	 * Every declaration starts between declarations with no block open, so
	 * a scan can start at any declaration boundary. The scan keeps no tokens.
	 *
	 * - `$state` is the part of the declaration list that the token is in:
	 *   `list` between declarations, `at-rule` in an at-rule, `name` after a
	 *   property name, `value` after the colon of a declaration, and `skip` in
	 *   text that is not a declaration.
	 * - `$closers` is a stack of the closing characters of the open blocks,
	 *   innermost last, one byte per block. `$depth` is its height; bytes at
	 *   `$depth` and after are not used.
	 *
	 * A token that opens a block pushes its closing character. A closing token
	 * pops only when it matches the innermost block. Otherwise it is part of
	 * that block, as CSS Syntax reads it:
	 *
	 *     --x: ( [ ) ] );
	 *          │ │ │ │ ╰─ matches ")": closers ""
	 *          │ │ │ ╰─── matches "]": closers ")"
	 *          │ │ ╰───── does not match "]": closers ")]"
	 *          │ ╰─────── push "]": closers ")]"
	 *          ╰───────── push ")": closers ")"
	 *
	 * Only a semicolon at depth 0 ends a declaration. In a value, a closing
	 * token that does not match makes CSS drop the declaration, as does a bad
	 * string, a bad URL or a `!` at depth 0 that does not start the priority.
	 *
	 * The priority is a `!` delim and an `important` ident, the last two
	 * tokens of the value at depth 0. An `important` ident right after a `!`
	 * at depth 0 sets `$important_start`, `$important_end` and
	 * `$important_value_end`, where the value ends without the priority. Any
	 * later token at depth 0 clears them:
	 *
	 *     a: b (c) ! important;
	 *             ││          ╰─ $important_end
	 *             │╰──────────── $important_start
	 *             ╰───────────── $important_value_end
	 *
	 * The result gives the text get_updated_style() writes for the
	 * declaration: the text from `name_start` to `text_end`, then `closer`,
	 * then `;`. A null `closer` means the declaration is written from its
	 * tokens. `value_closer` is the newline after a value that ends in a `\`
	 * delim, which keeps the `\` from escaping the `;`.
	 *
	 * A token that would open more than MAX_NESTING_DEPTH blocks ends the
	 * scan: it sets `limit_at` to the start of the declaration, at-rule or
	 * ignored text the token is in, and returns null.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param WP_CSS_Token_Processor $processor Tokenizer at a declaration boundary.
	 * @param string                 $text      Text the tokenizer reads.
	 * @return array|null Declaration offsets in the text, or null at the end of the input or the depth limit.
	 * @phpstan-return Declaration|null
	 */
	private function scan_declaration( WP_CSS_Token_Processor $processor, string $text ): ?array {
		$this->limit_at = null;

		$text_length = strlen( $text );
		$state       = 'list';
		$closers     = '';
		$depth       = 0;
		$type        = null;
		$start       = 0;
		$end         = 0;
		$complete    = true;

		$item_start             = 0;
		$ends_at_block_end      = false;
		$is_custom              = false;
		$name_start             = 0;
		$name_end               = 0;
		$colon_end              = 0;
		$value_start            = 0;
		$value_end              = null;
		$value_closer           = '';
		$is_valid               = true;
		$has_block              = false;
		$other_count            = 0;
		$bang_count             = 0;
		$bang_start             = null;
		$bang_value_end         = null;
		$bang_value_closer      = '';
		$important_start        = null;
		$important_end          = null;
		$important_value_end    = null;
		$important_value_closer = '';

		while ( true ) {
			$has_token = $processor->next_token();
			$ends      = ! $has_token;

			if ( $has_token ) {
				$type       = $processor->get_token_type();
				$start      = $processor->get_token_start();
				$end        = $start + $processor->get_token_length();
				$is_ignored = WP_CSS_Token_Processor::TOKEN_WHITESPACE === $type || WP_CSS_Token_Processor::TOKEN_COMMENT === $type;

				// Only the last token can be incomplete.
				if ( $end === $text_length ) {
					$complete = $processor->get_token()->is_complete_token();
				}

				if ( 'list' === $state ) {
					if ( $is_ignored || WP_CSS_Token_Processor::TOKEN_SEMICOLON === $type ) {
						continue;
					}

					$item_start = $start;

					if ( WP_CSS_Token_Processor::TOKEN_AT_KEYWORD === $type ) {
						$state             = 'at-rule';
						$ends_at_block_end = false;
						continue;
					}

					// A declaration starts with its name.
					$state = 'skip';
					if ( WP_CSS_Token_Processor::TOKEN_IDENT === $type ) {
						$state           = 'name';
						$is_custom       = $this->is_custom_property_name( (string) $processor->get_token()->get_value() );
						$name_start      = $start;
						$name_end        = $end;
						$value_end       = null;
						$value_closer    = '';
						$is_valid        = true;
						$has_block       = false;
						$other_count     = 0;
						$bang_count      = 0;
						$bang_start      = null;
						$important_start = null;
						$important_end   = null;
					}
				} elseif ( 0 === $depth && WP_CSS_Token_Processor::TOKEN_SEMICOLON === $type ) {
					$ends = true;
				} elseif ( ! $is_ignored ) {
					if ( 'name' === $state ) {
						$state     = WP_CSS_Token_Processor::TOKEN_COLON === $type ? 'value' : 'skip';
						$colon_end = $end;
					} elseif ( 'value' === $state ) {
						if ( null === $value_end ) {
							$value_start = $start;
						}

						if ( 0 === $depth ) {
							if ( WP_CSS_Token_Processor::TOKEN_LEFT_BRACE === $type ) {
								$has_block = true;
							} else {
								++$other_count;
							}

							$important_start = null;
							$important_end   = null;
							if ( null !== $bang_start && WP_CSS_Token_Processor::TOKEN_IDENT === $type && $this->is_important_keyword( $processor, $text ) ) {
								$important_start        = $bang_start;
								$important_end          = $end;
								$important_value_end    = $bang_value_end;
								$important_value_closer = $bang_value_closer;
							}

							$bang_start = null;
							if ( WP_CSS_Token_Processor::TOKEN_DELIM === $type && '!' === $text[ $start ] ) {
								$bang_start        = $start;
								$bang_value_end    = $value_end;
								$bang_value_closer = $value_closer;
								++$bang_count;
							}
						}

						if (
							WP_CSS_Token_Processor::TOKEN_BAD_STRING === $type ||
							WP_CSS_Token_Processor::TOKEN_BAD_URL === $type
						) {
							$is_valid = false;
						}

						$value_end = $end;

						// A `\` delim is always followed by a newline, which keeps it from escaping what follows.
						$value_closer = WP_CSS_Token_Processor::TOKEN_DELIM === $type && '\\' === $text[ $start ]
							? substr( $text, $end, 1 )
							: '';
					} elseif ( 'at-rule' === $state && 0 === $depth && WP_CSS_Token_Processor::TOKEN_LEFT_BRACE === $type ) {
						// An at-rule ends at a semicolon or after its `{}` block.
						$ends_at_block_end = true;
					}
				}

				if ( isset( self::BLOCK_CLOSERS[ $type ] ) ) {
					if ( self::MAX_NESTING_DEPTH === $depth ) {
						$this->limit_at = $item_start;
						return null;
					}
					$closers[ $depth ] = self::BLOCK_CLOSERS[ $type ];
					++$depth;
				} elseif ( isset( self::CLOSING_CHARACTERS[ $type ] ) ) {
					if ( $depth > 0 && self::CLOSING_CHARACTERS[ $type ] === $closers[ $depth - 1 ] ) {
						--$depth;
						if ( 0 === $depth && 'at-rule' === $state && $ends_at_block_end ) {
							$state = 'list';
						}
					} elseif ( 'value' === $state ) {
						$is_valid = false;
					}
				}
			}

			if ( ! $ends ) {
				continue;
			}

			// A semicolon at depth 0 or the end of the input ends a declaration or an at-rule.
			if ( 'value' === $state ) {
				if ( null !== $important_start ) {
					$value_end    = $important_value_end;
					$value_closer = $important_value_closer;
					$other_count -= 2;
					--$bang_count;
				}

				if ( null === $value_end ) {
					$value_start  = $colon_end;
					$value_end    = $colon_end;
					$value_closer = '';
				}

				/*
				 * CSS drops the declaration for a `!` outside the priority and,
				 * except in a custom property, for a `{}` block that is not the
				 * whole value.
				 */
				if ( $is_valid && 0 === $bang_count && ( ! $has_block || 0 === $other_count || $is_custom ) ) {
					$text_end = $important_end ?? $value_end;
					$closer   = null === $important_start ? $value_closer : '';

					if ( ! $has_token && null === $important_start ) {
						// Text in a block left open at the end of the input stays in the block.
						if ( $depth > 0 ) {
							$text_end = $end;
							$closer   = '';
						}

						if ( $text_end === $end && ! $complete ) {
							$closer = $this->get_end_of_input_closer( $text, $type, $start, $end, $text_end );
						}

						if ( null !== $closer ) {
							$closer .= strrev( substr( $closers, 0, $depth ) );
						}
					}

					return array(
						'name'            => $this->decode_property_name( $text, $name_start, $name_end ),
						'name_start'      => $name_start,
						'value_start'     => $value_start,
						'value_end'       => $value_end,
						'important_start' => $important_start,
						'important_end'   => $important_end,
						'after'           => $end,
						'text_end'        => $text_end,
						'closer'          => $closer,
						'value_closer'    => $value_closer,
						'semicolon'       => $has_token,
					);
				}
			}

			if ( ! $has_token ) {
				return null;
			}

			$state = 'list';
		}
	}

	/**
	 * Gets the text that closes an incomplete token at the end of the input.
	 *
	 * An unfinished escape adds nothing to a string. In other tokens that
	 * recognize escapes it represents U+FFFD, so the declaration must be
	 * written from its tokens.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $text     Text the token is in.
	 * @param string $type     Token type.
	 * @param int    $start    Byte offset of the token.
	 * @param int    $end      Byte offset after the token, the end of the input.
	 * @param int    $text_end Byte offset where the written text ends. Moves before a dropped `\`.
	 * @return string|null Closing text, or null when the declaration must be written from its tokens.
	 */
	private function get_end_of_input_closer( string $text, string $type, int $start, int $end, int &$text_end ): ?string {
		switch ( $type ) {
			case WP_CSS_Token_Processor::TOKEN_COMMENT:
				return '*/';

			case WP_CSS_Token_Processor::TOKEN_STRING:
				if ( self::ends_in_escape( $text, $start, $end ) ) {
					--$text_end;
				}

				// The string ends with the quote it starts with.
				return $text[ $start ];

			case WP_CSS_Token_Processor::TOKEN_URL:
				return self::ends_in_escape( $text, $start, $end ) ? null : ')';

			default:
				return null;
		}
	}

	/**
	 * Checks whether a token ends in a `\` that is not escaped.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $text  Text the token is in.
	 * @param int    $start Byte offset of the token.
	 * @param int    $end   Byte offset after the token.
	 * @return bool Whether the token ends in an odd run of `\`.
	 */
	private static function ends_in_escape( string $text, int $start, int $end ): bool {
		$backslashes = 0;
		while ( $end > $start && '\\' === $text[ $end - 1 ] ) {
			--$end;
			++$backslashes;
		}

		return 1 === $backslashes % 2;
	}

	/**
	 * Gets the text get_updated_style() writes for a declaration.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param array  $declaration Declaration from scan_declaration().
	 * @phpstan-param Declaration $declaration
	 * @param string $text        Text the declaration's offsets index.
	 * @return string Declaration text ending in `;`.
	 */
	private function get_declaration_text( array $declaration, string $text ): string {
		if ( null === $declaration['closer'] ) {
			return $this->serialize_declaration_from_tokens( $declaration, $text );
		}

		return substr( $text, $declaration['name_start'], $declaration['text_end'] - $declaration['name_start'] ) . $declaration['closer'] . ';';
	}

	/**
	 * Gets a declaration's value text, with the newline after a final `\` delim.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param array  $declaration Declaration from scan_declaration().
	 * @phpstan-param Declaration $declaration
	 * @param string $text        Text the declaration's offsets index.
	 * @return string Value text.
	 */
	private static function get_value_text( array $declaration, string $text ): string {
		return substr( $text, $declaration['value_start'], $declaration['value_end'] - $declaration['value_start'] ) . $declaration['value_closer'];
	}

	/**
	 * Writes a declaration from its tokens, as serialize_declaration() does.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param array  $declaration Declaration from scan_declaration().
	 * @phpstan-param Declaration $declaration
	 * @param string $text        Text the declaration's offsets index.
	 * @return string Declaration text.
	 */
	private function serialize_declaration_from_tokens( array $declaration, string $text ): string {
		return $this->format_declaration(
			WP_CSS_Token_Serializer::escape_ident( $declaration['name'] ),
			$this->get_serialized_value( $declaration, $text ),
			null !== $declaration['important_start']
		);
	}

	/**
	 * Writes a declaration's value from its tokens.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param array  $declaration Declaration from scan_declaration().
	 * @phpstan-param Declaration $declaration
	 * @param string $text        Text the declaration's offsets index.
	 * @return string Value text.
	 */
	private function get_serialized_value( array $declaration, string $text ): string {
		return WP_CSS_Token_Serializer::serialize( $this->generate_value_tokens( $declaration, $text ) );
	}

	/**
	 * Yields the value tokens of a declaration.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param array  $declaration Declaration from scan_declaration().
	 * @phpstan-param Declaration $declaration
	 * @param string $text        Text the declaration's offsets index.
	 * @return Generator<int, WP_CSS_Token, mixed, void> Value tokens.
	 */
	private function generate_value_tokens( array $declaration, string $text ): Generator {
		return self::generate_tokens( $text, $declaration['value_start'], $declaration['value_end'] - $declaration['value_start'] );
	}

	/**
	 * Yields the tokens of a byte range of a CSS text.
	 *
	 * The text is a parameter, so the generator keeps reading the text it was
	 * given after the processor's style changes.
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @param string $css    CSS text.
	 * @param int    $start  Byte offset of the first token.
	 * @param int    $length Byte length of the range.
	 * @return Generator<int, WP_CSS_Token, mixed, void> Tokens of the range.
	 */
	private static function generate_tokens( string $css, int $start, int $length ): Generator {
		if ( 0 === $length ) {
			return;
		}

		$processor = WP_CSS_Token_Processor::create( $css )->create_range_processor( $start, $length );
		while ( $processor->next_token() ) {
			yield $processor->get_token();
		}
	}

	/**
	 * Parses the text of one declaration that ends in its own `;`.
	 *
	 * The text must be exactly one declaration CSS keeps, ending at a `;` at
	 * depth 0 that is its last byte. A string, URL, comment or block left
	 * open would contain that `;`, and a bad string or bad URL makes CSS drop
	 * the declaration, so neither passes. Text that passes reads the same
	 * between any two declarations of a style, because its first token is
	 * the name and its last token is the `;`.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $text Declaration text.
	 * @return array|null Declaration from scan_declaration(), or null when the text is not one closed declaration.
	 * @phpstan-return Declaration|null
	 */
	private function parse_declaration_text( string $text ): ?array {
		$declaration = $this->scan_declaration( WP_CSS_Token_Processor::create( $text ), $text );

		if (
			null === $declaration ||
			0 !== $declaration['name_start'] ||
			! $declaration['semicolon'] ||
			strlen( $text ) !== $declaration['after']
		) {
			return null;
		}

		return $declaration;
	}

	/**
	 * Makes a declaration the current one after an edit.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param array  $declaration Declaration from scan_declaration() over the text.
	 * @phpstan-param Declaration $declaration
	 * @param string $text        Declaration text.
	 */
	private function replace_current_declaration( array $declaration, string $text ): void {
		$this->start_output();
		$this->current      = $declaration;
		$this->current_text = $text;
	}

	/**
	 * Writes the declarations before the cursor at the first edit.
	 *
	 * @since 7.3.0
	 * @ignore
	 */
	private function start_output(): void {
		if ( null !== $this->output ) {
			return;
		}

		$this->output = '';

		$end = null === $this->current ? $this->cursor_at : $this->current['name_start'];
		if ( 0 === $end ) {
			return;
		}

		$processor = WP_CSS_Token_Processor::create( $this->style )->create_range_processor( 0, $end );
		while ( null !== ( $declaration = $this->scan_declaration( $processor, $this->style ) ) ) {
			self::join( $this->output, $this->get_declaration_text( $declaration, $this->style ) );
		}
	}

	/**
	 * Appends declaration text, after a space unless the text is empty.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $text        Text to extend.
	 * @param string $declaration Declaration text.
	 */
	private static function join( string &$text, string $declaration ): void {
		if ( '' !== $text ) {
			$text .= ' ';
		}

		$text .= $declaration;
	}

	/**
	 * Checks whether the processor's current ident token is `important`, ASCII case-insensitively.
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @param WP_CSS_Token_Processor $processor Processor on an ident token.
	 * @param string                 $text      Text the processor reads.
	 * @return bool Whether the ident is `important`.
	 */
	private function is_important_keyword( WP_CSS_Token_Processor $processor, string $text ): bool {
		$length = $processor->get_token_length();
		if ( $length < 9 ) {
			return false;
		}

		$token_text = substr( $text, $processor->get_token_start(), $length );

		// Without an escape, the value is `important` only when the text is.
		if ( false === strpos( $token_text, '\\' ) ) {
			return 0 === strcasecmp( 'important', $token_text );
		}

		return 0 === strcasecmp( 'important', (string) $processor->get_token()->get_value() );
	}

	/**
	 * Decodes the property name at a byte range of a text.
	 *
	 * @since 7.3.0
	 * @access private
	 * @ignore
	 *
	 * @param string $text  Text the name is in.
	 * @param int    $start Byte offset of the ident token of the name.
	 * @param int    $end   Byte offset after the ident token.
	 * @return string Property name, lowercased unless it is a custom property.
	 */
	private function decode_property_name( string $text, int $start, int $end ): string {
		$name = substr( $text, $start, $end - $start );

		// An ident of only ASCII letters, digits, `-` and `_` is its own value.
		if ( strlen( $name ) !== strspn( $name, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789-_' ) ) {
			$processor = WP_CSS_Token_Processor::create( $text )->create_range_processor( $start, $end - $start );
			$processor->next_token();
			$name = (string) $processor->get_token()->get_value();
		}

		return $this->is_custom_property_name( $name ) ? $name : strtolower( $name );
	}

	/**
	 * Formats a declaration as `name: value;` or `name: value !important;`.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $property_name CSS property name text.
	 * @param string $value         CSS declaration value text.
	 * @param bool   $important     Whether to append !important.
	 * @return string Declaration text.
	 */
	private function format_declaration( string $property_name, string $value, bool $important ): string {
		return $property_name . ': ' . $value . ( $important ? ' !important' : '' ) . ';';
	}

	/**
	 * Writes a declaration value from its tokens.
	 *
	 * Whitespace and comments before and after the value are removed, and the
	 * rest is written as serialize_declaration() writes a value.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $value CSS declaration value.
	 * @return string Value text.
	 */
	private function serialize_value( string $value ): string {
		$processor = WP_CSS_Token_Processor::create( $value );
		$start     = null;
		$end       = 0;
		while ( $processor->next_token() ) {
			$type = $processor->get_token_type();
			if ( WP_CSS_Token_Processor::TOKEN_WHITESPACE !== $type && WP_CSS_Token_Processor::TOKEN_COMMENT !== $type ) {
				$start = $start ?? $processor->get_token_start();
				$end   = $processor->get_token_start() + $processor->get_token_length();
			}
		}

		if ( null === $start ) {
			return '';
		}

		return WP_CSS_Token_Serializer::serialize( self::generate_tokens( $value, $start, $end - $start ) );
	}

	/**
	 * Checks whether two property names match.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $actual Property name from a declaration.
	 * @param string $query  Queried property name.
	 * @return bool Whether the property names match.
	 */
	private function matches_property_name( string $actual, string $query ): bool {
		if ( $this->is_custom_property_name( $actual ) || $this->is_custom_property_name( $query ) ) {
			return $actual === $query;
		}

		return 0 === strcasecmp( $actual, $query );
	}

	/**
	 * Checks whether a property name is a custom property.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $property_name Property name.
	 * @return bool Whether this is a custom property name.
	 */
	private function is_custom_property_name( string $property_name ): bool {
		return strlen( $property_name ) >= 2 && '--' === substr( $property_name, 0, 2 );
	}

	/**
	 * Checks whether a CSS property name is syntactically valid.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $property_name CSS property name.
	 * @return bool Whether the property name is valid.
	 */
	private function is_valid_property_name( string $property_name ): bool {
		if (
			'' === $property_name ||
			false !== strpos( $property_name, '\\' ) ||
			'--' === $property_name
		) {
			return false;
		}

		$processor = WP_CSS_Token_Processor::create( $property_name );
		if ( ! $processor->next_token() ) {
			return false;
		}

		if (
			WP_CSS_Token_Processor::TOKEN_IDENT !== $processor->get_token_type() ||
			$processor->get_token_start() !== 0 ||
			$processor->get_token_length() !== strlen( $property_name )
		) {
			return false;
		}

		if ( $processor->next_token() ) {
			return false;
		}

		$sentinel_processor = WP_CSS_Token_Processor::create( $property_name . ': sentinel' );
		if ( ! $sentinel_processor->next_token() ) {
			return false;
		}

		if (
			WP_CSS_Token_Processor::TOKEN_IDENT !== $sentinel_processor->get_token_type() ||
			$sentinel_processor->get_token_start() !== 0 ||
			$sentinel_processor->get_token_length() !== strlen( $property_name )
		) {
			return false;
		}

		return (
			$sentinel_processor->next_token() &&
			WP_CSS_Token_Processor::TOKEN_COLON === $sentinel_processor->get_token_type()
		);
	}

	/**
	 * Checks whether a CSS declaration value is syntactically safe to insert.
	 *
	 * @since 7.3.0
	 * @ignore
	 *
	 * @param string $value CSS declaration value.
	 * @return bool Whether the value is valid.
	 */
	private function is_valid_declaration_value( string $value ): bool {
		if ( '' === trim( $value, self::WHITESPACE ) ) {
			return false;
		}

		$css            = $value . ';--wp-style-attribute-processor-sentinel:1';
		$processor      = WP_CSS_Token_Processor::create( $css );
		$closers        = '';
		$depth          = 0;
		$has_value      = false;
		$after_bang     = false;
		$found_sentinel = false;

		while ( $processor->next_token() ) {
			$type  = $processor->get_token_type();
			$start = $processor->get_token_start();

			if ( 0 === $depth && WP_CSS_Token_Processor::TOKEN_WHITESPACE !== $type && WP_CSS_Token_Processor::TOKEN_COMMENT !== $type ) {
				// Only the `;` added after the value may end it.
				if ( WP_CSS_Token_Processor::TOKEN_SEMICOLON === $type ) {
					$found_sentinel = strlen( $value ) === $start;
					break;
				}

				// The value must not set its own priority.
				if ( $after_bang && WP_CSS_Token_Processor::TOKEN_IDENT === $type && 0 === strcasecmp( 'important', (string) $processor->get_token()->get_value() ) ) {
					return false;
				}

				$after_bang = WP_CSS_Token_Processor::TOKEN_DELIM === $type && '!' === $css[ $start ];
				$has_value  = true;
			}

			switch ( $type ) {
				case WP_CSS_Token_Processor::TOKEN_BAD_STRING:
				case WP_CSS_Token_Processor::TOKEN_BAD_URL:
					return false;

				case WP_CSS_Token_Processor::TOKEN_RIGHT_PAREN:
				case WP_CSS_Token_Processor::TOKEN_RIGHT_BRACKET:
				case WP_CSS_Token_Processor::TOKEN_RIGHT_BRACE:
					if ( 0 === $depth || self::CLOSING_CHARACTERS[ $type ] !== $closers[ $depth - 1 ] ) {
						return false;
					}
					--$depth;
					break;

				default:
					if ( isset( self::BLOCK_CLOSERS[ $type ] ) ) {
						if ( self::MAX_NESTING_DEPTH === $depth ) {
							return false;
						}
						$closers[ $depth ] = self::BLOCK_CLOSERS[ $type ];
						++$depth;
					}
			}
		}

		return $found_sentinel && $has_value;
	}
}

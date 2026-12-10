<?php
/**
 * Checks of the MyTel Remote website package that need no WordPress.
 *
 *   php -d error_reporting=-1 website/tools/check.php             everything, offline
 *   php -d error_reporting=-1 website/tools/check.php --online    and every external address, asked once
 *
 * tools/check.sh runs this inside the PHP development image, after the
 * syntax check. It reads, writes nothing, prints every failure and exits
 * with 1 when there is one. What it verifies:
 *
 *   - the plugin: nothing newer than PHP 8.0, a guard at the top of every
 *     file, none of the functions that pages which only read have a use for,
 *     the text domain on every translated string;
 *   - the translations, without gettext: every string of the sources is in
 *     the template, every string of the template is translated in both
 *     catalogs, both compiled files say what their catalogs say;
 *   - the preview: every address resolves (a file of the preview, or one of
 *     the public addresses of the product), one h1 and one title per page,
 *     the right language and direction, one canonical address, the hreflang
 *     pair, structured data that parses, no English sentence left on a
 *     Persian page, the assets identical to those of the plugin;
 *   - the stylesheet: logical properties only, no focus ring removed,
 *     nothing loaded.
 *
 * Needs PHP 8.0 or newer with ext-dom, ext-libxml, ext-mbstring and ext-json
 * (and ext-curl for --online). The syntax check under PHP 8.0 itself
 * (tools/check.sh says how) remains the proof that the plugin runs on 8.0;
 * the token check here only guards the file.
 */

declare( strict_types=1 );

const CHECK_DOMAIN = 'mytel-remote-pages';
const CHECK_SITE = 'https://mytel.one';
const CHECK_I18N = '(?:esc_html__|esc_attr__|esc_html_e|esc_attr_e|esc_html_x|esc_attr_x|_x|_ex|__|_e|_n|_nx)';

/** The public addresses of the product. Outside the preview, an address is allowed only under one of them. */
const CHECK_OUTSIDE = array(
	CHECK_SITE,
	'https://remot.mytel.one',
	'https://github.com/mytel-one/MytelRemot',
);

/** Page, language, file in the preview, address, direction, language tag. */
const CHECK_PAGES = array(
	array( 'overview', 'fa', 'index.html', '/remote/', 'rtl', 'fa-IR' ),
	array( 'download', 'fa', 'download/index.html', '/remote/download/', 'rtl', 'fa-IR' ),
	array( 'help', 'fa', 'help/index.html', '/remote/help/', 'rtl', 'fa-IR' ),
	array( 'security', 'fa', 'security/index.html', '/remote/security/', 'rtl', 'fa-IR' ),
	array( 'overview', 'en', 'en/index.html', '/remote/en/', 'ltr', 'en-US' ),
	array( 'download', 'en', 'en/download/index.html', '/remote/en/download/', 'ltr', 'en-US' ),
	array( 'help', 'en', 'en/help/index.html', '/remote/en/help/', 'ltr', 'en-US' ),
	array( 'security', 'en', 'en/security/index.html', '/remote/en/security/', 'ltr', 'en-US' ),
);

/** Functions of PHP 8.1 and later; 8.0 has none of them. */
const CHECK_NEW_FUNCTIONS = array(
	'8.1' => array( 'array_is_list', 'enum_exists', 'fsync', 'fdatasync' ),
	'8.2' => array( 'mysqli_execute_query', 'openssl_cipher_key_length', 'ini_parse_quantity', 'memory_reset_peak_usage', 'libxml_get_external_entity_loader' ),
	'8.3' => array( 'json_validate', 'mb_str_pad', 'mb_trim', 'mb_ltrim', 'mb_rtrim', 'str_increment', 'str_decrement', 'http_get_last_response_headers', 'http_clear_last_response_headers', 'posix_sysconf', 'posix_pathconf', 'posix_fpathconf', 'posix_eaccess' ),
	'8.4' => array( 'array_find', 'array_any', 'array_all', 'array_contains', 'request_parse_body', 'bcdivmod' ),
);

/** Calls that have no place in pages that read a public API and print HTML. */
const CHECK_FORBIDDEN = array(
	'unserialize', 'maybe_unserialize', 'eval', 'assert', 'create_function', 'extract', 'shell_exec', 'exec', 'system', 'passthru',
	'proc_open', 'popen', 'base64_decode', 'gzinflate', 'str_rot13', 'register_rest_route', 'register_rest_field', 'dbDelta',
	'wp_insert_post', 'wp_update_post', 'wp_delete_post', 'wp_insert_term', 'wp_insert_user', 'wp_create_user', 'wp_set_current_user',
	'file_put_contents', 'fopen', 'fwrite', 'unlink', 'mkdir', 'rmdir', 'rename', 'move_uploaded_file', 'tmpfile',
	'curl_init', 'curl_exec', 'curl_close', 'wp_remote_post', 'wp_remote_request', 'wp_mail', 'error_log', 'var_dump', 'print_r', 'var_export',
	'wp_register_script', 'wp_enqueue_script', 'wp_add_inline_script', 'wp_localize_script',
);

$failed  = 0;
$passed  = 0;
$online  = in_array( '--online', $argv, true );
$tools   = __DIR__;
$website = dirname( $tools );
$plugin  = $website . '/wordpress/' . CHECK_DOMAIN;
$preview = $website . '/preview';
$hosts   = array();
$addresses = array();

function verify( bool $ok, string $message ): void {
	global $failed, $passed;
	if ( $ok ) {
		$passed++;
		return;
	}
	$failed++;
	echo 'FAIL  ', $message, PHP_EOL;
}

function read( string $path ): string {
	$data = file_get_contents( $path );
	if ( ! is_string( $data ) ) {
		throw new RuntimeException( "cannot read $path" );
	}
	return $data;
}

/** The code without its comments, so that a check on calls is not misled by a comment that quotes one. The lines stay where they are. */
function code( string $path ): string {
	$out = '';
	foreach ( token_get_all( read( $path ) ) as $token ) {
		if ( ! is_array( $token ) ) {
			$out .= $token;
		} elseif ( in_array( $token[0], array( T_COMMENT, T_DOC_COMMENT ), true ) ) {
			$out .= ' ' . str_repeat( "\n", substr_count( $token[1], "\n" ) );
		} else {
			$out .= $token[1];
		}
	}
	return $out;
}

/** Every call of the pattern: the name, what stands between its parentheses, and where it starts. */
function calls( string $code, string $pattern ): array {
	$out = array();
	$length = strlen( $code );
	if ( ! preg_match_all( $pattern, $code, $matches, PREG_OFFSET_CAPTURE ) ) {
		return $out;
	}
	foreach ( $matches[0] as $match ) {
		$open = strpos( $code, '(', $match[1] );
		$depth = 0;
		$quote = null;
		$end = null;
		for ( $i = $open; $i < $length; $i++ ) {
			$char = $code[ $i ];
			if ( null !== $quote ) {
				if ( '\\' === $char ) {
					$i++;
				} elseif ( $char === $quote ) {
					$quote = null;
				}
				continue;
			}
			if ( "'" === $char || '"' === $char ) {
				$quote = $char;
			} elseif ( '(' === $char ) {
				$depth++;
			} elseif ( ')' === $char ) {
				$depth--;
				if ( 0 === $depth ) {
					$end = $i;
					break;
				}
			}
		}
		if ( null === $end ) {
			continue;
		}
		$out[] = array( $match[0], (string) substr( $code, $open + 1, $end - $open - 1 ), $match[1] );
	}
	return $out;
}

/** The arguments of a call, split at the commas that are outside every string and pair of brackets. */
function arguments( string $args ): array {
	$parts = array();
	$part = '';
	$depth = 0;
	$quote = null;
	$length = strlen( $args );
	for ( $i = 0; $i < $length; $i++ ) {
		$char = $args[ $i ];
		if ( null !== $quote ) {
			$part .= $char;
			if ( '\\' === $char ) {
				$i++;
				$part .= $args[ $i ] ?? '';
			} elseif ( $char === $quote ) {
				$quote = null;
			}
			continue;
		}
		if ( "'" === $char || '"' === $char ) {
			$quote = $char;
		} elseif ( '(' === $char || '[' === $char ) {
			$depth++;
		} elseif ( ')' === $char || ']' === $char ) {
			$depth--;
		} elseif ( ',' === $char && 0 === $depth ) {
			$parts[] = trim( $part );
			$part = '';
			continue;
		}
		$part .= $char;
	}
	if ( '' !== trim( $part ) ) {
		$parts[] = trim( $part );
	}
	return $parts;
}

/** A string literal of PHP. Only \' and \\ are escapes inside single quotes. */
function literal( string $text ): ?string {
	$length = strlen( $text );
	if ( $length < 2 || ( "'" !== $text[0] && '"' !== $text[0] ) || $text[0] !== $text[ $length - 1 ] ) {
		return null;
	}
	return str_replace( array( "\\'", '\\\\' ), array( "'", '\\' ), substr( $text, 1, -1 ) );
}

/** A quoted line of a .po or .pot file. */
function quoted( string $text ): string {
	$text = substr( $text, 1, -1 );
	$out = '';
	$length = strlen( $text );
	for ( $i = 0; $i < $length; $i++ ) {
		if ( '\\' === $text[ $i ] && $i + 1 < $length ) {
			$escapes = array( 'n' => "\n", 't' => "\t", '"' => '"', '\\' => '\\' );
			$out .= $escapes[ $text[ $i + 1 ] ] ?? '';
			$i++;
			continue;
		}
		$out .= $text[ $i ];
	}
	return $out;
}

/** A catalog: msgid => msgstr, the header under ''. A line that is not understood is an error. */
function catalog( string $path ): array {
	$entries = array();
	$current = null;
	$field = null;
	$flush = static function () use ( &$entries, &$current ): void {
		if ( is_array( $current ) && array_key_exists( 'msgid', $current ) ) {
			$entries[ $current['msgid'] ] = $current['msgstr'] ?? '';
		}
		$current = null;
	};
	foreach ( file( $path, FILE_IGNORE_NEW_LINES ) as $number => $line ) {
		if ( '' === trim( $line ) ) {
			$flush();
			continue;
		}
		if ( '#' === $line[0] ) {
			continue;
		}
		if ( preg_match( '/^(msgid_plural|msgid|msgstr(?:\[0\])?|msgctxt)\s+(".*")\s*$/', $line, $m ) ) {
			if ( 'msgid' === $m[1] ) {
				$flush();
			}
			$current = is_array( $current ) ? $current : array();
			$field = in_array( $m[1], array( 'msgstr', 'msgstr[0]' ), true ) ? 'msgstr' : $m[1];
			$current[ $field ] = quoted( $m[2] );
			continue;
		}
		if ( is_array( $current ) && null !== $field && preg_match( '/^\s*(".*")\s*$/', $line, $m ) ) {
			$current[ $field ] .= quoted( $m[1] );
			continue;
		}
		throw new RuntimeException( "$path:" . ( $number + 1 ) . ": not understood: $line" );
	}
	$flush();
	return $entries;
}

/** What a compiled catalog (.mo) says: msgid => msgstr. */
function compiled( string $path ): array {
	$data = read( $path );
	$magic = unpack( 'N', substr( $data, 0, 4 ) )[1];
	if ( 0xde120495 === $magic ) {       // the magic 0x950412de, stored the other way round
		$format = 'V';
	} elseif ( 0x950412de === $magic ) {
		$format = 'N';
	} else {
		throw new RuntimeException( "$path: not a .mo file" );
	}
	$count = unpack( $format, substr( $data, 8, 4 ) )[1];
	$originals = unpack( $format, substr( $data, 12, 4 ) )[1];
	$translations = unpack( $format, substr( $data, 16, 4 ) )[1];
	$map = array();
	for ( $i = 0; $i < $count; $i++ ) {
		$o = unpack( $format . 'size/' . $format . 'offset', substr( $data, $originals + 8 * $i, 8 ) );
		$t = unpack( $format . 'size/' . $format . 'offset', substr( $data, $translations + 8 * $i, 8 ) );
		$original = substr( $data, $o['offset'], $o['size'] );
		$map[ strtok( $original, "\0" ) ] = substr( $data, $t['offset'], $t['size'] );
	}
	return $map;
}

/** Constructs that PHP 8.0 does not have. One entry per find: "line: what (version)". */
function newer_than_80( string $path ): array {
	$tokens = token_get_all( read( $path ) );
	$count = count( $tokens );
	$problems = array();
	$new = array();
	foreach ( CHECK_NEW_FUNCTIONS as $version => $functions ) {
		foreach ( $functions as $function ) {
			$new[ $function ] = $version;
		}
	}
	$text = static function ( int $i ) use ( $tokens ): string {
		$token = $tokens[ $i ] ?? '';
		return is_array( $token ) ? $token[1] : (string) $token;
	};
	$id = static function ( int $i ) use ( $tokens ): int {
		$token = $tokens[ $i ] ?? null;
		return is_array( $token ) ? $token[0] : 0;
	};
	$note = static function ( int $at, string $what ) use ( &$problems, $tokens ): void {
		for ( $j = $at; $j >= 0; $j-- ) {
			if ( is_array( $tokens[ $j ] ) ) {
				$problems[] = $tokens[ $j ][2] . ": $what";
				return;
			}
		}
		$problems[] = "1: $what";
	};

	$paren = 0;        // depth of parentheses
	$params = 0;       // the depth of the parameter list of a function or closure, 0 outside one
	$return = false;   // the tokens of a return type are being read
	$default = false;  // the default value of a parameter is being read
	$const = false;    // a constant is being declared
	for ( $i = 0; $i < $count; $i++ ) {
		$word = $text( $i );
		$here = $id( $i );
		$lower = strtolower( $word );
		$inside = $params > 0 && $paren >= $params;

		if ( defined( 'T_ENUM' ) && T_ENUM === $here ) {
			$note( $i, 'enum (PHP 8.1)' );
		}
		if ( defined( 'T_READONLY' ) && T_READONLY === $here ) {
			$note( $i, 'readonly (PHP 8.1)' );
		}
		if ( T_STRING === $here && isset( $new[ $lower ] ) && '(' === $text( $i + 1 ) && T_FUNCTION !== $id( $i - 1 ) && ! in_array( $text( $i - 1 ), array( '->', '::' ), true ) ) {
			$note( $i, "$word() (PHP {$new[ $lower ]})" );
		}
		if ( T_CONST === $here ) {
			$const = true;
		} elseif ( '(' === $word ) {
			$paren++;
			if ( in_array( $id( $i - 1 ), array( T_FUNCTION, T_FN ), true ) || ( T_STRING === $id( $i - 1 ) && T_FUNCTION === $id( $i - 2 ) ) ) {
				$params = $paren;
			}
		} elseif ( ')' === $word ) {
			if ( $paren === $params ) {
				$params = 0;
				$return = ':' === $text( $i + 1 );
			}
			$paren--;
		} elseif ( ( ',' === $word && $paren === $params ) || '{' === $word || ';' === $word ) {
			$return = false;
			$default = false;
			$const = false;
		} elseif ( '=' === $word && $inside ) {
			$default = true;
		}
		if ( $inside && ! $default && T_STRING === $here && in_array( $lower, array( 'never', 'true', 'false', 'null' ), true ) ) {
			$note( $i, "$word as a type (PHP " . ( 'never' === $lower ? '8.1' : '8.2' ) . ')' );
		}
		if ( ( ( $inside && ! $default ) || $return ) && '&' === $word && T_VARIABLE !== $id( $i + 1 ) ) {
			$note( $i, 'an intersection type (PHP 8.1)' );
		}
		if ( $return && T_STRING === $here && in_array( $lower, array( 'never', 'true', 'false', 'null' ), true ) ) {
			$note( $i, "$word as a return type (PHP " . ( 'never' === $lower ? '8.1' : '8.2' ) . ')' );
		}
		if ( T_NEW === $here && ( $inside || $const ) ) {
			$note( $i, 'new in an initializer (PHP 8.1)' );
		}
		if ( '(' === $word && T_ELLIPSIS === $id( $i + 1 ) && ')' === $text( $i + 2 ) ) {
			$note( $i, '(...) first-class callable (PHP 8.1)' );
		}
		if ( T_CONST === $here && T_STRING === $id( $i + 1 ) && T_STRING === $id( $i + 2 ) ) {
			$note( $i, 'a typed class constant (PHP 8.3)' );
		}
	}
	return $problems;
}

/** The preview page as a document, its drawings taken out first (libxml reads HTML, not SVG). */
function document( string $path ): array {
	$html = (string) preg_replace( '#<svg\b.*?</svg>#s', '<svg></svg>', read( $path ) );
	libxml_use_internal_errors( true );
	$doc = new DOMDocument();
	$loaded = $doc->loadHTML( '<?xml encoding="utf-8" ?>' . $html );
	$errors = array();
	foreach ( libxml_get_errors() as $error ) {
		// libxml reads HTML 4: an element of HTML 5 is not an error of the page.
		if ( LIBXML_ERR_WARNING !== $error->level && ! preg_match( '/^Tag (header|nav|main|article|section|aside|footer|figure|figcaption|svg|bdi|wbr|time|details|summary)\ invalid$/', trim( $error->message ) ) ) {
			$errors[] = trim( $error->message ) . ' (line ' . $error->line . ')';
		}
	}
	libxml_clear_errors();
	libxml_use_internal_errors( false );
	if ( ! $loaded ) {
		throw new RuntimeException( "$path does not load" );
	}
	return array( $doc, new DOMXpath( $doc ), $errors );
}

function values( DOMXpath $xpath, string $query ): array {
	$out = array();
	foreach ( $xpath->query( $query ) as $node ) {
		$out[] = trim( $node->nodeValue );
	}
	return $out;
}

function outside_allowed( string $url ): bool {
	foreach ( CHECK_OUTSIDE as $prefix ) {
		if ( $url === $prefix || 0 === strpos( $url, $prefix . '/' ) || 0 === strpos( $url, $prefix . '#' ) ) {
			return true;
		}
	}
	return false;
}

function first( array $map ): string {
	return implode( ' | ', array_map( 'stripslashes', array_slice( (array) $map, 0, 5 ) ) );
}

/* ------------------------------------------------------------------ plugin */
echo 'Plugin', PHP_EOL;
$sources = array();
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $plugin, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
	if ( 'php' === $file->getExtension() ) {
		$sources[] = $file->getPathname();
	}
}
sort( $sources );
verify( 11 === count( $sources ), count( $sources ) . ' PHP files in the plugin, expected 11' );

$header = read( "$plugin/" . CHECK_DOMAIN . '.php' );
preg_match( '/\*\s*Version:\s*(\S+)/', $header, $version );
preg_match( '/\*\s*Requires PHP:\s*(\S+)/', $header, $php );
preg_match( '/\*\s*Text Domain:\s*(\S+)/', $header, $text_domain );
preg_match( '/\*\s*Requires at least:\s*(\S+)/', $header, $wordpress );
preg_match( '/\*\s*License:\s*(\S+)/', $header, $license );
verify( CHECK_DOMAIN === ( $text_domain[1] ?? '' ), 'the text domain of the plugin header is not ' . CHECK_DOMAIN );
verify( '8.0' === ( $php[1] ?? '' ), 'the plugin header does not say "Requires PHP: 8.0"' );

$source_strings = array();
$translated = 0;
foreach ( $sources as $source ) {
	$name = substr( $source, strlen( $plugin ) + 1 );
	$code = code( $source );
	$line_of = static function ( int $at ) use ( $code ): int {
		return substr_count( substr( $code, 0, $at ), "\n" ) + 1;
	};
	// "<?php" then the guard, a namespaced file with "namespace X;" in between.
	verify( (bool) preg_match( "/^<\?php\s*(?:namespace\s+[\w\\\\]+;\s*)?defined\( ?'(ABSPATH|WP_UNINSTALL_PLUGIN)' ?\) \|\| exit;/", $code ), "$name does not start with defined( 'ABSPATH' ) || exit;" );
	foreach ( newer_than_80( $source ) as $problem ) {
		verify( false, "$name:$problem" );
	}
	foreach ( CHECK_FORBIDDEN as $function ) {
		if ( preg_match_all( '/(?<![\w$>])' . preg_quote( $function, '/' ) . '\s*\(/i', $code, $m, PREG_OFFSET_CAPTURE ) ) {
			verify( false, "$name:{$line_of( $m[0][0][1] )} calls $function()" );
		}
	}
	if ( preg_match_all( '/\$_(GET|POST|REQUEST|COOKIE|FILES|SERVER)\[[^\]]*\]/', $code, $m, PREG_OFFSET_CAPTURE ) ) {
		foreach ( $m[0] as $found ) {
			$allowed = 'includes/class-plugin.php' === $name && in_array( $found[0], array( "\$_SERVER['REQUEST_URI']", "\$_SERVER['QUERY_STRING']" ), true );
			verify( $allowed, "$name:{$line_of( $found[1] )} reads {$found[0]}" );
		}
	}
	if ( false !== strpos( $code, 'file_get_contents' ) ) {
		verify( 'includes/class-html.php' === $name, "$name reads a file" );
	}
	// The text domain: the literal, or a variable of the file that holds the literal and nothing else.
	$domains = array( CHECK_DOMAIN );
	if ( preg_match_all( '/\$(\w+)\s*=\s*\'' . CHECK_DOMAIN . '\';/', $code, $m ) ) {
		$names = array_unique( $m[1] );
		foreach ( $names as $variable ) {
			if ( 1 === preg_match_all( '/\$(' . $variable . ')\s*=[^=]/', $code ) ) {
				$domains[] = '$' . $variable;
			}
		}
	}
	foreach ( calls( $code, '/(?<![\w$>])' . CHECK_I18N . '\s*\(/' ) as $call ) {
		$translated++;
		$parts = arguments( $call[1] );
		$domain = trim( end( $parts ) ?: '' );
		verify( CHECK_DOMAIN === literal( $domain ) || in_array( $domain, $domains, true ), "$name:{$line_of( $call[2] )} is translated without the text domain" );
		$first = literal( $parts[0] ?? '' );
		if ( null === $first ) {
			verify( false, "$name:{$line_of( $call[2] )} translates something that is not a string literal" );
			continue;
		}
		$source_strings[ $first ] = true;
	}
}
verify( $translated > 200, "$translated translated strings in the sources, expected more than 200" );

/* ------------------------------------------------------------- translations */
echo 'Translations', PHP_EOL;
$languages = $plugin . '/languages';
$template = catalog( "$languages/" . CHECK_DOMAIN . '.pot' );
unset( $template[''] );
verify( array() === array_diff_key( $template, $source_strings ), 'in the template but not in the sources: ' . first( array_keys( array_diff_key( $template, $source_strings ) ) ) );
verify( array() === array_diff_key( $source_strings, $template ), 'in the sources but not in the template: ' . first( array_keys( array_diff_key( $source_strings, $template ) ) ) );
verify( ! in_array( '', array_keys( $template ), true ), 'the template has an empty msgid' );

$persian = array();
foreach ( array( 'fa_IR', 'en_US' ) as $locale ) {
	$po = catalog( "$languages/" . CHECK_DOMAIN . "-$locale.po" );
	$mo = compiled( "$languages/" . CHECK_DOMAIN . "-$locale.mo" );
	$meta = $po[''] ?? '';
	unset( $po[''] );
	verify( (bool) preg_match( '/^Language: ' . $locale . '$/m', $meta ), "$locale: the catalog does not say Language: $locale" );
	verify( false !== strpos( $meta, 'charset=UTF-8' ), "$locale: the catalog is not UTF-8" );
	verify( (bool) preg_match( '/^Project-Id-Version: MyTel Remote Pages ' . preg_quote( $version[1] ?? '-', '/' ) . '$/m', $meta ), "$locale: the catalog belongs to another version of the plugin" );
	$common = array_intersect_key( $po, $template );
	$missing = array_diff_key( $template, $po );
	$extra = array_diff_key( $po, $template );
	$empty = array_keys( array_filter( $common, static function ( string $text ): bool {
		return '' === trim( $text );
	} ) );
	verify( array() === $missing, "$locale: not translated: " . first( array_keys( $missing ) ) );
	verify( array() === $extra, "$locale: translated but not in the template: " . first( array_keys( $extra ) ) );
	verify( array() === $empty, "$locale: translated with an empty string: " . first( $empty ) );
	$pattern = '/%(?:\d+\$)?[-+ 0\']?\d*(?:\.\d+)?[bcdeEfFgGosuxX]/';
	foreach ( $common as $msgid => $msgstr ) {
		preg_match_all( $pattern, (string) $msgid, $one );
		preg_match_all( $pattern, (string) $msgstr, $two );
		sort( $one[0] );
		sort( $two[0] );
		verify( $one[0] === $two[0], "$locale: the placeholders differ: " . stripslashes( (string) $msgid ) );
	}
	$stale = 0;
	foreach ( $po as $msgid => $msgstr ) {
		if ( ! array_key_exists( $msgid, $mo ) || $msgstr !== $mo[ $msgid ] ) {
			$stale++;
		}
	}
	verify( 0 === $stale && count( $mo ) === count( $po ) + 1, "$locale: the .mo differs from the .po in $stale strings and has " . ( count( $mo ) - count( $po ) - 1 ) . " entries more" );
	echo '  ', $locale, ': ', count( $po ), " strings, as many as the template\n";
	if ( 'fa_IR' === $locale ) {
		$persian = $po;
	}
}

/* ------------------------------------------------------------------ preview */
echo 'Preview', PHP_EOL;
$shapes = array();
$drawings = array();
foreach ( glob( "$plugin/assets/brand/*.svg" ) ?: array() as $file ) {
	preg_match_all( '/\bd="([^"]*)"/', read( $file ), $m );
	$drawings[ implode( '|', $m[1] ) ] = basename( $file );
}
$inline = 0;
foreach ( CHECK_PAGES as list( $page, $language, $file, $address, $dir, $lang ) ) {
	$label = "$page-$language";
	$path = "$preview/$file";
	if ( ! is_file( $path ) ) {
		verify( false, "$label: $file is missing" );
		continue;
	}
	list( $doc, $xpath, $errors ) = document( $path );
	verify( array() === $errors, "$label: libxml complains: " . implode( '; ', array_slice( $errors, 0, 3 ) ) );
	$root = $xpath->query( '//html' )->item( 0 );
	$body = $xpath->query( '/html/body' )->item( 0 );
	verify( $lang === $root->getAttribute( 'lang' ) && $dir === $root->getAttribute( 'dir' ), "$label: html is {$root->getAttribute('lang')}/{$root->getAttribute('dir')}, expected $lang/$dir" );
	verify( null !== $body && 'mr' === $body->getAttribute( 'class' ), "$label: body does not carry class=\"mr\"" );
	$titles = values( $xpath, '//title' );
	$h1 = $xpath->query( '//h1' );
	verify( 1 === count( $titles ) && '' !== $titles[0] && mb_strlen( $titles[0], 'UTF-8' ) <= 70, "$label: " . count( $titles ) . ' title element(s), ' . mb_strlen( $titles[0] ?? '', 'UTF-8' ) . ' characters' );
	verify( 1 === $h1->length && '' !== trim( $h1->item( 0 )->nodeValue ), "$label: {$h1->length} h1 element(s)" );

	$canon = values( $xpath, '//head/link[@rel="canonical"]/@href' );
	verify( array( CHECK_SITE . $address ) === $canon, "$label: the canonical address is " . implode( ' ', $canon ) . ', expected ' . CHECK_SITE . $address );
	$alternates = array();
	foreach ( $xpath->query( '//head/link[@rel="alternate"][@hreflang]' ) as $link ) {
		$alternates[ $link->getAttribute( 'hreflang' ) ] = $link->getAttribute( 'href' );
	}
	$mine = 'fa' === $language ? $address : '/remote' . substr( $address, strlen( '/remote/en' ) );
	$other = 'fa' === $language ? '/remote/en' . substr( $address, strlen( '/remote' ) ) : $address;
	$expected = array( 'fa-IR' => CHECK_SITE . $mine, 'en-US' => CHECK_SITE . $other, 'x-default' => CHECK_SITE . $mine );
	verify( $expected === $alternates, "$label: the hreflang pair is " . json_encode( $alternates ) );

	$meta = array();
	foreach ( $xpath->query( '//head/meta' ) as $element ) {
		$meta[ $element->getAttribute( 'name' ) . $element->getAttribute( 'property' ) ] = $element->getAttribute( 'content' );
	}
	foreach ( array( 'description', 'og:title', 'og:description', 'og:url', 'og:type', 'og:locale', 'twitter:card' ) as $key ) {
		verify( '' !== trim( $meta[ $key ] ?? '' ), "$label: meta $key is missing or empty" );
	}
	verify( CHECK_SITE . $address === ( $meta['og:url'] ?? '' ), "$label: og:url is not the canonical address" );
	verify( ( 'fa' === $language ? 'fa_IR' : 'en_US' ) === ( $meta['og:locale'] ?? '' ), "$label: og:locale is wrong" );
	verify( ! isset( $meta['og:image'] ) || 1 === preg_match( '#^https://[a-z0-9.-]+/#', $meta['og:image'] ), "$label: og:image is not an https address" );

	$types = array();
	$known = array( 'Organization', 'SoftwareApplication', 'FAQPage' );
	foreach ( $xpath->query( '//script' ) as $script ) {
		verify( 'application/ld+json' === $script->getAttribute( 'type' ) && '' === $script->getAttribute( 'src' ), "$label: a script that is not structured data" );
		$json = json_decode( trim( $script->nodeValue ?? '' ), true );
		$graph = is_array( $json ) ? $json : array( '@context' => '', '@graph' => '' );
		verify( isset( $graph['@context'], $graph['@graph'] ) && is_array( $graph['@graph'] ), "$label: structured data does not parse" );
		foreach ( array_filter( array_column( (array) ( is_array( $graph ) ? $graph['@graph'] ?? array() : array() ), '@type' ) ) as $type ) {
			$types[] = $type;
			verify( in_array( $type, $known, true ), "$label: structured data of the type $type" );
		}
	}
	// The product on its own page, the questions on the help page, the publisher everywhere.
	$wanted = array( 'overview' => array( 'Organization', 'SoftwareApplication' ), 'help' => array( 'FAQPage', 'Organization' ) );
	sort( $types );
	$expected_types = $wanted[ $page ] ?? array( 'Organization' );
	verify( $expected_types === $types, "$label: structured data of " . implode( ', ', $types ) . ', expected ' . implode( ', ', $expected_types ) );
	verify( 0 === $xpath->query( '//*[@onclick or @onload or @onerror or @onfocus or @onmouseover or @formaction] | //form | //input | //button | //iframe | //embed | //object | //base | //style' )->length, "$label: a form, a frame, a style block or an inline event" );

	$ids = array();
	foreach ( $xpath->query( '//*[@id]' ) as $element ) {
		$id = $element->getAttribute( 'id' );
		verify( ! isset( $ids[ $id ] ), "$label: the id \"$id\" is used twice" );
		$ids[ $id ] = true;
	}
	foreach ( array( '//a/@href', '//link/@href', '//img/@src', '//script/@src', '//source/@src', '//use/@href', '//area/@href' ) as $query ) {
		foreach ( $xpath->query( $query ) as $attribute ) {
			$url = trim( $attribute->nodeValue );
			if ( '' === $url ) {
				verify( false, "$label: an empty address" );
			} elseif ( '#' === $url[0] ) {
				verify( isset( $ids[ substr( $url, 1 ) ] ), "$label: $url points at nothing" );
			} elseif ( preg_match( '~^https://([^/?#]+)([/?#].*)?$~', $url, $m ) ) {
				verify( 1 === preg_match( '/^[a-z0-9.-]+(:\d+)?$/', $m[1] ), "$label: an address with a user, a space or an odd host: $url" );
				verify( outside_allowed( $url ), "$label: not one of the public addresses of the product: $url" );
				$addresses[ $url ] = true;
				$hosts[ $m[1] ] = true;
			} else {
				verify( ! preg_match( '~^([a-z][a-z0-9+.-]*:|)//?#~i', $url ), "$label: an address that is neither relative nor https: $url" );
				$target = realpath( dirname( $path ) . '/' . strtok( $url, '?' ) );
				verify( is_string( $target ) && is_file( $target ) && 0 === strpos( str_replace( '\\', '/', $target ), str_replace( '\\', '/', (string) realpath( $preview ) ) . '/' ), "$label: $url is not a file of the preview" );
			}
		}
	}

	// Both languages show the same page.
	$shape = array();
	foreach ( array( 'h1', 'h2', 'h3', 'h4', 'p', 'li', 'a', 'section', 'article' ) as $tag ) {
		$shape[ $tag ] = $xpath->query( '//' . $tag )->length;
	}
	if ( isset( $shapes[ $page ] ) ) {
		foreach ( $shapes[ $page ] as $tag => $number ) {
			verify( $number === $shape[ $tag ], "$label: {$shape[ $tag]} $tag elements, the other language has $number" );
		}
	}
	$shapes[ $page ] = $shape;

	// The drawings of the page are those of the brand files, and the lock-up is the one of the language.
	// (The arrow of an external link is an icon of the stylesheet, not a drawing of the brand.)
	preg_match_all( '#<svg\b[^>]*\baria-hidden="true"[^>]*>.*?</svg>#s', read( $path ), $decorative );
	preg_match_all( '#<svg\b[^>]*\brole="img"[^>]*>.*?</svg>#s', read( $path ), $named );
	$found = array();
	foreach ( array( $decorative[0], $named[0] ) as $blocks ) {
		foreach ( $blocks as $block ) {
			preg_match_all( '/\bd="([^"]*)"/', $block, $m );
			$found[] = $drawings[ implode( '|', $m[1] ) ] ?? 'nothing known';
			$inline++;
		}
	}
	verify( ! in_array( 'nothing known', $found, true ), "$label: a drawing that is not one of the brand files" );
	verify( in_array( 'fa' === $language ? 'mytel-remote-lockup-fa-dark.svg' : 'mytel-remote-lockup-dark.svg', $found, true ), "$label: the lock-up of its language is missing" );
	verify( ( 'overview' === $page ) === in_array( 'mytel-remote-mark.svg', $found, true ), "$label: the product mark is shown or missing where it should not be" );

	// No English sentence left on a Persian page. Names, addresses and labels stay Latin.
	if ( 'fa' === $language ) {
		$raw = read( $path );
		foreach ( array_keys( $persian ) as $msgid ) {
			$sentence = trim( (string) $msgid );
			if ( count( preg_split( '/\s+/', $sentence ) ) < 3 || false !== strpos( $sentence, '%' ) ) {
				continue;
			}
			foreach ( array( $sentence, htmlspecialchars( $sentence, ENT_QUOTES | ENT_HTML401, 'UTF-8' ) ) as $form ) {
				if ( '' !== $form && false !== strpos( $raw, $form ) ) {
					verify( false, "$label: an English sentence is on the Persian page: $sentence" );
					break;
				}
			}
		}
	}
}
verify( $inline >= 8, "$inline drawings in the pages, expected at least 8" );
echo '  ', count( $addresses ), " distinct external addresses, under ", implode( ', ', array_keys( $hosts ) ), PHP_EOL;

/* ----------------------------------------------------------------- the assets */
echo 'Assets', PHP_EOL;
$css = '/assets/mytel-remote-pages.css';
verify( is_file( "$preview$css" ) && hash_file( 'sha256', "$plugin$css" ) === hash_file( 'sha256', "$preview$css" ), 'the stylesheet of the preview is not the one of the plugin' );
$plugin_brand = array();
foreach ( glob( "$plugin/assets/brand/*.svg" ) ?: array() as $file ) {
	$plugin_brand[ basename( $file ) ] = hash_file( 'sha256', $file );
}
$preview_brand = array();
foreach ( glob( "$preview/assets/brand/*.svg" ) ?: array() as $file ) {
	$preview_brand[ basename( $file ) ] = hash_file( 'sha256', $file );
}
verify( array() !== $plugin_brand && $plugin_brand === $preview_brand, 'the brand files of the preview are not those of the plugin' );
// A brand file has to be the file of the brand package: the one of this checkout, or (on a branch
// that is behind main) the one main has. Git is not needed; without it only the checkout counts.
$repository = dirname( $website );
$git = static function ( string $command ) use ( $repository ): ?string {
	static $available = null;
	if ( null === $available ) {
		$version = shell_exec( 'git --version 2>/dev/null' );
		$available = is_string( $version ) && '' !== trim( $version );
	}
	if ( ! $available ) {
		return null;
	}
	$out = shell_exec( 'git -C ' . escapeshellarg( $repository ) . ' ' . $command . ' 2>/dev/null' );
	return is_string( $out ) && '' !== trim( $out ) ? trim( $out ) : null;
};
$brand_package = "$repository/branding/svg";
$behind = 0;
$checked = 0;
foreach ( $plugin_brand as $name => $hash ) {
	if ( is_file( "$brand_package/$name" ) && $hash === hash_file( 'sha256', "$brand_package/$name" ) ) {
		$checked++;
		continue;
	}
	$here = $git( 'hash-object ' . escapeshellarg( "$plugin/assets/brand/$name" ) );
	$there = $git( 'rev-parse -q --verify ' . escapeshellarg( 'main:branding/svg/' . $name ) );
	verify( null !== $here && null !== $there && $here === $there, "$name is not the file of the brand package" );
	$behind++;
}
if ( $behind > 0 ) {
	echo "  $behind brand files are those of main: this checkout is behind it", PHP_EOL;
} elseif ( $checked === count( $plugin_brand ) ) {
	echo '  the brand files are those of branding/svg', PHP_EOL;
} else {
	echo '  branding/svg is not in this checkout: the brand files were not compared with the package', PHP_EOL;
}
foreach ( CHECK_PAGES as list( $page, $language ) ) {
	foreach ( array( 360, 1440 ) as $width ) {
		$shot = "$preview/screenshots/$page-$language-$width.webp";
		$ok = is_file( $shot ) && filesize( $shot ) <= 150 * 1024 && 'RIFF' === substr( read( $shot ), 0, 4 ) && 'WEBP' === substr( read( $shot ), 8, 4 );
		verify( $ok, basename( $shot ) . ' is missing or is not a WebP under 150 KB' );
	}
}
foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $preview, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
	verify( '.' !== $file->getFilename()[0] && in_array( $file->getExtension(), array( 'html', 'css', 'svg', 'webp' ), true ), 'not part of a static preview: ' . substr( $file->getPathname(), strlen( $preview ) + 1 ) );
}

/* --------------------------------------------------------------- stylesheet */
echo 'Stylesheet', PHP_EOL;
$sheet = read( "$plugin$css" );
$physical = '#(?<![\w-])(?:margin|padding|border|inset|scroll-margin|scroll-padding)-(?:left|right)\b|(?<![\w-])(?:left|right)\s*:|text-align\s*:\s*(?:left|right)|float\s*:\s*(?:left|right)\b#i';
preg_match_all( $physical, $sheet, $m, PREG_OFFSET_CAPTURE );
verify( array() === $m[0], 'a physical direction in the stylesheet, line ' . ( $m[0] ? substr_count( substr( $sheet, 0, $m[0][0][1] ), "\n" ) + 1 . ': ' . $m[0][0][0] : '-' ) );
verify( 0 === preg_match( '/@import|\burl\s*\(/i', $sheet ), 'the stylesheet loads or imports something' );
verify( 0 === preg_match( '/outline(?:-style)?\s*:\s*(?:none|0)\b/', $sheet ), 'the stylesheet removes a focus ring' );
foreach ( array( 'prefers-reduced-motion', '@media print', ':focus-visible', 'forced-colors', 'inline-size', 'margin-inline-start', 'color-scheme: dark' ) as $feature ) {
	verify( false !== strpos( $sheet, $feature ), "the stylesheet has no \"$feature\"" );
}

/* --------------------------------------------------------------------- readme */
if ( is_file( "$plugin/readme.txt" ) ) {
	$readme = read( "$plugin/readme.txt" );
	foreach ( array( 'Requires PHP' => (string) ( $php[1] ?? '' ), 'Text Domain' => CHECK_DOMAIN, 'License' => (string) ( $license[1] ?? '' ), 'Requires at least' => (string) ( $wordpress[1] ?? '' ), 'Stable tag' => (string) ( $version[1] ?? '' ) ) as $field => $value ) {
		verify( (bool) preg_match( '/^' . preg_quote( $field, '/' ) . ': *' . preg_quote( $value, '/' ) . '\s*$/m', $readme ), "readme.txt does not say \"$field: $value\"" );
	}
} else {
	echo 'readme.txt: not written yet', PHP_EOL;
}

/* ---------------------------------------------------------------------- guide */
// The guide is Markdown with code in fenced blocks. Its Persian half is wrapped
// for right-to-left reading, and every fenced block in it has to sit in a block
// of its own that is left-to-right: a fence that is displaced puts HTML into
// the code a reader copies. Both halves carry the same code.
echo 'Guide', PHP_EOL;
$guide_lines = array();
$blocks      = array( 'en' => array(), 'fa' => array() );
$half        = 'en';
$inside      = false;
$opened      = 0;
$displaced   = array();
$wrapped     = 0;
$wrappers    = 0;
if ( is_file( "$website/README.md" ) ) {
	$guide_lines = preg_split( '/\r\n|\n|\r/', read( "$website/README.md" ) );
	$count       = count( $guide_lines );
	for ( $number = 0; $number < $count; $number++ ) {
		$line = $guide_lines[ $number ];
		if ( ! $inside && '<div dir="rtl">' === trim( $line ) ) {
			$half = 'fa';
		}
		if ( '<div dir="ltr">' === trim( $line ) && ! $inside ) {
			$wrappers += 'fa' === $half ? 1 : 0;
		}
		if ( 0 !== strpos( $line, '```' ) ) {
			if ( $inside ) {
				$blocks[ $half ][ count( $blocks[ $half] ) - 1 ]['lines'][] = $line;
			}
			continue;
		}
		if ( ! $inside ) {
			$inside = true;
			$opened = $number + 1;
			$blocks[ $half ][] = array( 'language' => trim( substr( $line, 3 ) ), 'lines' => array() );
			// In the Persian half a blank line and the opening wrapper come before the fence.
			if ( 'fa' === $half && array( '<div dir="ltr">', '' ) !== array( trim( $guide_lines[ $number - 2 ] ?? 'x' ), trim( $guide_lines[ $number - 1 ] ?? 'x' ) ) ) {
				$displaced[] = $number + 1;
			} elseif ( 'fa' === $half ) {
				$wrapped++;
			}
		} else {
			$inside = false;
			// … and a blank line and the closing wrapper come after it.
			if ( 'fa' === $half && array( '', '</div>' ) !== array( trim( $guide_lines[ $number + 1 ] ?? 'x' ), trim( $guide_lines[ $number + 2 ] ?? 'x' ) ) ) {
				$displaced[] = $number + 1;
			}
		}
	}
	verify( ! $inside, "README.md: the code block opened on line $opened is never closed" );
	verify( array() === $displaced, 'README.md: code fences of the Persian half that do not sit in a left-to-right block, on lines ' . implode( ', ', $displaced ) );
	verify( $wrappers === count( $blocks['fa'] ), "README.md: the Persian half has $wrappers left-to-right blocks and " . count( $blocks['fa'] ) . ' code blocks' );
	verify( 0 < count( $blocks['en'] ) && count( $blocks['en'] ) === count( $blocks['fa'] ), 'README.md: the English half has ' . count( $blocks['en'] ) . ' code blocks and the Persian half ' . count( $blocks['fa'] ) );

	// What a reader may copy is the same in both languages: comments are prose, and translated.
	$copyable = static function ( array $list ): array {
		$out = array();
		foreach ( $list as $block ) {
			$lines = array();
			foreach ( $block['lines'] as $line ) {
				$line = trim( preg_replace( '/^(\s*)(?:#|\/\/)\s.*$/u', '', trim( $line ) ) );
				$line = trim( preg_split( '/\s+(?:#|\/\/)\s/', $line, 2 )[0] );
				if ( '' !== $line ) {
					$lines[] = $line;
				}
			}
			$out[] = $block['language'] . "\n" . implode( "\n", $lines );
		}
		return $out;
	};
	// What a reader may copy is the same in both languages: comments are prose,
	// and translated. The first block is not compared: it is the tree of the
	// contents, and its descriptions are written in the language of the reader.
	verify( 1 < count( $blocks['en'] ) && array_slice( $copyable( $blocks['en'] ), 1 ) === array_slice( $copyable( $blocks['fa'] ), 1 ), 'README.md: the two halves do not hold the same code' );
	echo '  ', count( $blocks['en'] ), " code blocks in each half, $wrapped of the Persian ones in a left-to-right block", PHP_EOL;
} else {
	echo 'README.md: not written yet', PHP_EOL;
}

/* --------------------------------------------------------------------- online */
if ( $online ) {
	echo 'Online', PHP_EOL;
	// The addresses of the pages of the plugin itself exist only once it is installed; they are not asked.
	$own = array();
	foreach ( CHECK_PAGES as list( , , , $address ) ) {
		$own[ CHECK_SITE . $address ] = true;
	}
	$urls = array();
	$not_asked = 0;
	foreach ( array_keys( $addresses ) as $url ) {
		if ( isset( $own[ $url ] ) ) {
			$not_asked++;
			continue;
		}
		$urls[] = $url;
	}
	sort( $urls );
	echo "  $not_asked addresses are the pages of the plugin: they exist only once it is installed", PHP_EOL;
	if ( array() === $urls ) {
		verify( false, 'no external address was collected' );
	}
	foreach ( $urls as $url ) {
		$curl = curl_init( $url );
		if ( false === $curl ) {
			verify( false, "$url: curl does not start" );
			continue;
		}
		curl_setopt_array( $curl, array(
			CURLOPT_NOBODY => true,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_MAXREDIRS => 5,
			CURLOPT_TIMEOUT => 20,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_USERAGENT => 'MyTel-Remote-pages-check/1.0 (+https://mytel.one)',
			CURLOPT_SSL_VERIFYPEER => true,
		) );
		$body = curl_exec( $curl );
		$status = (int) curl_getinfo( $curl, CURLINFO_RESPONSE_CODE );
		$error = curl_error( $curl );
		verify( false !== $body && $status >= 200 && $status < 300, "$url answers $status $error" );
		echo "  $status $url\n";
	}
}

echo PHP_EOL, "$passed checks passed, $failed failed", PHP_EOL;
exit( $failed > 0 ? 1 : 0 );

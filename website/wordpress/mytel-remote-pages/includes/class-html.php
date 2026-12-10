<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * Small pieces of markup that Content and Document share. Nothing here
 * translates: the callers pass already-safe HTML, and these only assemble it.
 */
final class Html {
	/** The HTML a translated text may contain. */
	private const ALLOWED = array(
		'a'      => array( 'href' => true, 'hreflang' => true, 'lang' => true, 'dir' => true, 'rel' => true, 'class' => true ),
		'bdi'    => array( 'dir' => true, 'lang' => true ),
		'code'   => array( 'dir' => true ),
		'em'     => array(),
		'strong' => array(),
		'br'     => array(),
		// The outward arrow that link() puts behind a link to another site.
		'span'   => array( 'dir' => true, 'lang' => true, 'class' => true, 'aria-hidden' => true ),
		'svg'    => array( 'viewbox' => true, 'width' => true, 'height' => true, 'focusable' => true, 'aria-hidden' => true ),
		'path'   => array( 'd' => true ),
	);

	/** A link with an already-safe label. An address that is not http(s) gives plain text, never a broken link. */
	public static function link( string $url, string $label ): string {
		$url = esc_url( $url, array( 'https', 'http' ) );
		if ( '' === $url ) {
			return $label;
		}
		return '<a href="' . $url . '">' . $label . self::mark_if_external( $url ) . '</a>';
	}

	/** Translated text with HTML placeholders, reduced to the allowed markup. */
	public static function safe( string $html ): string {
		return wp_kses( $html, self::ALLOWED );
	}

	/** A technical value that reads left to right inside any text. */
	public static function code( string $text ): string {
		return '<code dir="ltr">' . esc_html( $text ) . '</code>';
	}

	/** A number, a version or a name in Latin letters inside Persian text. */
	public static function bdi( string $text ): string {
		return '<bdi dir="ltr">' . esc_html( $text ) . '</bdi>';
	}

	/**
	 * A brand mark from assets/brand, inline, so the page waits for nothing.
	 * The path is fixed by the caller; nothing from a request reaches it.
	 *
	 * A decorative mark (the second argument) is hidden from assistive
	 * technology and loses the name and the title the file gives it: the text
	 * around it says what it stands for. Any other mark keeps the name the file
	 * gives it. Only the title inside the mark always goes, so that the page
	 * has exactly one title element, its own. The file itself is not touched.
	 */
	public static function svg( string $file, bool $decorative ): string {
		$path = MYTEL_REMOTE_PAGES_DIR . 'assets/brand/' . $file;
		if ( ! is_file( $path ) || ! is_readable( $path ) ) {
			return '';
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file that ships with the plugin.
		$svg = file_get_contents( $path );
		if ( ! is_string( $svg ) ) {
			return '';
		}
		$svg = preg_replace( '/<\?xml[^>]*\?>\s*/', '', $svg ); // It is HTML here, not XML.
		if ( ! is_string( $svg ) || 1 !== substr_count( $svg, '<svg' ) || ! str_contains( $svg, '</svg>' ) ) {
			return '';
		}
		$svg = preg_replace( '/<title>.*?<\/title>\s*/s', '', $svg );
		if ( ! is_string( $svg ) ) {
			return '';
		}
		if ( $decorative ) {
			$svg = preg_replace( '/\s(?:role|aria-label|aria-labelledby)="[^"]*"/', '', $svg );
			$svg = is_string( $svg ) ? preg_replace( '/<svg\b/', '<svg aria-hidden="true" focusable="false"', $svg, 1 ) : null;
		} else {
			$svg = preg_replace( '/<svg\b/', '<svg focusable="false"', $svg, 1 );
		}
		return is_string( $svg ) ? $svg : '';
	}

	/**
	 * The outward arrow for a link that leaves this site. It holds the arrow
	 * twice, once for each direction of writing; the stylesheet shows one of
	 * them. It is not mirrored with a CSS transform: nothing inside a link is
	 * transformed, so the painting of a link never depends on a stacking
	 * context. What a transform does to the underline of its link was not
	 * measured here, so nothing in this package relies on it.
	 */
	private static function mark_if_external( string $url ): string {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		$site = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! is_string( $host ) || ! is_string( $site ) || strtolower( $host ) === strtolower( $site ) ) {
			return '';
		}
		return '<span class="mr-ext" aria-hidden="true"><svg viewBox="0 0 16 16" width="16" height="16" focusable="false"><path d="M4 12 12 4M6 4h6v6"/><path d="M12 12 4 4M10 4H4v6"/></svg></span>';
	}
}

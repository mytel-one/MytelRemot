<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * The addresses of the four pages in their two languages, as functions of the
 * request path. The default language sits directly under the base address and
 * the other one is spelled out:
 *
 *     fa (default)   /remote/  /remote/download/  /remote/help/  /remote/security/
 *     en             /remote/en/  /remote/en/download/  …
 *
 * Swap the default language in the settings and the two columns trade places.
 */
final class Routes {
	public const PAGES     = array( 'overview', 'download', 'help', 'security' );
	public const LANGUAGES = array( 'fa' => 'fa-IR', 'en' => 'en-US' );

	/** Each language in its own words, for the language switch. Never translated. */
	public const NAMES = array( 'fa' => 'فارسی', 'en' => 'English' );

	/** The first part of every address: "remote", or MYTEL_REMOTE_SLUG when it is a valid slug. */
	public static function slug(): string {
		$slug = defined( 'MYTEL_REMOTE_SLUG' ) ? (string) constant( 'MYTEL_REMOTE_SLUG' ) : 'remote';
		return 1 === preg_match( '/^[a-z0-9](?:[a-z0-9-]{0,30}[a-z0-9])?$/', $slug ) ? $slug : 'remote';
	}

	public static function default_language(): string {
		$language = Settings::get( 'default_language' );
		return is_string( $language ) && isset( self::LANGUAGES[ $language ] ) ? $language : 'fa';
	}

	public static function other( string $language ): string {
		return 'fa' === $language ? 'en' : 'fa';
	}

	/** The address without the domain and without slashes: "remote/en/download". */
	public static function path( string $page, string $language ): string {
		$parts = array( self::slug() );
		if ( $language !== self::default_language() ) {
			$parts[] = $language;
		}
		if ( 'overview' !== $page ) {
			$parts[] = $page;
		}
		return implode( '/', $parts );
	}

	/** The canonical address, absolute, with a trailing slash. */
	public static function url( string $page, string $language ): string {
		return home_url( '/' . self::path( $page, $language ) . '/' );
	}

	/** The same address relative to the domain: "/remote/download/". */
	public static function link( string $page, string $language ): string {
		return wp_make_link_relative( self::url( $page, $language ) );
	}

	/**
	 * Reads a page and a language from a request path, or returns null when the
	 * path is not one of the pages. The default language may be spelled out
	 * ("/remote/fa/download/"); the caller redirects that to the canonical form.
	 *
	 * @return array{page: string, lang: string}|null
	 */
	public static function match( string $request ): ?array {
		$parts = explode( '/', trim( $request, '/' ) );
		if ( array_shift( $parts ) !== self::slug() ) {
			return null;
		}

		$language = self::default_language();
		$page     = 'overview';

		$next = array_shift( $parts );
		if ( null !== $next && isset( self::LANGUAGES[ $next ] ) ) {
			$language = $next;
			$next     = array_shift( $parts );
		}
		if ( null !== $next ) {
			if ( ! in_array( $next, self::PAGES, true ) ) {
				return null;
			}
			$page = $next;
		}

		// Anything after the page ("remote/download/extra") is not a page.
		if ( array() !== $parts ) {
			return null;
		}

		return array(
			'page' => $page,
			'lang' => $language,
		);
	}

	/**
	 * The rewrite rules. They list both languages on purpose, so they stay
	 * correct whichever language is the default; the page is then matched from
	 * the path (match()) and the query variables only keep WordPress from
	 * treating the address as a 404.
	 *
	 * @return array<string, string> Regular expression => query string.
	 */
	public static function rewrite_rules(): array {
		$slug   = self::slug();
		$others = implode( '|', array_diff( self::PAGES, array( 'overview' ) ) );
		$page   = Plugin::QUERY_PAGE;
		$lang   = Plugin::QUERY_LANG;

		return array(
			"^{$slug}/?$"                          => "index.php?{$page}=overview&{$lang}=" . self::default_language(),
			"^{$slug}/(fa|en)/?$"                  => "index.php?{$page}=overview&{$lang}=\$matches[1]",
			"^{$slug}/({$others})/?$"              => "index.php?{$page}=\$matches[1]&{$lang}=" . self::default_language(),
			"^{$slug}/(fa|en)/({$others})/?$"      => "index.php?{$page}=\$matches[2]&{$lang}=\$matches[1]",
		);
	}
}

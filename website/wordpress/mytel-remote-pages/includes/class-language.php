<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * The two catalogs of this text domain: fa_IR and en_US in languages/.
 *
 * switch_to_locale() is deliberately not used. It refuses a language whose
 * core language pack is not installed, which would turn the Persian pages
 * English on a site that is not Persian, and it rebuilds every loaded domain.
 * Only this plugin's own text domain is exchanged here, with the core
 * load_textdomain() under the page language's own locale; the core registry
 * resolves the file, so a catalog edited in WordPress
 * (wp-content/languages/plugins/) still wins over the bundled one.
 */
final class Language {
	public static function locale( string $language ): string {
		return 'fa' === $language ? 'fa_IR' : 'en_US';
	}

	/**
	 * Renders in one page language. When that is the language of the site
	 * nothing changes. Otherwise the catalog of the page language is loaded
	 * for this text domain, and the site's catalog is back in charge after.
	 *
	 * @param callable():string $render Prints nothing; returns the HTML.
	 */
	public static function render( string $language, callable $render ): string {
		global $l10n, $wp_textdomain_registry;

		$domain     = Plugin::TEXT_DOMAIN;
		$locale     = self::locale( $language );
		$site       = determine_locale();
		$controller = \WP_Translation_Controller::get_instance();

		if ( $locale === $site ) {
			return $render();
		}

		load_plugin_textdomain( $domain, false, dirname( plugin_basename( MYTEL_REMOTE_PAGES_FILE ) ) . '/languages' );
		$previous = $l10n[ $domain ] ?? null;
		$path     = $wp_textdomain_registry->get( $domain, $locale );
		$loaded   = is_string( $path ) && '' !== $path
			&& load_textdomain( $domain, $path . $domain . '-' . $locale . '.mo', $locale );
		if ( ! $loaded ) {
			// Without a catalog, the source strings (English) are the better fallback
			// than the site's language.
			$l10n[ $domain ] = new \NOOP_Translations();
		}

		try {
			return $render();
		} finally {
			$controller->set_locale( $site );
			unset( $l10n[ $domain ] );
			if ( null !== $previous ) {
				$l10n[ $domain ] = $previous;
			}
		}
	}
}

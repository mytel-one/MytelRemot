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
 * load_textdomain() under the page language's own locale. A catalog edited
 * in WordPress (wp-content/languages/plugins/) wins over the bundled one.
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
		global $l10n;

		$domain     = Plugin::TEXT_DOMAIN;
		$locale     = self::locale( $language );
		$site       = determine_locale();
		$controller = \WP_Translation_Controller::get_instance();

		if ( $locale === $site ) {
			return $render();
		}

		// The two files are named here; the registry of WordPress is not asked
		// for them. On WordPress 6.5 and 6.6 load_plugin_textdomain() returns
		// before it registers the folder of the plugin as soon as a catalog for
		// the language of the site is found, and the registry then knows
		// nothing about the other language.
		$previous = $l10n[ $domain ] ?? null;
		$mofile   = $domain . '-' . $locale . '.mo';
		$loaded   = load_textdomain( $domain, WP_LANG_DIR . '/plugins/' . $mofile, $locale )
			|| load_textdomain( $domain, MYTEL_REMOTE_PAGES_DIR . 'languages/' . $mofile, $locale );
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

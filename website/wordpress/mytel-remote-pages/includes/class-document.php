<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * One page as HTML: the head, the header and the footer around the Content.
 *
 * Standalone, it is the whole document (the plugin prints it and exits).
 * Embedded, it is one block inside a page of the site. The head is written
 * here on purpose and not left to the theme: the title, the description, the
 * canonical address, hreflang, Open Graph and the structured data have to say
 * the same thing in both languages, and nothing else may add a second one.
 */
final class Document {
	private string $page;
	private string $language;
	private bool $embedded;
	private Content $content;

	private function __construct( string $page, string $language, bool $embedded ) {
		$this->page     = $page;
		$this->language = $language;
		$this->embedded = $embedded;
		$this->content  = new Content( $page, $language, $embedded ? 1 : 0 );
	}

	/** Call inside Language::render(), where the texts are translated for the page language. */
	public static function render( string $page, string $language, bool $embedded ): string {
		return ( new self( $page, $language, $embedded ) )->html();
	}

	/** The structured data on its own, for an embedded page that asks for it. */
	public static function schema_script( string $page, string $language ): string {
		return ( new self( $page, $language, true ) )->schema();
	}

	private function html(): string {
		$locale = Routes::LANGUAGES[ $this->language ];
		$dir    = 'fa' === $this->language ? 'rtl' : 'ltr';

		if ( $this->embedded ) {
			return '<div class="mr mr-embed" lang="' . esc_attr( $locale ) . '" dir="' . esc_attr( $dir ) . '">'
				. '<div class="mr-main">' . $this->content->html() . '</div></div>';
		}

		return "<!DOCTYPE html>\n<html lang=\"{$locale}\" dir=\"{$dir}\">\n<head>\n" . $this->head()
			. "</head>\n<body class=\"mr\">\n"
			. '<a class="mr-skip" href="#mr-main">' . esc_html__( 'Skip to content', 'mytel-remote-pages' ) . '</a>' . "\n"
			. $this->header()
			. '<main id="mr-main" class="mr-main" tabindex="-1">' . $this->content->html() . '</main>' . "\n"
			. $this->footer()
			. "</body>\n</html>\n";
	}

	private function head(): string {
		$url = Routes::url( $this->page, $this->language );

		$out = "<meta charset=\"UTF-8\">\n"
			. "<meta name=\"viewport\" content=\"width=device-width, initial-scale=1\">\n"
			. '<title>' . esc_html( Content::title( $this->page ) ) . "</title>\n"
			. '<meta name="description" content="' . esc_attr( Content::description( $this->page ) ) . "\">\n"
			. '<link rel="canonical" href="' . esc_url( $url ) . "\">\n";

		foreach ( Routes::LANGUAGES as $language => $locale ) {
			$out .= '<link rel="alternate" hreflang="' . esc_attr( $locale ) . '" href="' . esc_url( Routes::url( $this->page, $language ) ) . "\">\n";
		}
		$out .= '<link rel="alternate" hreflang="x-default" href="' . esc_url( Routes::url( $this->page, Routes::default_language() ) ) . "\">\n";

		$out .= '<meta name="theme-color" content="#020914">' . "\n"
			. '<meta name="color-scheme" content="dark">' . "\n"
			. '<link rel="icon" href="' . esc_url( $this->asset_url( 'brand/mytel-remote-icon.svg' ) ) . '" type="image/svg+xml">' . "\n"
			. $this->opengraph( $url );

		$font = Settings::url( 'font_stylesheet_url' );
		if ( '' !== $font ) {
			$out .= '<link rel="stylesheet" href="' . esc_url( $font ) . "\">\n";
		}

		return $out . '<link rel="stylesheet" href="' . esc_url( $this->asset_url( 'mytel-remote-pages.css' ) ) . "\">\n" . $this->schema();
	}

	private function opengraph( string $url ): string {
		$locale = str_replace( '-', '_', Routes::LANGUAGES[ $this->language ] );
		$other  = str_replace( '-', '_', Routes::LANGUAGES[ Routes::other( $this->language ) ] );
		$image  = Settings::url( 'social_image_url' );

		$out = '<meta property="og:type" content="website">' . "\n"
			. '<meta property="og:site_name" content="MyTel Remote">' . "\n"
			. '<meta property="og:locale" content="' . esc_attr( $locale ) . '">' . "\n"
			. '<meta property="og:locale:alternate" content="' . esc_attr( $other ) . '">' . "\n"
			. '<meta property="og:url" content="' . esc_url( $url ) . "\">\n"
			. '<meta property="og:title" content="' . esc_attr( Content::title( $this->page ) ) . "\">\n"
			. '<meta property="og:description" content="' . esc_attr( Content::description( $this->page ) ) . "\">\n"
			. '<meta name="twitter:card" content="' . ( '' !== $image ? 'summary_large_image' : 'summary' ) . "\">\n"
			. '<meta name="twitter:title" content="' . esc_attr( Content::title( $this->page ) ) . "\">\n"
			. '<meta name="twitter:description" content="' . esc_attr( Content::description( $this->page ) ) . "\">\n";

		if ( '' !== $image ) {
			$out .= '<meta property="og:image" content="' . esc_url( $image ) . "\">\n" . '<meta name="twitter:image" content="' . esc_url( $image ) . "\">\n";
		}
		return $out;
	}

	/**
	 * Schema.org in a @graph: the Organization on every page, the
	 * SoftwareApplication on the overview, the FAQPage on the help page.
	 * Only what the pages themselves say; no rating, no price, no version.
	 */
	private function schema(): string {
		$home  = home_url( '/' );
		$graph = array();

		if ( ! $this->embedded ) {
			$graph[] = array(
				'@type' => 'Organization',
				'@id'   => $home . '#organization',
				'name'  => 'MyTel.one',
				'url'   => $home,
			);
		}

		if ( 'overview' === $this->page ) {
			$graph[] = array(
				'@type'               => 'SoftwareApplication',
				'@id'                 => Routes::url( 'overview', $this->language ) . '#software',
				'name'                => 'MyTel Remote',
				'url'                 => Routes::url( 'overview', $this->language ),
				'description'         => Content::description( 'overview' ),
				'applicationCategory' => 'BusinessApplication',
				'inLanguage'          => array_values( Routes::LANGUAGES ),
				'license'             => Settings::url( 'license_url' ),
				'author'              => array( '@id' => $home . '#organization' ),
			);
		}

		if ( 'help' === $this->page ) {
			$questions = array();
			foreach ( Content::faq_entries() as $entry ) {
				$questions[] = array(
					'@type'          => 'Question',
					'name'           => html_entity_decode( $entry[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
					'acceptedAnswer' => array(
						'@type' => 'Answer',
						'text'  => html_entity_decode( $entry[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
					),
				);
			}
			$graph[] = array(
				'@type'      => 'FAQPage',
				'@id'        => Routes::url( 'help', $this->language ) . '#faq',
				'mainEntity' => $questions,
			);
		}

		if ( array() === $graph ) {
			return '';
		}

		$json = wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		if ( ! is_string( $json ) ) {
			return '';
		}
		return '<script type="application/ld+json">' . str_replace( '<', '\\u003C', $json ) . '</script>' . "\n";
	}

	private function header(): string {
		$items = '';
		foreach ( Routes::PAGES as $page ) {
			$items .= '<li><a href="' . esc_url( Routes::link( $page, $this->language ) ) . '"'
				. ( $page === $this->page ? ' aria-current="page"' : '' ) . '>' . esc_html( Content::page_name( $page ) ) . '</a></li>';
		}

		$other = Routes::other( $this->language );
		// Each language has its own lock-up, and each carries its name in that
		// language (aria-label in the file), which names the link to the home page.
		$lockup = 'fa' === $this->language ? 'mytel-remote-lockup-fa-dark.svg' : 'mytel-remote-lockup-dark.svg';
		$home   = '<a class="mr-brand" href="' . esc_url( home_url( '/' ) ) . '">' . Html::svg( $lockup, false ) . '</a>';
		$switch = '<div class="mr-header__lang"><a href="' . esc_url( Routes::link( $this->page, $other ) ) . '" hreflang="'
			. esc_attr( Routes::LANGUAGES[ $other ] ) . '" lang="' . esc_attr( Routes::LANGUAGES[ $other ] ) . '" dir="'
			. ( 'fa' === $other ? 'rtl' : 'ltr' ) . '">' . esc_html( Routes::NAMES[ $other ] ) . '</a></div>';

		return '<header class="mr-header"><div class="mr-container mr-header__row">' . $home . $switch
			. '<nav class="mr-nav" aria-label="' . esc_attr__( 'Product pages', 'mytel-remote-pages' ) . '"><ul>' . $items . '</ul></nav></div></header>' . "\n";
	}

	private function footer(): string {
		$links = array(
			Html::link( Settings::url( 'documentation_url' ), esc_html__( 'Documentation', 'mytel-remote-pages' ) ),
			Html::link( Releases::releases_url(), esc_html__( 'Releases', 'mytel-remote-pages' ) ),
			Html::link( Settings::url( 'security_policy_url' ), esc_html__( 'Security policy', 'mytel-remote-pages' ) ),
			Html::link( Settings::url( 'known_limitations_url' ), esc_html__( 'Known limitations', 'mytel-remote-pages' ) ),
			Html::link( Settings::url( 'license_url' ), esc_html__( 'License', 'mytel-remote-pages' ) ),
		);
		$items  = implode( '', array_map( static function ( string $link ): string {
			return '<li>' . $link . '</li>';
		}, $links ) );
		$year   = Format::year( time(), $this->language );

		return '<footer class="mr-footer"><div class="mr-container">'
			. '<nav aria-label="' . esc_attr__( 'Project links', 'mytel-remote-pages' ) . '"><ul>' . $items . '</ul></nav>'
			. '<p>' . sprintf( esc_html__( '© %s MyTel.one', 'mytel-remote-pages' ), $year ) . '</p>'
			. '</div></footer>' . "\n";
	}

	/** A file that ships with the plugin, relative to the domain, with the version for caches. */
	private function asset_url( string $file ): string {
		return wp_make_link_relative( plugins_url( 'assets/' . $file, MYTEL_REMOTE_PAGES_FILE ) ) . '?ver=' . MYTEL_REMOTE_PAGES_VERSION;
	}
}

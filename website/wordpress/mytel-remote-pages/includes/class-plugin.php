<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * Wires the plugin to WordPress. The parts live in the other classes:
 * Routes (addresses), Settings (the options page), Releases (the GitHub
 * releases), Content (the translatable pages) and Document (the HTML around
 * them, with Language for the two catalogs and Format for dates and sizes).
 */
final class Plugin {
	public const TEXT_DOMAIN = 'mytel-remote-pages';
	public const QUERY_PAGE  = 'mytel_remote_page';
	public const QUERY_LANG  = 'mytel_remote_lang';
	public const STYLE_HANDLE = 'mytel-remote-pages';

	private static bool $booted = false;

	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		add_action( 'init', array( self::class, 'init' ) );
		add_action( 'template_redirect', array( self::class, 'handle_request' ), 0 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'maybe_enqueue_style' ) );
		add_shortcode( 'mytel_remote', array( self::class, 'shortcode' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( MYTEL_REMOTE_PAGES_FILE ), array( self::class, 'action_links' ) );

		Settings::hooks();

		register_activation_hook( MYTEL_REMOTE_PAGES_FILE, array( self::class, 'activate' ) );
		register_deactivation_hook( MYTEL_REMOTE_PAGES_FILE, array( self::class, 'deactivate' ) );
	}

	public static function init(): void {
		load_plugin_textdomain(
			self::TEXT_DOMAIN,
			false,
			dirname( plugin_basename( MYTEL_REMOTE_PAGES_FILE ) ) . '/languages'
		);
		self::register_rewrite_rules();
		add_filter( 'query_vars', array( self::class, 'query_vars' ) );
	}

	/** Four pages, two languages: the rules are static, the default language is a setting. */
	public static function register_rewrite_rules(): void {
		foreach ( Routes::rewrite_rules() as $regex => $target ) {
			add_rewrite_rule( $regex, $target, 'top' );
		}
	}

	/** @param string[] $vars Public query variables. @return string[] */
	public static function query_vars( $vars ): array {
		$vars   = is_array( $vars ) ? $vars : array();
		$vars[] = self::QUERY_PAGE;
		$vars[] = self::QUERY_LANG;
		return $vars;
	}

	/**
	 * Serves a page when the requested path is one of the eight addresses.
	 * The path is matched here, not read from the query variables, so nobody
	 * can reach a page by adding ?mytel_remote_page=… to another address.
	 */
	public static function handle_request(): void {
		global $wp;

		$request = isset( $wp->request ) && is_string( $wp->request ) ? $wp->request : '';
		$route   = Routes::match( $request );
		if ( null === $route ) {
			self::refuse_an_old_address();
			return;
		}

		// Every other spelling (the default language spelled out, no final slash)
		// is redirected to the one canonical address.
		if ( trim( $request, '/' ) !== Routes::path( $route['page'], $route['lang'] ) || ! self::request_ends_with_slash() ) {
			wp_safe_redirect( Routes::url( $route['page'], $route['lang'] ) . self::query_string(), 301 );
			exit;
		}

		status_header( 200 );
		header( 'Content-Type: text/html; charset=' . preg_replace( '/[^A-Za-z0-9\-_]/', '', (string) get_option( 'blog_charset' ) ) );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Document::render() escapes every value it prints.
		echo Language::render(
			$route['lang'],
			static function () use ( $route ): string {
				return Document::render( $route['page'], $route['lang'], false );
			}
		);
		exit;
	}

	/**
	 * The base address was changed in wp-config.php, and the addresses of the
	 * site were not rebuilt: the stored ones still lead to this plugin, under
	 * the base that was left behind. WordPress would then show its home page
	 * under such an address, with the status 200. The address is no page: the
	 * visitor and a search engine get a 404, until the addresses are rebuilt.
	 */
	private static function refuse_an_old_address(): void {
		global $wp, $wp_rewrite, $wp_query;

		$rule   = isset( $wp->matched_rule ) && is_string( $wp->matched_rule ) ? $wp->matched_rule : '';
		$rules  = is_object( $wp_rewrite ) && method_exists( $wp_rewrite, 'wp_rewrite_rules' ) ? (array) $wp_rewrite->wp_rewrite_rules() : array();
		$target = '' !== $rule && isset( $rules[ $rule ] ) && is_string( $rules[ $rule ] ) ? $rules[ $rule ] : '';
		if ( false === strpos( $target, self::QUERY_PAGE . '=' ) ) {
			return;
		}
		if ( $wp_query instanceof \WP_Query ) {
			$wp_query->set_404();
		}
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * Whether the address of the request ends with a slash, as the canonical
	 * address does. WordPress trims the slashes before it hands the path over,
	 * so the raw address is read here; only its last character matters.
	 */
	private static function request_ends_with_slash(): bool {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = wp_parse_url( $uri, PHP_URL_PATH );
		return ! is_string( $path ) || '' === $path || '/' === substr( $path, -1 );
	}

	/** The query string of the current request, kept for the canonical redirect. */
	private static function query_string(): string {
		$query = isset( $_SERVER['QUERY_STRING'] ) ? (string) wp_unslash( $_SERVER['QUERY_STRING'] ) : '';
		$query = preg_replace( '/[^A-Za-z0-9\-._~%!$&\'()*+,;=:@\/?\[\]]/', '', $query );
		return ( '' === $query ) ? '' : '?' . $query;
	}

	/**
	 * Embeds a page: [mytel_remote page="download" lang="fa" schema="no"].
	 * The heading levels drop by one, because the page around it owns its h1.
	 *
	 * @param array<string,string>|string $attributes Shortcode attributes.
	 */
	public static function shortcode( $attributes ): string {
		$attributes = shortcode_atts(
			array(
				'page'  => 'overview',
				'lang'  => Routes::default_language(),
				'schema' => 'no',
			),
			is_array( $attributes ) ? $attributes : array(),
			'mytel_remote'
		);

		$page = in_array( $attributes['page'], Routes::PAGES, true ) ? $attributes['page'] : 'overview';
		$lang = isset( Routes::LANGUAGES[ $attributes['lang'] ] ) ? $attributes['lang'] : Routes::default_language();
		$schema = in_array( $attributes['schema'], array( 'yes', '1', 'true' ), true );

		self::enqueue_style();
		return Language::render(
			$lang,
			static function () use ( $page, $lang, $schema ): string {
				return Document::render( $page, $lang, true ) . ( $schema ? Document::schema_script( $page, $lang ) : '' );
			}
		);
	}

	public static function enqueue_style(): void {
		wp_enqueue_style(
			self::STYLE_HANDLE,
			plugins_url( 'assets/mytel-remote-pages.css', MYTEL_REMOTE_PAGES_FILE ),
			array(),
			MYTEL_REMOTE_PAGES_VERSION
		);
	}

	/**
	 * Loads the stylesheet in the head of a post that carries the shortcode.
	 * Shortcodes run too late for the head, so WordPress would otherwise print
	 * the stylesheet at the end of the body (shortcode() still asks for it).
	 */
	public static function maybe_enqueue_style(): void {
		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$elementor = (string) get_post_meta( $post->ID, '_elementor_data', true );
		if ( has_shortcode( $post->post_content, 'mytel_remote' ) || str_contains( $elementor, 'mytel_remote' ) ) {
			self::enqueue_style();
		}
	}

	/** @param string[] $links Plugin action links. @return string[] */
	public static function action_links( $links ): array {
		$settings = '<a href="' . esc_url( admin_url( 'options-general.php?page=' . Settings::PAGE_SLUG ) ) . '">'
			. esc_html__( 'Settings', 'mytel-remote-pages' ) . '</a>';
		return is_array( $links ) ? array( 'settings' => $settings ) + $links : array( $settings );
	}

	/** Activation: the rules of a plugin that is being activated were not registered by init. */
	public static function activate(): void {
		self::register_rewrite_rules();
		flush_rewrite_rules();
	}

	/**
	 * Deactivation: drop the cached releases and remove this plugin's rules from
	 * the stored list. A flush here would keep them, because init ran while the
	 * plugin was still active and registered them.
	 */
	public static function deactivate(): void {
		Releases::forget();
		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) ) {
			return;
		}
		$prefix = '^' . Routes::slug() . '/';
		foreach ( array_keys( $rules ) as $regex ) {
			if ( is_string( $regex ) && str_starts_with( $regex, $prefix ) ) {
				unset( $rules[ $regex ] );
			}
		}
		update_option( 'rewrite_rules', $rules );
	}
}

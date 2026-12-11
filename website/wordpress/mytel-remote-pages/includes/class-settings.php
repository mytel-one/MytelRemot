<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * The options page (Settings > MyTel Remote) and the one option it writes.
 * Every value is validated when it is saved and validated again where it is
 * used, so a damaged row in the database cannot put anything on a page.
 */
final class Settings {
	public const OPTION         = 'mytel_remote_pages_settings';
	public const GROUP          = 'mytel_remote_pages_group';
	public const PAGE_SLUG      = 'mytel-remote-pages';
	public const CAPABILITY     = 'manage_options';
	public const REFRESH_ACTION = 'mytel_remote_refresh';

	public const DEFAULTS = array(
		'github_repository'      => 'mytel-one/MytelRemot',
		'default_language'       => 'fa',
		'official_service_live'  => 0,
		'packages_signed'        => 0,
		'official_service_url'   => 'https://remot.mytel.one',
		'documentation_url'      => 'https://github.com/mytel-one/MytelRemot',
		// Every address is one that exists on the public default branch (read on
		// 2026-12-10); see website/README.md for the day they are read again.
		'installation_guide_url' => 'https://github.com/mytel-one/MytelRemot/blob/main/docs/INSTALLATION.md',
		'security_policy_url'    => 'https://github.com/mytel-one/MytelRemot/blob/main/SECURITY.md',
		'known_limitations_url'  => 'https://github.com/mytel-one/MytelRemot/blob/main/docs/KNOWN_LIMITATIONS.md',
		'license_url'            => 'https://github.com/mytel-one/MytelRemot/blob/main/LICENSE',
		'support_url'            => 'https://mytel.one',
		'font_stylesheet_url'    => 'https://mytel.one/wp-content/uploads/mytel-fonts/vazirmatn-v33.003/Vazirmatn-local.css?ver=33.003',
		'social_image_url'       => '',
	);

	public static function hooks(): void {
		add_action( 'admin_menu', array( self::class, 'add_page' ) );
		add_action( 'admin_init', array( self::class, 'register' ) );
		add_action( 'admin_post_' . self::REFRESH_ACTION, array( self::class, 'refresh' ) );
		// Saved settings make the cached answer of GitHub outdated.
		add_action( 'update_option_' . self::OPTION, array( self::class, 'forget_releases' ), 10, 2 );
	}

	/** The saved settings on top of the defaults; keys that are unknown are dropped. */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			return self::DEFAULTS;
		}
		return array_merge( self::DEFAULTS, array_intersect_key( $stored, self::DEFAULTS ) );
	}

	/** @return mixed A value that went through sanitize(), or its default. */
	public static function get( string $key ) {
		$all = self::all();
		return array_key_exists( $key, $all ) ? $all[ $key ] : null;
	}

	/**
	 * A setting that is an address, for an attribute. A value that is not a
	 * complete http or https address falls back to the default; when the
	 * setting is optional there is no default and the result is empty.
	 */
	public static function url( string $key ): string {
		$value   = self::get( $key );
		$address = is_string( $value ) ? self::complete_url( $value ) : '';
		if ( '' === $address && empty( self::fields()[ $key ]['optional'] ) ) {
			$address = self::complete_url( (string) self::DEFAULTS[ $key ] );
		}
		return $address;
	}

	/**
	 * A complete http or https address, or '' for anything else: another
	 * protocol, no protocol, no host. esc_url_raw() alone is not enough: it
	 * lets an address without a protocol through as it is.
	 */
	private static function complete_url( string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		$parts = wp_parse_url( $value );
		if ( ! is_array( $parts ) || empty( $parts['host'] ) || empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return '';
		}
		return esc_url_raw( $value, array( 'https', 'http' ) );
	}

	public static function flag( string $key ): bool {
		return 1 === (int) self::get( $key );
	}

	public static function add_page(): void {
		add_options_page(
			esc_html__( 'MyTel Remote pages', 'mytel-remote-pages' ),
			esc_html__( 'MyTel Remote', 'mytel-remote-pages' ),
			self::CAPABILITY,
			self::PAGE_SLUG,
			array( self::class, 'render_page' )
		);
	}

	public static function register(): void {
		register_setting(
			self::GROUP,
			self::OPTION,
			array(
				'type'              => 'array',
				'default'           => self::DEFAULTS,
				'sanitize_callback' => array( self::class, 'sanitize' ),
				'show_in_rest'      => false,
			)
		);

		foreach ( self::sections() as $id => $section ) {
			add_settings_section( $id, $section['title'], '__return_false', self::PAGE_SLUG );
		}
		foreach ( self::fields() as $key => $field ) {
			add_settings_field( $key, $field['label'], array( self::class, 'render_field' ), self::PAGE_SLUG, $field['section'], array( 'key' => $key ) );
		}
	}

	/**
	 * @param mixed $input The posted form.
	 * @return array<string, string|int> The complete, validated settings.
	 */
	public static function sanitize( $input ): array {
		$input    = is_array( $input ) ? $input : array();
		$previous = self::all();
		$clean    = array();

		foreach ( self::fields() as $key => $field ) {
			$value = array_key_exists( $key, $input ) ? $input[ $key ] : null;

			switch ( $field['type'] ) {
				case 'repository':
					$repository = is_string( $value ) ? trim( sanitize_text_field( wp_unslash( $value ) ) ) : '';
					if ( 1 === preg_match( '/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,37}[A-Za-z0-9])?\/[A-Za-z0-9._-]{1,100}$/', $repository ) ) {
						$clean[ $key ] = $repository;
					} else {
						$clean[ $key ] = $previous[ $key ];
						add_settings_error(
							self::OPTION,
							$key,
							esc_html__( 'The repository must have the form owner/name, for example mytel-one/MytelRemot. The previous value was kept.', 'mytel-remote-pages' ),
							'error'
						);
					}
					break;

				case 'url':
					if ( ! is_string( $value ) ) {
						// The form did not carry the field at all: the value stands.
						$clean[ $key ] = $previous[ $key ];
						break;
					}
					$typed = trim( wp_unslash( $value ) );
					$url   = self::complete_url( $typed );
					if ( '' !== $url ) {
						$clean[ $key ] = $url;
					} elseif ( '' === $typed && ! empty( $field['optional'] ) ) {
						// Cleared on purpose: an optional address may be empty.
						$clean[ $key ] = '';
					} else {
						$clean[ $key ] = $previous[ $key ];
						add_settings_error(
							self::OPTION,
							$key,
							sprintf(
								/* translators: %s: Name of the field. */
								esc_html__( '%s must be a complete http or https address. The previous value was kept.', 'mytel-remote-pages' ),
								esc_html( $field['label'] )
							),
							'error'
						);
					}
					break;

				case 'language':
					$clean[ $key ] = is_string( $value ) && isset( Routes::LANGUAGES[ $value ] ) ? $value : $previous[ $key ];
					break;

				default:
					$clean[ $key ] = in_array( $value, array( '1', 1 ), true ) ? 1 : 0;
			}
		}

		return $clean;
	}

	public static function render_page(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$slug    = Routes::slug();
		$pages  = '';
		$labels = array(
			'overview'  => esc_html__( 'Overview', 'mytel-remote-pages' ),
			'download'  => esc_html__( 'Downloads', 'mytel-remote-pages' ),
			'help'      => esc_html__( 'Help', 'mytel-remote-pages' ),
			'security'  => esc_html__( 'Security', 'mytel-remote-pages' ),
		);
		foreach ( Routes::LANGUAGES as $language => $html_language ) {
			$items = array();
			foreach ( Routes::PAGES as $page ) {
				$items[] = '<a href="' . esc_url( Routes::url( $page, $language ) ) . '">' . $labels[ $page ] . '</a>';
			}
			$pages .= '<li><span lang="' . esc_attr( $html_language ) . '">' . esc_html( Routes::NAMES[ $language ] ) . '</span>: '
				. implode( ' · ', $items ) . '</li>';
		}

		echo '<div class="wrap"><h1>' . esc_html__( 'MyTel Remote pages', 'mytel-remote-pages' ) . '</h1>';
		echo '<p>' . sprintf(
			/* translators: %s: Address such as /remote/. */
			esc_html__( 'The pages live under %s. They are created by rewrite rules; no page is added under Pages.', 'mytel-remote-pages' ),
			'<code>/' . esc_html( $slug ) . '/</code>'
		) . '</p>';
		echo '<ul style="list-style:disc;padding-inline-start:1.5rem;">' . $pages . '</ul>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

		if ( '' === (string) get_option( 'permalink_structure' ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Pretty permalinks are off, so the addresses above do not work. Choose any structure but “Plain” under Settings > Permalinks.', 'mytel-remote-pages' ) . '</p></div>';
		}

		self::render_release_status();

		echo '<form method="post" action="options.php">';
		settings_fields( self::GROUP );
		do_settings_sections( self::PAGE_SLUG );
		submit_button();
		echo '</form></div>';
	}

	/** What the download page will say right now, read from the same cache. */
	private static function render_release_status(): void {
		$state  = Releases::get();
		$labels = array(
			'ok'           => array( 'success', esc_html__( 'Releases found.', 'mytel-remote-pages' ) ),
			'empty'        => array( 'info', esc_html__( 'No release has been published yet.', 'mytel-remote-pages' ) ),
			'rate_limited' => array( 'warning', esc_html__( 'GitHub is limiting the requests of this server.', 'mytel-remote-pages' ) ),
			'not_found'    => array( 'error', esc_html__( 'No public repository with this name was found.', 'mytel-remote-pages' ) ),
			'unavailable'  => array( 'error', esc_html__( 'The release list could not be loaded.', 'mytel-remote-pages' ) ),
		);
		$label  = isset( $labels[ $state['state'] ] ) ? $labels[ $state['state'] ] : $labels['unavailable'];

		$details = sprintf(
			/* translators: 1: Time since the last check. 2: HTTP status code. */
			esc_html__( 'Checked %1$s ago, HTTP status %2$s.', 'mytel-remote-pages' ),
			esc_html( human_time_diff( (int) $state['checked'] ) ),
			esc_html( (string) $state['status'] )
		);

		echo '<h2>' . esc_html__( 'Download page', 'mytel-remote-pages' ) . '</h2>';
		echo '<div class="notice notice-' . esc_attr( $label[0] ) . ' inline"><p><strong>' . $label[1] . '</strong> ' . $details . '</p></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( self::REFRESH_ACTION );
		echo '<input type="hidden" name="action" value="' . esc_attr( self::REFRESH_ACTION ) . '" />';
		echo '<p><button type="submit" class="button">' . esc_html__( 'Ask GitHub again now', 'mytel-remote-pages' ) . '</button></p></form>';
	}

	public static function render_field( array $arguments = array() ): void {
		$fields = self::fields();
		$key    = isset( $arguments['key'] ) ? (string) $arguments['key'] : '';
		if ( ! isset( $fields[ $key ] ) ) {
			return;
		}
		$field = $fields[ $key ];
		$value = self::get( $key );
		$id    = self::OPTION . '-' . $key;
		$name  = self::OPTION . '[' . $key . ']';

		if ( 'language' === $field['type'] ) {
			foreach ( Routes::LANGUAGES as $language => $html_language ) {
				printf(
					'<label for="%1$s"><input type="radio" id="%1$s" name="%2$s" value="%3$s" %4$s /> %5$s <code>%6$s</code></label><br />',
					esc_attr( $id . '-' . $language ),
					esc_attr( $name ),
					esc_attr( $language ),
					checked( $value, $language, false ),
					esc_html( Routes::NAMES[ $language ] ),
					esc_html( Routes::path( 'overview', $language ) )
				);
			}
		} elseif ( 'checkbox' === $field['type'] ) {
			printf(
				'<label for="%1$s"><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
				esc_attr( $id ),
				esc_attr( $name ),
				checked( (int) $value, 1, false ),
				esc_html__( 'On', 'mytel-remote-pages' )
			);
		} else {
			printf(
				'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="regular-text" dir="ltr" spellcheck="false" autocomplete="off" %5$s />',
				'url' === $field['type'] ? 'url' : 'text',
				esc_attr( $id ),
				esc_attr( $name ),
				esc_attr( is_string( $value ) ? $value : '' ),
				'repository' === $field['type'] ? 'placeholder="owner/repository"' : ''
			);
		}

		if ( '' !== $field['help'] ) {
			printf( '<p class="description">%s</p>', $field['help'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from translated text and escaped HTML.
		}
	}

	/** “Check again”: forgets the cached answer; the options page then asks GitHub. */
	public static function refresh(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'mytel-remote-pages' ) );
		}
		check_admin_referer( self::REFRESH_ACTION );
		Releases::forget();
		wp_safe_redirect( add_query_arg( array( 'page' => self::PAGE_SLUG ), admin_url( 'options-general.php' ) ) );
		exit;
	}

	/**
	 * After the settings were saved the cached answer is outdated. When the
	 * repository is another one now, what was known about a stable release of
	 * the old one goes as well; what is known about any other repository stays.
	 * Settings that name no repository are read as naming the default, as they
	 * are everywhere else: the first save of a site may well leave the default
	 * repository behind.
	 *
	 * @param mixed $old The settings before the save.
	 * @param mixed $new The settings after it.
	 */
	public static function forget_releases( $old, $new ): void {
		$default = (string) self::DEFAULTS['github_repository'];
		$old     = is_array( $old ) && is_string( $old['github_repository'] ?? null ) ? $old['github_repository'] : $default;
		$new     = is_array( $new ) && is_string( $new['github_repository'] ?? null ) ? $new['github_repository'] : $default;
		Releases::forget();
		if ( ! hash_equals( $old, $new ) ) {
			Releases::forget_stable_of( $old );
		}
	}

	/** @return array<string, array{title: string}> Section id => title. */
	private static function sections(): array {
		return array(
			'releases' => array( 'title' => esc_html__( 'Releases', 'mytel-remote-pages' ) ),
			'links'    => array( 'title' => esc_html__( 'Links shown on the pages', 'mytel-remote-pages' ) ),
			'language' => array( 'title' => esc_html__( 'Languages', 'mytel-remote-pages' ) ),
			'status'   => array( 'title' => esc_html__( 'What is true today', 'mytel-remote-pages' ) ),
			'look'     => array( 'title' => esc_html__( 'Appearance and sharing', 'mytel-remote-pages' ) ),
		);
	}

	/**
	 * The fields, in the order of the form. Help texts may contain <code>.
	 *
	 * @return array<string, array{section: string, type: string, label: string, help: string, optional?: bool}>
	 */
	private static function fields(): array {
		$domain  = 'mytel-remote-pages';
		$address = static function ( string $text ): string {
			return '<code>' . esc_html( $text ) . '</code>';
		};

		return array(
			'github_repository'      => array(
				'section' => 'releases',
				'type'    => 'repository',
				'label'   => esc_html__( 'GitHub repository', $domain ),
				'help'    => sprintf(
					/* translators: %s: Example such as mytel-one/MytelRemot. */
					esc_html__( 'Owner and name of a public repository, for example %s. The download page reads its releases through the public GitHub API and keeps the answer for fifteen minutes. No token is used.', $domain ),
					$address( 'mytel-one/MytelRemot' )
				),
			),
			'official_service_url'   => array(
				'section' => 'links',
				'type'    => 'url',
				'label'   => esc_html__( 'Official service', $domain ),
				'help'    => esc_html__( 'The address of the official MyTel Remote service.', $domain ),
			),
			'documentation_url'      => array(
				'section' => 'links',
				'type'    => 'url',
				'label'   => esc_html__( 'Documentation', $domain ),
				'help'    => esc_html__( 'Where the documentation of the product starts.', $domain ),
			),
			'installation_guide_url' => array(
				'section' => 'links',
				'type'    => 'url',
				'label'   => esc_html__( 'Installation guide', $domain ),
				'help'    => esc_html__( 'The page that describes the installation step by step.', $domain ),
			),
			'security_policy_url'    => array(
				'section' => 'links',
				'type'    => 'url',
				'label'   => esc_html__( 'Security policy', $domain ),
				'help'    => esc_html__( 'Where the product says how vulnerabilities are reported.', $domain ),
			),
			'known_limitations_url'  => array(
				'section' => 'links',
				'type'    => 'url',
				'label'   => esc_html__( 'Known limitations', $domain ),
				'help'    => esc_html__( 'The list of what the product does not do yet.', $domain ),
			),
			'license_url'            => array(
				'section' => 'links',
				'type'    => 'url',
				'label'   => esc_html__( 'License', $domain ),
				'help'    => esc_html__( 'The text of the license.', $domain ),
			),
			'support_url'            => array(
				'section' => 'links',
				'type'    => 'url',
				'label'   => esc_html__( 'Support', $domain ),
				'help'    => esc_html__( 'Where customers ask for help. Before the site goes live, point this at the real contact page; the default is the home page.', $domain ),
			),
			'default_language'       => array(
				'section' => 'language',
				'type'    => 'language',
				'label'   => esc_html__( 'Default language', $domain ),
				'help'    => esc_html__( 'This language sits directly under the base address; the other one is added to the address.', $domain ),
			),
			'official_service_live'  => array(
				'section' => 'status',
				'type'    => 'checkbox',
				'label'   => esc_html__( 'The official service is open to customers.', $domain ),
				'help'    => esc_html__( 'While this is off, the pages say that the official service is not open yet.', $domain ),
			),
			'packages_signed'        => array(
				'section' => 'status',
				'type'    => 'checkbox',
				'label'   => esc_html__( 'The release packages are code-signed.', $domain ),
				'help'    => esc_html__( 'While this is off, the download page warns that the packages are not signed. The list of releases itself always follows GitHub.', $domain ),
			),
			'font_stylesheet_url'    => array(
				'section'  => 'look',
				'type'     => 'url',
				'label'    => esc_html__( 'Vazirmatn stylesheet', $domain ),
				'help'     => esc_html__( 'The stylesheet that declares the Vazirmatn font, as the site already serves it. It is linked only on the pages of this plugin. Leave it empty to use the fonts of the system.', $domain ),
				'optional' => true,
			),
			'social_image_url'       => array(
				'section'  => 'look',
				'type'     => 'url',
				'label'    => esc_html__( 'Image for link previews', $domain ),
				'help'     => esc_html__( 'A landscape image of at least 1200 by 630 pixels, with a complete address. It is used for Open Graph and Twitter cards; without it the card has no picture.', $domain ),
				'optional' => true,
			),
		);
	}
}

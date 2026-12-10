<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * The releases of the public GitHub repository, for the download page.
 *
 * Unauthenticated requests to the public API, kept in a transient for
 * fifteen minutes (five after a failure), and reduced to the few fields that
 * are printed. Everything a page shows about releases comes from that answer.
 */
	final class Releases {
		public const TRANSIENT     = 'mytel_remote_pages_releases';
		public const STABLE_PREFIX = 'mytel_remote_pages_stable_';
		public const CACHE_SECONDS = 15 * MINUTE_IN_SECONDS;
		public const RETRY_SECONDS = 5 * MINUTE_IN_SECONDS;
		public const API           = 'https://api.github.com/repos/%s/releases?per_page=10';
		public const API_LATEST    = 'https://api.github.com/repos/%s/releases/latest';
		public const MAX_ASSETS    = 80;
		public const TIMEOUT       = 8;

		/** What a page may say about a stable release; see stable_state(). */
		public const STABLE     = 'stable';
		public const PRERELEASE = 'prerelease';
		public const NONE       = 'none';
		public const UNKNOWN    = 'unknown';

	/** The order of the download groups. Only “other” is translated; systems keep their names. */
	public const PLATFORMS = array( 'windows', 'macos', 'linux', 'android', 'ios', 'other' );

	/** The repository as owner/name; the default when the stored value is damaged. */
	public static function repository(): string {
		$stored = Settings::get( 'github_repository' );
		if ( is_string( $stored ) && 1 === preg_match( '/^[A-Za-z0-9](?:[A-Za-z0-9-]{0,37}[A-Za-z0-9])?\/[A-Za-z0-9._-]{1,100}$/', $stored ) ) {
			return $stored;
		}
		return (string) Settings::DEFAULTS['github_repository'];
	}

	public static function repository_url(): string {
		return 'https://github.com/' . self::repository();
	}

	public static function releases_url(): string {
		return self::repository_url() . '/releases';
	}

	/**
	 * The state of the releases. Asks GitHub when there is no cached answer.
	 *
	 * @return array{state: string, checked: int, status: int, release: ?array}
	 */
	public static function get(): array {
		$cached = self::cached();
		return null !== $cached ? $cached : self::fetch();
	}

	/**
	 * The cached answer, or null; never asks GitHub. An answer counts only
	 * while it is about the repository that is set now, so the downloads of a
	 * repository that was left behind can never be shown. A damaged answer, or
	 * one about another repository, is dropped.
	 *
	 * @return array{state: string, checked: int, status: int, release: ?array, repository: string, requested?: float, stable?: bool, stable_tag?: string, no_stable?: bool}|null
	 */
	public static function cached(): ?array {
		$cached = get_transient( self::TRANSIENT );
		if ( is_array( $cached ) && isset( $cached['state'], $cached['checked'], $cached['status'], $cached['repository'] )
			&& is_string( $cached['repository'] ) && hash_equals( self::repository(), $cached['repository'] ) ) {
			return $cached;
		}
		if ( false !== $cached ) {
			self::forget();
		}
		return null;
	}

	public static function forget(): void {
		delete_transient( self::TRANSIENT );
	}

	/** Forgets the stable releases that were seen, of every repository that has a row. */
	public static function forget_stable(): void {
		global $wpdb;

		$prefix = $wpdb->esc_like( self::STABLE_PREFIX ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- reads names only, to delete them one by one; nothing of a visitor is in it.
		$keys = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $prefix ) );
		foreach ( is_array( $keys ) ? $keys : array() as $key ) {
			delete_option( (string) $key );
		}
	}

	/** Forgets the stable release that was seen for one repository, for example one that is no longer set. */
	public static function forget_stable_of( string $repository ): void {
		delete_option( self::memory_key( $repository ) );
	}

	/**
	 * What a page may say about a stable release. Reads the cache and the
	 * memory only; never waits for the network.
	 *
	 * STABLE when GitHub lists a release that is not a pre-release, or when
	 * one was seen before and GitHub has not said since that there is none.
	 * PRERELEASE when GitHub says that all its releases are pre-releases. NONE
	 * when it says that there is no release at all: only that answer allows a
	 * page to say so. UNKNOWN otherwise (no answer yet, or GitHub did not
	 * answer).
	 */
	public static function stable_state(): string {
		$cached = self::cached();
		if ( null !== $cached && 'ok' === $cached['state'] ) {
			$stable = ! empty( $cached['stable'] ) || ( is_array( $cached['release'] ?? null ) && empty( $cached['release']['prerelease'] ) );
			if ( $stable || ( empty( $cached['no_stable'] ) && self::stable_seen() ) ) {
				return self::STABLE;
			}
			return self::PRERELEASE;
		}
		if ( null !== $cached && 'empty' === $cached['state'] ) {
			return self::NONE;
		}
		return self::stable_seen() ? self::STABLE : self::UNKNOWN;
	}

	/**
	 * Asks GitHub: two requests at most, and eight seconds at most altogether.
	 *
	 * The list of the ten newest releases says which release is shown. When
	 * none of them is a plain release, GitHub is asked for its own "latest
	 * release", the newest one that is neither a pre-release nor a draft,
	 * however old it is; that one is shown then. When GitHub answers that it
	 * has none, that is kept as "no_stable": the answer then says that all the
	 * releases of the repository are pre-releases, which the list alone could
	 * not say. When the second request fails, the answer of the list stands and
	 * nothing is claimed either way.
	 *
	 * @return array{state: string, checked: int, status: int, release: ?array, repository: string, requested: float, stable?: bool, stable_tag?: string, no_stable?: bool}
	 */
	private static function fetch(): array {
		$repository = self::repository();
		$requested  = microtime( true );
		$deadline   = $requested + self::TIMEOUT;

		$list  = self::request( sprintf( self::API, $repository ), self::TIMEOUT );
		$state = null === $list
			? self::result( 'unavailable', 0 )
			: self::read( (int) $list['code'], $list['headers'], (string) $list['body'] );

		// The second request gets the whole seconds that remain of the eight,
		// and is skipped when that is less than one.
		$left = $deadline - microtime( true );
		if ( 'ok' === $state['state'] && empty( $state['stable'] ) && $left >= 1 ) {
			$latest = self::request( sprintf( self::API_LATEST, $repository ), (int) $left );
			$one    = null === $latest ? null : self::read_latest( (int) $latest['code'], $latest['headers'], (string) $latest['body'] );
			$state  = null === $one ? $state : array_merge( $state, $one );
		}

		// This request carries the repository it asked about, and writes what it
		// keeps under that name only. The settings may have changed meanwhile,
		// but WordPress serves a request the settings it started with, so
		// reading them again here would prove nothing.
		$state['repository'] = $repository;
		$state['requested']  = $requested;

		self::remember( $state );
		$seconds = in_array( $state['state'], array( 'ok', 'empty' ), true ) ? self::CACHE_SECONDS : self::RETRY_SECONDS;
		set_transient( self::TRANSIENT, $state, $seconds );
		return $state;
	}

	/**
	 * One request to the public API of GitHub. Null when GitHub could not be
	 * reached at all.
	 *
	 * @return array{code: int, headers: mixed, body: string}|null
	 */
	private static function request( string $url, int $timeout ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout' => $timeout,
				'headers' => array(
					'Accept'               => 'application/vnd.github+json',
					'User-Agent'           => 'MyTelRemotePages/' . MYTEL_REMOTE_PAGES_VERSION . ' (+' . home_url( '/' ) . ')',
					'X-GitHub-Api-Version' => '2022-11-28',
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			return null;
		}
		return array(
			'code'    => (int) wp_remote_retrieve_response_code( $response ),
			'headers' => wp_remote_retrieve_headers( $response ),
			'body'    => (string) wp_remote_retrieve_body( $response ),
		);
	}

	/**
	 * Keeps in mind, beyond the cache, which stable release was seen: in a
	 * row of its own for each repository. Once a stable release was seen for
	 * the repository that is set, a cold cache or a failure of GitHub never
	 * makes a page say again that the product should not be used in
	 * production. Only an answer of GitHub that says that the repository has
	 * no plain release makes the row go.
	 *
	 * Two requests can overlap, so this is written to stand that:
	 *
	 * - The repository is the one the request asked about, not the one that is
	 *   set by the time the answer arrives. A request that is still running
	 *   when the administrator chooses another repository finishes for the one
	 *   it started with, and so can only fill or empty the row of that one. It
	 *   cannot touch what is known about the new repository, which has a row
	 *   of its own.
	 * - Each row carries the moment its request started, to the microsecond. An
	 *   answer to a request that started before one whose answer is already
	 *   kept is ignored, because the request that started earlier may finish
	 *   later.
	 */
	private static function remember( array $state ): void {
		$repository = isset( $state['repository'] ) && is_string( $state['repository'] ) ? $state['repository'] : '';
		$requested  = (float) ( $state['requested'] ?? $state['checked'] ?? 0 );
		if ( '' === $repository ) {
			return;
		}

		$key   = self::memory_key( $repository );
		$known = self::current_row( $key );
		if ( is_array( $known ) && (float) ( $known['requested'] ?? 0 ) > $requested ) {
			return;
		}

		if ( 'empty' === $state['state'] || ! empty( $state['no_stable'] ) ) {
			delete_option( $key );
			return;
		}
		if ( 'ok' !== $state['state'] || empty( $state['stable'] ) ) {
			return;
		}

		$entry = array(
			'tag'       => (string) ( $state['stable_tag'] ?? ( $state['release']['tag'] ?? '' ) ),
			'requested' => $requested,
		);
		if ( is_array( $known ) && $entry === $known ) {
			return;
		}
		if ( ! add_option( $key, $entry, '', 'no' ) ) {
			update_option( $key, $entry );
		}
	}

	/**
	 * A row as it is now, not as this request saw it before. WordPress keeps
	 * what a request read, and also the names it found no row for; a request
	 * may have looked for this row before another one wrote it. One fetch at
	 * most every fifteen minutes pays for the extra look.
	 */
	private static function current_row( string $key ) {
		wp_cache_delete( $key, 'options' );
		$missing = wp_cache_get( 'notoptions', 'options' );
		if ( is_array( $missing ) && isset( $missing[ $key ] ) ) {
			unset( $missing[ $key ] );
			wp_cache_set( 'notoptions', $missing, 'options' );
		}
		return get_option( $key );
	}

	/**
	 * The answer of the "latest release" request, as changes to the answer of
	 * the list: the plain release that GitHub names, or the fact that GitHub
	 * says it has none. Null when GitHub said nothing usable, so that the
	 * answer of the list stands.
	 *
	 * @param mixed $headers The response headers.
	 * @return array{state?: string, checked?: int, status?: int, release?: ?array, stable?: bool, stable_tag?: string, no_stable?: bool}|null
	 */
	private static function read_latest( int $code, $headers, string $body ): ?array {
		if ( in_array( $code, array( 403, 429 ), true ) && self::is_rate_limited( $headers ) ) {
			return null;
		}
		if ( 404 === $code ) {
			return array( 'no_stable' => true );
		}
		if ( 200 !== $code ) {
			return null;
		}

		$raw = json_decode( $body, true );
		if ( ! is_array( $raw ) || ! empty( $raw['draft'] ) || ! empty( $raw['prerelease'] ) ) {
			return null;
		}
		$release = self::release( $raw );
		if ( null === $release ) {
			return null;
		}
		return array(
			'state'      => 'ok',
			'checked'    => time(),
			'status'     => $code,
			'release'    => $release,
			'stable'     => true,
			'stable_tag' => $release['tag'],
			'no_stable'  => false,
		);
	}

	/** The name of the row in which the stable release of one repository is kept. */
	private static function memory_key( string $repository ): string {
		return self::STABLE_PREFIX . hash( 'md5', $repository );
	}

	/** Whether a release that is not a pre-release was seen for a repository: the one that is set now, unless another is named. */
	private static function stable_seen( ?string $repository = null ): bool {
		$memory = get_option( self::memory_key( $repository ?? self::repository() ) );
		return is_array( $memory ) && is_string( $memory['tag'] ?? null ) && '' !== $memory['tag'];
	}

	/**
	 * @param mixed $headers The response headers, as wp_remote_retrieve_headers() gives them.
	 * @return array{state: string, checked: int, status: int, release: ?array, stable?: bool, stable_tag?: string}
	 */
	private static function read( int $code, $headers, string $body ): array {
		if ( in_array( $code, array( 403, 429 ), true ) && self::is_rate_limited( $headers ) ) {
			return self::result( 'rate_limited', $code );
		}
		if ( 404 === $code ) {
			return self::result( 'not_found', $code );
		}
		if ( 200 !== $code ) {
			return self::result( 'unavailable', $code );
		}

		$decoded = json_decode( $body, true );
		if ( ! is_array( $decoded ) || ( array() !== $decoded && ! isset( $decoded[0] ) ) ) {
			return self::result( 'unavailable', $code );
		}

		// The newest release that is not a pre-release is "the release", also
		// when a newer pre-release sits above it in the list; only while the
		// list has none is the newest pre-release shown, with its label.
		$release    = null;
		$stable     = false;
		$stable_tag = '';
		foreach ( $decoded as $raw ) {
			if ( ! is_array( $raw ) || ! empty( $raw['draft'] ) ) {
				continue;
			}
			$one = self::release( $raw );
			if ( null === $one ) {
				continue;
			}
			if ( $one['prerelease'] ) {
				$release = null === $release ? $one : $release;
				continue;
			}
			if ( ! $stable ) {
				$release    = $one;
				$stable_tag = $one['tag'];
			}
			$stable = true;
		}

		if ( null === $release ) {
			return self::result( 'empty', $code );
		}

		return array(
			'state'      => 'ok',
			'checked'    => time(),
			'status'     => $code,
			'release'    => $release,
			'stable'     => $stable,
			'stable_tag' => $stable_tag,
		);
	}

	/** GitHub announces a spent quota with a remaining count of zero, or with a retry delay. */
	private static function is_rate_limited( $headers ): bool {
		$remaining   = isset( $headers['x-ratelimit-remaining'] ) ? trim( (string) $headers['x-ratelimit-remaining'] ) : '';
		$retry_after = isset( $headers['retry-after'] ) ? trim( (string) $headers['retry-after'] ) : '';
		if ( '' === $remaining ) {
			return '' !== $retry_after;
		}
		return '0' === $remaining;
	}

	/** @param mixed $raw One element of the API answer. @return array<string, mixed>|null */
	private static function release( $raw ): ?array {
		$tag = isset( $raw['tag_name'] ) && is_string( $raw['tag_name'] ) ? sanitize_text_field( $raw['tag_name'] ) : '';
		$url = self::github_url( $raw['html_url'] ?? null );
		if ( '' === $tag || '' === $url ) {
			return null;
		}

		$assets = array();
		if ( isset( $raw['assets'] ) && is_array( $raw['assets'] ) ) {
			foreach ( array_slice( $raw['assets'], 0, self::MAX_ASSETS ) as $asset ) {
				$name = is_array( $asset ) && isset( $asset['name'] ) && is_string( $asset['name'] ) ? self::file_name( $asset['name'] ) : '';
				$link = is_array( $asset ) ? self::github_url( $asset['browser_download_url'] ?? null ) : '';
				if ( '' === $name || '' === $link ) {
					continue;
				}
				$assets[] = array(
					'name'     => $name,
					'url'      => $link,
					'size'     => isset( $asset['size'] ) && is_numeric( $asset['size'] ) ? max( 0, (int) $asset['size'] ) : 0,
					'platform' => self::platform_of( $name ),
					'unsigned' => str_contains( strtolower( $name ), '-unsigned' ),
				);
			}
		}

		$published = isset( $raw['published_at'] ) && is_string( $raw['published_at'] )
			&& 1 === preg_match( '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', $raw['published_at'] ) ? $raw['published_at'] : '';
		$title     = isset( $raw['name'] ) && is_string( $raw['name'] ) ? sanitize_text_field( $raw['name'] ) : '';

		return array(
			'tag'        => $tag,
			'name'       => '' !== $title ? $title : $tag,
			'url'        => $url,
			'published'  => $published,
			'prerelease' => ! empty( $raw['prerelease'] ),
			'assets'     => $assets,
		);
	}

	/** A link from the answer is used only when it is https and points to github.com. */
	public static function github_url( $value ): string {
		if ( ! is_string( $value ) ) {
			return '';
		}
		$parts = wp_parse_url( $value );
		if (
			! is_array( $parts )
			|| ( $parts['scheme'] ?? '' ) !== 'https'
			|| strtolower( (string) ( $parts['host'] ?? '' ) ) !== 'github.com'
			|| isset( $parts['user'] )
			|| isset( $parts['pass'] )
			|| isset( $parts['port'] )
		) {
			return '';
		}
		return esc_url_raw( $value, array( 'https' ) );
	}

	/** The name exactly as GitHub publishes it, without control characters. */
	private static function file_name( string $name ): string {
		$name = trim( preg_replace( '/[\x00-\x1F\x7F]/', '', wp_strip_all_tags( $name, true ) ) ?? '' );
		return '' === $name ? '' : substr( $name, 0, 200 );
	}

	/**
	 * The platform a file name clearly names. When in doubt, “other”: a label
	 * is never guessed.
	 */
	public static function platform_of( string $name ): string {
		$name = strtolower( $name );
		$edge = '(?:^|[-_. ])';

		if ( preg_match( '/\.(?:exe|msi|msix|appx)$/', $name ) || preg_match( '/' . $edge . '(?:windows|win(?:32|64|arm64)?)(?:$|[-_. ])/', $name ) ) {
			return 'windows';
		}
		if ( preg_match( '/\.(?:deb|rpm|appimage|flatpak|zst)$/', $name ) || str_contains( $name, 'linux' ) ) {
			return 'linux';
		}
		if ( preg_match( '/\.(?:dmg|pkg)$/', $name ) || preg_match( '/' . $edge . '(?:macos|darwin)(?:$|[-_. ])/', $name ) ) {
			return 'macos';
		}
		if ( preg_match( '/\.apk$/', $name ) || preg_match( '/' . $edge . 'android(?:$|[-_. ])/', $name ) ) {
			return 'android';
		}
		if ( preg_match( '/\.ipa$/', $name ) || preg_match( '/' . $edge . 'ios(?:$|[-_. ])/', $name ) ) {
			return 'ios';
		}
		return 'other';
	}

	/** @return array{state: string, checked: int, status: int, release: null} */
	private static function result( string $state, int $status ): array {
		return array(
			'state'   => $state,
			'checked' => time(),
			'status'  => $status,
			'release' => null,
		);
	}
}

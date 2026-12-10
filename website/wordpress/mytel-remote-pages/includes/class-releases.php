<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * The releases of the public GitHub repository, for the download page.
 *
 * One unauthenticated request to the public API, kept in a transient for
 * fifteen minutes (five after a failure), and reduced to the few fields that
 * are printed. Everything a page shows about releases comes from that answer.
 */
final class Releases {
	public const TRANSIENT     = 'mytel_remote_pages_releases';
	public const CACHE_SECONDS = 15 * MINUTE_IN_SECONDS;
	public const RETRY_SECONDS = 5 * MINUTE_IN_SECONDS;
	public const API           = 'https://api.github.com/repos/%s/releases?per_page=10';
	public const MAX_ASSETS    = 80;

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

	/** The cached state, or null; never asks GitHub. @return array{state: string, checked: int, status: int, release: ?array}|null */
	public static function cached(): ?array {
		$cached = get_transient( self::TRANSIENT );
		if ( is_array( $cached ) && isset( $cached['state'], $cached['checked'], $cached['status'] ) ) {
			return $cached;
		}
		return null;
	}

	public static function forget(): void {
		delete_transient( self::TRANSIENT );
	}

	/** @return array{state: string, checked: int, status: int, release: ?array} */
	private static function fetch(): array {
		$response = wp_remote_get(
			sprintf( self::API, self::repository() ),
			array(
				'timeout' => 8,
				'headers' => array(
					'Accept'               => 'application/vnd.github+json',
					'User-Agent'           => 'MyTelRemotePages/' . MYTEL_REMOTE_PAGES_VERSION . ' (+' . home_url( '/' ) . ')',
					'X-GitHub-Api-Version' => '2022-11-28',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			$state = self::result( 'unavailable', 0 );
		} else {
			$state = self::read(
				(int) wp_remote_retrieve_response_code( $response ),
				wp_remote_retrieve_headers( $response ),
				(string) wp_remote_retrieve_body( $response )
			);
		}

		$seconds = in_array( $state['state'], array( 'ok', 'empty' ), true ) ? self::CACHE_SECONDS : self::RETRY_SECONDS;
		set_transient( self::TRANSIENT, $state, $seconds );
		return $state;
	}

	/**
	 * @param \WP_REST_Object|array $headers The response headers.
	 * @return array{state: string, checked: int, status: int, release: ?array}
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

		foreach ( $decoded as $raw ) {
			if ( ! is_array( $raw ) || ! empty( $raw['draft'] ) ) {
				continue;
			}
			$release = self::release( $raw );
			if ( null !== $release ) {
				return array(
					'state'   => 'ok',
					'checked' => time(),
					'status'  => $code,
					'release' => $release,
				);
			}
		}

		return self::result( 'empty', $code );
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

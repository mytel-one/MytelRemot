<?php
/**
 * Unit checks of the pure functions of MyTel Remote Pages. wp-lab.sh runs this
 * file inside WordPress (wp eval-file) with the plugin active. It stops at the
 * first failed expectation and exits 1.
 */

namespace MyTelRemotePages;

$checked = 0;

$expect = static function ( $expected, $actual, string $what ) use ( &$checked ): void {
	++$checked;
	if ( $expected !== $actual ) {
		fwrite( STDERR, 'FAIL ' . $what . ': expected ' . (string) wp_json_encode( $expected ) . ', got ' . (string) wp_json_encode( $actual ) . "\n" );
		exit( 1 );
	}
};

// Gregorian to Jalali, against dates that are known independently of the code
// (the Windows .NET Persian calendar and the reference library jalaali-js 2.0.1
// give these days; see README, "What was verified").
$expect( array( 1370, 1, 1 ), Format::to_jalali( 1991, 3, 21 ), 'Nowruz 1370' );
$expect( array( 1357, 11, 22 ), Format::to_jalali( 1979, 2, 11 ), '22 Bahman 1357' );
$expect( array( 1399, 1, 1 ), Format::to_jalali( 2020, 3, 20 ), 'Nowruz 1399' );
$expect( array( 1403, 1, 1 ), Format::to_jalali( 2024, 3, 20 ), 'Nowruz 1403' );
$expect( array( 1403, 9, 30 ), Format::to_jalali( 2024, 12, 20 ), 'Yalda 1403' );
$expect( array( 1403, 10, 1 ), Format::to_jalali( 2024, 12, 21 ), '1 Dey 1403' );
$expect( array( 1403, 12, 30 ), Format::to_jalali( 2025, 3, 20 ), 'the leap year 1403 has a 30th day of Esfand' );
$expect( array( 1404, 1, 1 ), Format::to_jalali( 2025, 3, 21 ), 'Nowruz 1404' );
$expect( array( 1404, 12, 29 ), Format::to_jalali( 2026, 3, 20 ), 'the common year 1404 ends on the 29th' );
$expect( array( 1405, 1, 1 ), Format::to_jalali( 2026, 3, 21 ), 'Nowruz 1405' );
$expect( array( 1405, 6, 31 ), Format::to_jalali( 2026, 9, 22 ), '31 Shahrivar 1405' );
$expect( array( 1405, 7, 1 ), Format::to_jalali( 2026, 9, 23 ), '1 Mehr 1405' );
$expect( array( 1405, 9, 19 ), Format::to_jalali( 2026, 12, 10 ), '19 Azar 1405' );

// A century of years: on which March day Nowruz falls ("0" = the 20th,
// "1" = the 21st), one character per year from 1370, and the leap years in
// it (a 30th day of Esfand). Every Nowruz is checked together with the day
// before and the day after it, which is where a wrong leap rule shows.
$nowruz     = str_replace( ' ', '', '1111101110 1110111011 1011101110 1110111001 1001100110 0110011001 1001100110 0010001000 1000100010 0010001000 1' );
$leap_years = array( 1370, 1375, 1379, 1383, 1387, 1391, 1395, 1399, 1403, 1408, 1412, 1416, 1420, 1424, 1428, 1432, 1436, 1441, 1445, 1449, 1453, 1457, 1461, 1465, 1469 );
foreach ( str_split( $nowruz ) as $offset => $march ) {
	$year = 1370 + $offset;
	$day  = 20 + (int) $march;
	$expect( array( $year, 1, 1 ), Format::to_jalali( $year + 621, 3, $day ), "Nowruz $year" );
	$expect( array( $year, 1, 2 ), Format::to_jalali( $year + 621, 3, $day + 1 ), "the day after Nowruz $year" );
	if ( $offset > 0 ) {
		$last = in_array( $year - 1, $leap_years, true ) ? 30 : 29;
		$expect( array( $year - 1, 12, $last ), Format::to_jalali( $year + 621, 3, $day - 1 ), "the day before Nowruz $year" );
	}
}

// Digits: a two-byte Persian digit must never be cut in half (strtr with two
// plain strings replaces bytes), and the text must stay valid UTF-8.
$expect( '۱۴۰۵', Format::persian_digits( '1405' ), 'Persian digits' );
$expect( '۱۹', Format::persian_digits( '19' ), 'two Persian digits' );
$expect( '۹۲۱٫۶', Format::number( '921.6', 'fa' ), 'Persian decimal separator' );
$expect( '۱٬۰۲۴', Format::number( '1,024', 'fa' ), 'Persian thousands separator' );
$expect( '921.6', Format::number( '921.6', 'en' ), 'English number is left alone' );
$expect( true, mb_check_encoding( Format::persian_digits( '0123456789.' ), 'UTF-8' ), 'Persian digits are valid UTF-8' );

// Dates and sizes in words, in each language.
$released = strtotime( '2026-12-10T09:08:07Z' );
$expect( '10 December 2026', Format::date( $released, 'en' ), 'Gregorian date in words' );
$expect(
	'۱۹ آذر ۱۴۰۵',
	Language::render( 'fa', static function () use ( $released ): string {
		return Format::date( $released, 'fa' );
	} ),
	'Jalali date in words'
);
$expect( '2026', Format::year( $released, 'en' ), 'Gregorian year in words' );
$expect( '۱۴۰۵', Format::year( $released, 'fa' ), 'Jalali year in words' );
$expect( '۱۴۰۴', Format::year( strtotime( '2026-03-20T12:00:00Z' ), 'fa' ), 'Jalali year just before Nowruz' );
$expect( '0 bytes', Format::size( 0, 'en' ), 'size of nothing' );
$expect( '4 KB', Format::size( 4096, 'en' ), 'size in KB' );
$expect( '922 KB', Format::size( 943718, 'en' ), 'kilobytes are whole numbers' );
$expect( '24.3 MB', Format::size( 25501368, 'en' ), 'megabytes with one decimal' );
$expect( '24 MB', Format::size( 25165824, 'en' ), 'a whole number of megabytes' );
$expect( '120 MB', Format::size( 125829120, 'en' ), 'from 100 on there are no decimals' );
$expect( '1 GB', Format::size( 1073741824, 'en' ), 'size in GB' );
$expect(
	'۲۴٫۳ مگابایت',
	Language::render( 'fa', static function (): string {
		return Format::size( 25501368, 'fa' );
	} ),
	'size with Persian digits and decimal separator'
);
$expect(
	'۹۲۲ کیلوبایت',
	Language::render( 'fa', static function (): string {
		return Format::size( 943718, 'fa' );
	} ),
	'size in Persian kilobytes'
);

// A platform is named only when the file name clearly names it.
$platforms = array(
	'mytel-remote-1.0.0-x86_64-pc-windows-msvc.exe' => 'windows',
	'mytel-remote-1.0.0-x86_64.exe'                 => 'windows',
	'setup.msi'                                    => 'windows',
	'mytel-remote-1.0.0-win64.exe'                 => 'windows',
	'mytel-remote-1.0.0-x86_64-apple-darwin.dmg'    => 'macos',
	'mytel-remote-1.0.0-aarch64.dmg'                => 'macos',
	'mytel-remote-1.0.0-x86_64.pkg'                => 'macos',
	'mytel-remote-1.0.0-x86_64.deb'                => 'linux',
	'mytel-remote-1.0.0.x86_64.rpm'                => 'linux',
	'mytel-remote-1.0.0-x86_64.AppImage'           => 'linux',
	'mytel-remote-1.0.0-aarch64-unknown-linux-gnu.deb' => 'linux',
	'mytel-remote-1.0.9-arm64.apk'                 => 'android',
	'mytel-remote-1.0.0.ipa'                       => 'ios',
	'SHA256SUMS'                                   => 'other',
	'build-info.json'                              => 'other',
	'mytel-remote-1.0.0-x86_64.tar.gz'             => 'other',
	'winget-notes.txt'                             => 'other',
	'raspios-notes.txt'                            => 'other',
);
foreach ( $platforms as $name => $platform ) {
	$expect( $platform, Releases::platform_of( $name ), "platform of $name" );
}

// A link from the GitHub answer is used only when it is https and github.com.
$expect( 'https://github.com/one/two/releases/tag/v1', Releases::github_url( 'https://github.com/one/two/releases/tag/v1' ), 'a GitHub link is kept' );
foreach ( array( 'http://github.com/x', 'https://example.com/x', 'https://github.com.example.com/x', 'https://user@github.com/x', 'https://github.com:8443/x', 'javascript:alert(1)', '//github.com/x', '', null, 42 ) as $wrong ) {
	$expect( '', Releases::github_url( $wrong ), 'a link that is not GitHub is dropped: ' . (string) wp_json_encode( $wrong ) );
}

// Addresses: the default language sits directly under the base address.
$expect( array( 'page' => 'overview', 'lang' => 'fa' ), Routes::match( 'remote' ), 'match the base address' );
$expect( array( 'page' => 'overview', 'lang' => 'fa' ), Routes::match( 'remote/' ), 'match with a slash' );
$expect( array( 'page' => 'download', 'lang' => 'fa' ), Routes::match( 'remote/download' ), 'match a page' );
$expect( array( 'page' => 'overview', 'lang' => 'en' ), Routes::match( 'remote/en' ), 'match the other language' );
$expect( array( 'page' => 'help', 'lang' => 'en' ), Routes::match( 'remote/en/help/' ), 'match a page in the other language' );
$expect( array( 'page' => 'download', 'lang' => 'fa' ), Routes::match( 'remote/fa/download/' ), 'match the default language spelled out' );
$expect( null, Routes::match( '' ), 'no path' );
$expect( null, Routes::match( 'remotex/download' ), 'another base' );
$expect( null, Routes::match( 'REMOTE' ), 'another case' );
$expect( null, Routes::match( 'remote/nope' ), 'an unknown page' );
$expect( null, Routes::match( 'remote/download/extra' ), 'a path under a page' );
$expect( 'remote', Routes::path( 'overview', 'fa' ), 'path of the base address' );
$expect( 'remote/download', Routes::path( 'download', 'fa' ), 'path of a page' );
$expect( 'remote/en', Routes::path( 'overview', 'en' ), 'path of the other language' );
$expect( 'remote/en/download', Routes::path( 'download', 'en' ), 'path of a page in the other language' );

// An address under a base that was left behind (the slug was changed in
// wp-config.php, the addresses were not rebuilt) still reaches the plugin
// through the stored rules. It is no page: a 404, not the home page.
$refuse           = new \ReflectionMethod( Plugin::class, 'refuse_an_old_address' );
if ( PHP_VERSION_ID < 80500 ) {
	$refuse->setAccessible( true );
}
$wp_before          = $GLOBALS['wp'];
$wp_query_before    = $GLOBALS['wp_query'];
$wp_rewrite_before  = $GLOBALS['wp_rewrite'];
$stored             = '^remote/en/(download|help|security)/?$';
$GLOBALS['wp']      = (object) array( 'matched_rule' => $stored );
$GLOBALS['wp_rewrite'] = new class( $stored ) {
	public $rules;

	public function __construct( string $rule ) {
		$this->rules = array( $rule => 'index.php?mytel_remote_page=$matches[2]&mytel_remote_lang=$matches[1]' );
	}

	public function wp_rewrite_rules() {
		return $this->rules;
	}
};
$GLOBALS['wp_query'] = new \WP_Query();
$refuse->invoke( null );
$expect( true, $GLOBALS['wp_query']->is_404(), 'an address under the base that was left behind is a 404' );
$GLOBALS['wp']       = (object) array( 'matched_rule' => null );
$GLOBALS['wp_query'] = new \WP_Query();
$refuse->invoke( null );
$expect( false, $GLOBALS['wp_query']->is_404(), 'a request that matched no rule is left to WordPress' );
$site_rule              = '([^/]+)/?$';
$GLOBALS['wp']          = (object) array( 'matched_rule' => $site_rule );
$GLOBALS['wp_rewrite']  = new class( $site_rule ) {
	public $rules;

	public function __construct( string $rule ) {
		$this->rules = array( $rule => 'index.php?name=$matches[1]' );
	}

	public function wp_rewrite_rules() {
		return $this->rules;
	}
};
$GLOBALS['wp_query']    = new \WP_Query();
$refuse->invoke( null );
$expect( false, $GLOBALS['wp_query']->is_404(), 'a rule of the site itself is left to WordPress' );
$GLOBALS['wp']          = $wp_before;
$GLOBALS['wp_query']    = $wp_query_before;
$GLOBALS['wp_rewrite']  = $wp_rewrite_before;

// Settings: a wrong value never replaces a good one.
$bad = Settings::sanitize(
	array(
		'github_repository'     => 'https://evil.example/x',
		'support_url'           => 'javascript:alert(1)',
		'default_language'      => 'xx',
		'official_service_live' => '1',
	)
);
$expect( Settings::DEFAULTS['github_repository'], $bad['github_repository'], 'a wrong repository keeps the previous value' );
$expect( Settings::DEFAULTS['support_url'], $bad['support_url'], 'a wrong address keeps the previous value' );
$expect( 'fa', $bad['default_language'], 'a wrong language keeps the previous value' );
$expect( 1, $bad['official_service_live'], 'a checkbox that is set' );
$expect( 0, $bad['packages_signed'], 'a checkbox that is not set' );
$expect( 'O/K', Settings::sanitize( array( 'github_repository' => ' O/K ' ) )['github_repository'], 'a repository name is trimmed, its case kept' );
// Anything but a form changes nothing, except that the two claims (checkboxes)
// are then off: a checkbox that is not sent is not set, which is the safe side.
$saved = get_option( Settings::OPTION, array() );
update_option( Settings::OPTION, array_merge( is_array( $saved ) ? $saved : array(), array( 'official_service_live' => 1, 'packages_signed' => 1, 'default_language' => 'en' ) ) );
foreach ( array( 'not a form', array(), 'a string' ) as $input ) {
	$result = Settings::sanitize( $input );
	foreach ( array( 'github_repository', 'default_language', 'official_service_url', 'support_url', 'font_stylesheet_url' ) as $key ) {
		$expect( Settings::all()[ $key ], $result[ $key ], 'anything but a form changes nothing: ' . wp_json_encode( $input ) . " / $key" );
	}
	$expect( 0, $result['official_service_live'], 'without a form the claim "official service open" is off' );
	$expect( 0, $result['packages_signed'], 'without a form the claim "packages signed" is off' );
}
update_option( Settings::OPTION, $saved );
$expect( '', Settings::sanitize( array( 'social_image_url' => '' ) )['social_image_url'], 'an optional address is cleared by an empty field' );
$expect( Settings::DEFAULTS['support_url'], Settings::sanitize( array( 'support_url' => '' ) )['support_url'], 'a required address is not cleared by an empty field' );
$expect( 'https://example.com/a', Settings::sanitize( array( 'support_url' => 'https://example.com/a' ) )['support_url'], 'a good address is saved' );
foreach ( array( 'example.com/a', '//example.com/a', 'ftp://example.com/a', 'javascript:alert(1)', 'https:///no-host', 'https://', 'not an address' ) as $wrong ) {
	$expect( Settings::DEFAULTS['support_url'], Settings::sanitize( array( 'support_url' => $wrong ) )['support_url'], 'an address that is not complete http(s) keeps the previous value: ' . $wrong );
}
$expect( 'en', Settings::sanitize( array( 'default_language' => 'en' ) )['default_language'], 'the other default language is saved' );
$expect( 1, Settings::sanitize( array( 'packages_signed' => '1' ) )['packages_signed'], 'a checkbox that is sent is 1' );
$expect( Settings::DEFAULTS['font_stylesheet_url'], Settings::sanitize( array( 'font_stylesheet_url' => 'javascript:alert(1)' ) )['font_stylesheet_url'], 'a bad address in an optional field keeps the previous value' );

// A damaged row in the database cannot put a wrong address on a page.
$saved = get_option( Settings::OPTION, array() );
update_option( Settings::OPTION, array_merge( is_array( $saved ) ? $saved : array(), array( 'support_url' => 'javascript:alert(1)', 'font_stylesheet_url' => '//evil.example/x.css', 'github_repository' => 'https://evil.example/x' ) ) );
$expect( Settings::DEFAULTS['support_url'], Settings::url( 'support_url' ), 'a damaged address falls back to the default' );
$expect( '', Settings::url( 'font_stylesheet_url' ), 'a damaged optional address is empty' );
$expect( Settings::DEFAULTS['github_repository'], Releases::repository(), 'a damaged repository falls back to the default' );
update_option( Settings::OPTION, $saved );

// Markup: what comes out is safe whatever came in.
$safe = Html::safe( '<script>alert(1)</script><a href="javascript:alert(1)">x</a><a href="https://example.invalid/">y</a><b onclick="z()">b</b>' );
$expect( false, str_contains( $safe, '<script' ), 'script is removed' );
$expect( false, str_contains( $safe, 'javascript:' ), 'a javascript link is removed' );
$expect( false, str_contains( $safe, 'onclick' ), 'an event attribute is removed' );
$expect( true, str_contains( $safe, '<a href="https://example.invalid/">y</a>' ), 'a good link survives' );
$expect( 'x', Html::link( 'javascript:alert(1)', 'x' ), 'no link without a usable address' );
$mark = '<span class="mr-ext" aria-hidden="true"><svg viewBox="0 0 16 16" width="16" height="16" focusable="false"><path d="M4 12 12 4M6 4h6v6"/><path d="M12 12 4 4M10 4H4v6"/></svg></span>';
$expect( '<a href="https://example.invalid/">x' . $mark . '</a>', Html::link( 'https://example.invalid/', 'x' ), 'a link to another site carries the outward arrow' );
$expect( '<a href="' . home_url( '/x/' ) . '">x</a>', Html::link( home_url( '/x/' ), 'x' ), 'a link inside this site has no arrow' );
$other_scheme = set_url_scheme( home_url( '/x/' ), 'https' );
$expect( '<a href="' . $other_scheme . '">x</a>', Html::link( $other_scheme, 'x' ), 'the scheme alone does not make a link external' );
$expect( '<a href="' . home_url( '/x/' ) . '">&lt;b&gt;</a>', Html::link( home_url( '/x/' ), esc_html( '<b>' ) ), 'an escaped label stays escaped' );
$expect( '<code dir="ltr">&lt;b&gt;</code>', Html::code( '<b>' ), 'code is escaped' );
$expect( '<bdi dir="ltr">&lt;b&gt;</bdi>', Html::bdi( '<b>' ), 'an isolated value is escaped' );

// Brand marks: inline SVG. A decorative one is hidden from assistive technology;
// any other keeps the name its file gives it.
$icon = Html::svg( 'mytel-remote-icon.svg', true );
$expect( true, str_starts_with( $icon, '<svg aria-hidden="true" focusable="false"' ), 'a decorative brand mark is hidden from assistive technology' );
$expect( false, str_contains( $icon, '<?xml' ), 'the XML declaration is not HTML' );
$expect( false, str_contains( $icon, '<title>' ), 'a decorative brand mark brings no second <title> into the page' );
$expect( false, str_contains( $icon, 'aria-label' ) || str_contains( $icon, 'role=' ), 'a decorative brand mark has no name of its own' );
$expect( false, str_contains( $icon, '<script' ) || str_contains( $icon, 'onload=' ) || str_contains( $icon, '<foreignObject' ), 'a brand mark has nothing active in it' );
$expect( true, str_contains( $icon, '</svg>' ), 'a brand mark is complete' );
$mark = Html::svg( 'mytel-remote-mark.svg', true );
$expect( true, str_starts_with( $mark, '<svg aria-hidden="true" focusable="false"' ), 'the product mark in the hero is decorative' );
foreach ( array( 'fa' => 'مای‌تل ریموت', 'en' => 'MyTel Remote' ) as $language => $name ) {
	$lockup = Html::svg( 'fa' === $language ? 'mytel-remote-lockup-fa-dark.svg' : 'mytel-remote-lockup-dark.svg', false );
	$expect( true, str_contains( $lockup, 'role="img" aria-label="' . $name . '"' ), "the $language lock-up carries its name, which names the link" );
	$expect( true, str_starts_with( $lockup, '<svg focusable="false" xmlns=' ), "the $language lock-up is not hidden" );
	$expect( false, str_contains( $lockup, '<title>' ), "the $language lock-up brings no second title" );
	$expect( false, str_contains( $lockup, 'aria-hidden' ), "the $language lock-up is visible to assistive technology" );
}
$expect( '', Html::svg( '../mytel-remote-pages', false ), 'nothing outside the brand folder' );
$expect( '', Html::svg( 'does-not-exist.svg', false ), 'nothing for a missing file' );
$expect( '', Html::svg( 'mytel-remote-emblem.svg', false ), 'nothing for a file that is no longer shipped' );

// The outward arrow survives the filter that translated texts go through.
$filtered = Html::safe( Html::link( 'https://example.invalid/', 'x' ) );
$expect( true, str_contains( $filtered, 'class="mr-ext"' ) && str_contains( $filtered, '<svg' ) && str_contains( $filtered, '<path' ), 'the outward arrow survives the filter' );
$expect( false, str_contains( $filtered, '<span></span>' ), 'no empty span is left behind' );

// The answer of GitHub, reduced to what a page may say. The two private
// methods are called through reflection: no request leaves the lab.
$read     = new \ReflectionMethod( Releases::class, 'read' );
$fetch    = new \ReflectionMethod( Releases::class, 'fetch' );
$remember = new \ReflectionMethod( Releases::class, 'remember' );
if ( PHP_VERSION_ID < 80500 ) {
	$read->setAccessible( true );      // Needed before PHP 8.1; deprecated from 8.5.
	$fetch->setAccessible( true );
	$remember->setAccessible( true );
}
$one = static function ( string $tag, bool $prerelease ): array {
	return array( 'tag_name' => $tag, 'name' => 'Lab fixture, not a real release', 'html_url' => 'https://github.com/mytel-one/MytelRemot/releases/tag/' . $tag, 'prerelease' => $prerelease, 'assets' => array() );
};
$body = static function ( array $releases ): string {
	return (string) wp_json_encode( $releases );
};
$answer = $read->invoke( null, 200, array(), $body( array( $one( 'v1.0.0-rc.1', true ) ) ) );
$expect( 'ok', $answer['state'], 'a pre-release is listed' );
$expect( false, $answer['stable'], 'a pre-release alone is not a stable release' );
$pre = $answer;
$answer = $read->invoke( null, 200, array(), $body( array( $one( 'v2.0.0-rc.1', true ), $one( 'v1.0.0', false ) ) ) );
$expect( 'v1.0.0', $answer['release']['tag'], 'a newer pre-release above it: the release that is not a pre-release is the one shown' );
$expect( true, $answer['stable'], 'a stable release further down the list counts' );
$expect( 'v1.0.0', $answer['stable_tag'], 'the tag of the newest stable release is kept' );
$stable = $answer;
$answer = $read->invoke( null, 200, array(), $body( array( $one( 'v1.2.0-rc.1', true ), $one( 'v1.1.0', false ), $one( 'v1.0.0', false ) ) ) );
$expect( 'v1.1.0', $answer['release']['tag'], 'of several releases that are not pre-releases, the newest is shown' );
$answer = $read->invoke( null, 200, array(), $body( array( array( 'tag_name' => 'v3.0.0', 'draft' => true, 'html_url' => 'https://github.com/mytel-one/MytelRemot/releases/tag/v3.0.0' ) ) ) );
$expect( 'empty', $answer['state'], 'a draft is no release' );
$expect( 'empty', $read->invoke( null, 200, array(), '[]' )['state'], 'an empty list means: there is no release' );
$expect( 'unavailable', $read->invoke( null, 200, array(), '<html>not JSON</html>' )['state'], 'a body that is not the API means: unavailable' );
$expect( 'not_found', $read->invoke( null, 404, array(), '' )['state'], '404 means: not found' );
$expect( 'rate_limited', $read->invoke( null, 403, array( 'x-ratelimit-remaining' => '0' ), '' )['state'], 'a spent quota is recognised' );
$expect( 'unavailable', $read->invoke( null, 500, array(), '' )['state'], 'another status means: unavailable' );

// Two requests at most. GitHub is answered here by the filter that WordPress
// has for every request of its HTTP layer (pre_http_request), so the real
// fetch() runs; what it asked for, in which order, says which requests it
// makes. Nothing leaves the lab.
$reply = static function ( string $body, int $code = 200, array $headers = array() ): array {
	return array( 'headers' => $headers, 'body' => $body, 'response' => array( 'code' => $code, 'message' => 'the lab' ), 'cookies' => array(), 'filename' => null );
};
$down   = new \WP_Error( 'http_request_failed', 'The lab says: GitHub cannot be reached.' );
$wire   = array( 'list' => null, 'latest' => null );
$asked  = array();
$github = static function ( $preempt, $arguments, $url ) use ( &$wire, &$asked ) {
	if ( 0 !== strpos( $url, 'https://api.github.com/repos/' ) ) {
		return $preempt;
	}
	$kind    = false !== strpos( $url, '/releases/latest' ) ? 'latest' : 'list';
	$asked[] = substr( $url, strlen( 'https://api.github.com/repos/' ) );
	return null === $wire[ $kind ] ? new \WP_Error( 'http_request_failed', 'The lab has no answer for this request.' ) : $wire[ $kind ];
};
add_filter( 'pre_http_request', $github, 10, 3 );
$ask_github = static function ( $list, $latest = null ) use ( $fetch, &$wire, &$asked ): array {
	Releases::forget();
	Releases::forget_stable();
	$wire     = array( 'list' => $list, 'latest' => $latest );
	$asked    = array();
	$state    = $fetch->invoke( null );
	$requests = $asked;
	$asked    = array();
	return array( $state, $requests );
};
$list_address   = 'mytel-one/MytelRemot/releases?per_page=10';
$latest_address = 'mytel-one/MytelRemot/releases/latest';
$key            = Releases::STABLE_PREFIX . md5( Releases::repository() );
$ten            = array();
for ( $i = 10; $i >= 1; $i-- ) {
	$ten[] = $one( "v2.0.0-rc.$i", true );
}

// The ten newest are pre-releases, and the stable one is older than all of them.
list( $state, $requests ) = $ask_github( $reply( $body( $ten ) ), $reply( $body( $one( 'v1.0.0', false ) ) ) );
$expect( array( $list_address, $latest_address ), $requests, 'ten pre-releases: the list, and then the latest release' );
$expect( 'ok', $state['state'], 'ten pre-releases and an older stable release: a release is listed' );
$expect( 'v1.0.0', $state['release']['tag'], 'ten pre-releases and an older stable release: the stable one is shown' );
$expect( true, $state['stable'], 'ten pre-releases and an older stable release: it counts as stable' );
$expect( false, $state['no_stable'], 'ten pre-releases and an older stable release: GitHub does not say that there is none' );
$expect( Releases::STABLE, Releases::stable_state(), 'ten pre-releases and an older stable release: stable, as GitHub itself says' );
$expect( 'v1.0.0', get_option( $key )['tag'], 'ten pre-releases and an older stable release: kept in mind' );

// The ten newest are pre-releases, and GitHub has no other release.
list( $state, $requests ) = $ask_github( $reply( $body( $ten ) ), $reply( '{"message":"Not Found"}', 404 ) );
$expect( array( $list_address, $latest_address ), $requests, 'ten pre-releases and no other one: two requests as well' );
$expect( 'v2.0.0-rc.10', $state['release']['tag'], 'pre-releases only: the newest pre-release is shown' );
$expect( true, $state['no_stable'], 'pre-releases only: GitHub says that it has no other release' );
$expect( Releases::PRERELEASE, Releases::stable_state(), 'pre-releases only: the caution stays' );
$expect( false, get_option( $key, false ), 'pre-releases only: nothing is kept in mind' );
$remember->invoke( null, $stable + array( 'repository' => Releases::repository(), 'requested' => 1 ) );
set_transient( Releases::TRANSIENT, $state, 3600 );
$expect( Releases::PRERELEASE, Releases::stable_state(), 'a stable release was seen before, and GitHub says now that it has none: GitHub wins' );

// The list has no plain release, and the second request says nothing usable:
// the answer of the list stands, and nothing is claimed either way.
$failures = array(
	'no answer at all'                    => $down,
	'a status that is neither 200 nor 404' => $reply( '', 500 ),
	'a spent quota'                       => $reply( '', 403, array( 'x-ratelimit-remaining' => '0' ) ),
	'a body that names no release'        => $reply( '{"message":"Not a release"}', 200 ),
	'a pre-release, which the request never names' => $reply( $body( $one( 'v9.9.9-rc.1', true ) ), 200 ),
);
foreach ( $failures as $what => $failure ) {
	list( $state, $requests ) = $ask_github( $reply( $body( array( $one( 'v1.0.0-rc.1', true ) ) ) ), $failure );
	$expect( array( $list_address, $latest_address ), $requests, "the second request gets $what: two requests were made" );
	$expect( 'ok', $state['state'], "the second request gets $what: the answer of the list stands" );
	$expect( 'v1.0.0-rc.1', $state['release']['tag'], "the second request gets $what: with the newest pre-release shown" );
	$expect( false, $state['stable'], "the second request gets $what: which is not a stable release" );
	$expect( false, isset( $state['no_stable'] ), "the second request gets $what: nothing is claimed about a release elsewhere" );
	$expect( Releases::PRERELEASE, Releases::stable_state(), "the second request gets $what: so the caution stays" );
}
$remember->invoke( null, $stable + array( 'repository' => Releases::repository(), 'requested' => 1 ) );
set_transient( Releases::TRANSIENT, $state, 3600 );
$expect( Releases::STABLE, Releases::stable_state(), 'a stable release was seen before, and the latest release could not be asked for: what was seen stands' );

// One request, when the first says all there is to say.
list( $state, $requests ) = $ask_github( $reply( $body( array( $one( 'v2.0.0-rc.1', true ), $one( 'v1.0.0', false ) ) ) ), $down );
$expect( array( $list_address ), $requests, 'a plain release among the ten newest: one request' );
$expect( 'v1.0.0', $state['release']['tag'], 'a plain release among the ten newest: that one is shown' );
list( $state, $requests ) = $ask_github( $reply( '[]' ), $down );
$expect( array( $list_address ), $requests, 'no release: one request' );
$expect( 'empty', $state['state'], 'no release: the state says so' );
$expect( Releases::NONE, Releases::stable_state(), 'no release: only that answer lets a page say so' );
list( $state, $requests ) = $ask_github( $reply( '', 404 ), $down );
$expect( array( $list_address ), $requests, 'a repository that does not exist: one request' );
$expect( 'not_found', $state['state'], 'a repository that does not exist: the state says so' );
list( $state, $requests ) = $ask_github( $reply( '', 403, array( 'x-ratelimit-remaining' => '0' ) ), $down );
$expect( array( $list_address ), $requests, 'a spent quota on the first request: one request' );
$expect( 'rate_limited', $state['state'], 'a spent quota on the first request: the state says so' );
list( $state, $requests ) = $ask_github( $down, $down );
$expect( array( $list_address ), $requests, 'GitHub cannot be reached: one request' );
$expect( 'unavailable', $state['state'], 'GitHub cannot be reached: the state says so' );
$expect( 0, $state['status'], 'GitHub cannot be reached: with the HTTP status 0' );
$expect( Releases::UNKNOWN, Releases::stable_state(), 'GitHub cannot be reached: nothing is known' );
remove_filter( 'pre_http_request', $github, 10 );

Releases::forget();
Releases::forget_stable();
$expect( Releases::UNKNOWN, Releases::stable_state(), 'nothing cached and nothing remembered: nothing is claimed' );
$store = static function ( array $state ): void {
	set_transient( Releases::TRANSIENT, $state + array( 'repository' => Releases::repository() ), 3600 );
};
$store( $read->invoke( null, 200, array(), '[]' ) );
$expect( Releases::NONE, Releases::stable_state(), 'GitHub says that there is no release' );
$store( $pre );
$expect( Releases::PRERELEASE, Releases::stable_state(), 'GitHub lists pre-releases only' );
$store( $stable );
$expect( Releases::STABLE, Releases::stable_state(), 'GitHub lists a stable release' );

// An answer counts only while it is about the repository that is set.
$other         = $stable;
$other['repository'] = 'mytel-one/another-repository';
$other['release']['tag'] = 'v9.9.9-other';
set_transient( Releases::TRANSIENT, $other, 3600 );
$expect( null, Releases::cached(), 'an answer about another repository is not used' );
$expect( false, get_transient( Releases::TRANSIENT ), 'an answer about another repository is dropped' );
$expect( Releases::UNKNOWN, Releases::stable_state(), 'so nothing is known after such an answer' );

// What was seen once is kept in mind beyond the cache, in a row of its own
// for each repository, until GitHub says that there is no plain release.
$wpdb       = $GLOBALS['wpdb'];
$repository = Releases::repository();
$other      = 'mytel-one/another-repository';
$key_other  = Releases::STABLE_PREFIX . md5( $other );
$row        = static function ( string $name ) use ( $wpdb ) {
	$value = $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", $name ) );
	return null === $value ? false : maybe_unserialize( $value );
};
$remember->invoke( null, $stable + array( 'repository' => $repository, 'requested' => 100 ) );
$expect( array( 'tag' => 'v1.0.0', 'requested' => 100.0 ), get_option( $key ), 'a stable answer is kept in mind, under the name of its repository, with the moment its request started' );
Releases::forget();
$expect( Releases::STABLE, Releases::stable_state(), 'a cold cache after a stable answer changes nothing' );
$store( $pre );
$expect( Releases::STABLE, Releases::stable_state(), 'pre-releases in the answer, a stable release seen before: stable' );
$remember->invoke( null, $pre + array( 'repository' => $repository, 'requested' => 101 ) );
$expect( 'v1.0.0', get_option( $key )['tag'], 'an answer that does not say whether there is a plain release leaves the memory alone' );
$remember->invoke( null, array( 'state' => 'unavailable', 'checked' => 5, 'status' => 0, 'release' => null, 'repository' => $repository, 'requested' => 102 ) );
$expect( 'v1.0.0', get_option( $key )['tag'], 'a failed answer leaves the memory alone' );
$remember->invoke( null, array( 'state' => 'empty', 'checked' => 6, 'status' => 200, 'release' => null, 'repository' => $repository, 'requested' => 99 ) );
$expect( 'v1.0.0', get_option( $key )['tag'], 'an answer to a request that started earlier is ignored' );
// The same when this request looked for the row before another one wrote it:
// WordPress keeps the names it found no row for, for the rest of the request.
$remember->invoke( null, array( 'state' => 'empty', 'checked' => 6, 'status' => 200, 'release' => null, 'repository' => $repository, 'requested' => 600 ) );
$expect( false, get_option( $key, false ), 'no row yet, as this request sees it' );
$wpdb->insert( $wpdb->options, array( 'option_name' => $key, 'option_value' => maybe_serialize( array( 'tag' => 'v1.0.0', 'requested' => 700.0 ) ), 'autoload' => 'no' ) );
$expect( false, get_option( $key, false ), 'another request wrote the row meanwhile, behind the back of the cache of this one' );
$remember->invoke( null, array( 'state' => 'empty', 'checked' => 6, 'status' => 200, 'release' => null, 'repository' => $repository, 'requested' => 650 ) );
$expect( array( 'tag' => 'v1.0.0', 'requested' => 700.0 ), $row( $key ), 'an older answer is ignored also then: the row of the newer one stands' );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", $key ) );
wp_cache_delete( $key, 'options' );
$remember->invoke( null, array( 'state' => 'empty', 'checked' => 6, 'status' => 200, 'release' => null, 'repository' => $repository, 'requested' => 103 ) );
$expect( false, get_option( $key, false ), 'an answer that there is no release at all makes it forgotten' );
$remember->invoke( null, $stable + array( 'repository' => $repository, 'requested' => 200 ) );
$remember->invoke( null, $pre + array( 'no_stable' => true, 'repository' => $repository, 'requested' => 201 ) );
$expect( false, get_option( $key, false ), 'an answer that GitHub has no plain release makes it forgotten as well' );

// Each repository has a row of its own.
$remember->invoke( null, $stable + array( 'repository' => $repository, 'requested' => 300 ) );
$remember->invoke( null, array( 'state' => 'empty', 'checked' => 8, 'status' => 200, 'release' => null, 'repository' => $other, 'requested' => 301 ) );
$expect( 'v1.0.0', get_option( $key )['tag'], 'an answer about another repository leaves the memory of this one alone' );
$remember->invoke( null, $stable + array( 'repository' => $other, 'requested' => 302 ) );
$expect( 'v1.0.0', get_option( $key_other )['tag'], 'another repository is kept in mind under its own name' );
Releases::forget_stable_of( $other );
$expect( false, get_option( $key_other, false ), 'the memory of one repository can be forgotten alone' );
$expect( 'v1.0.0', get_option( $key )['tag'], 'and it leaves the memory of the others' );
Releases::forget_stable();
$expect( false, $row( $key ) || $row( $key_other ), 'every row can be forgotten at once, in the database too' );

// The settings forget the cached answer, and the memory of a repository that is left behind.
$remember->invoke( null, $stable + array( 'repository' => $repository, 'requested' => 400 ) );
$store( $stable );
Settings::forget_releases( array( 'github_repository' => $repository ), array( 'github_repository' => $repository ) );
$expect( false, get_transient( Releases::TRANSIENT ), 'saved settings make the cached answer outdated' );
$expect( 'v1.0.0', get_option( $key )['tag'], 'the same repository: the memory stays' );
$remember->invoke( null, $stable + array( 'repository' => $other, 'requested' => 401 ) );
$store( $stable );
Settings::forget_releases( array( 'github_repository' => $repository ), array( 'github_repository' => $other ) );
$expect( false, get_transient( Releases::TRANSIENT ), 'another repository: the cached answer is outdated too' );
$expect( false, get_option( $key, false ), 'another repository: the memory of the old one goes' );
$expect( 'v1.0.0', get_option( $key_other )['tag'], 'another repository: the memory of the new one stays' );
// Settings that name no repository, as on a site that was never saved: the default one is the one left behind.
$remember->invoke( null, $stable + array( 'repository' => $repository, 'requested' => 401.5 ) );
Settings::forget_releases( false, array( 'default_language' => 'en', 'github_repository' => $other ) );
$expect( false, get_option( $key, false ), 'a first save that leaves the default repository behind forgets its memory' );
// A real save, through update_option() and the action it fires.
$remember->invoke( null, $stable + array( 'repository' => $repository, 'requested' => 402 ) );
$saved_settings = get_option( Settings::OPTION, array() );
update_option( Settings::OPTION, array_merge( is_array( $saved_settings ) ? $saved_settings : array(), array( 'github_repository' => $other ) ) );
$expect( false, get_transient( Releases::TRANSIENT ), 'saving another repository forgets the cached answer' );
$expect( false, get_option( $key, false ), 'saving another repository forgets what was seen for the old one' );
$expect( 'v1.0.0', get_option( $key_other )['tag'], 'saving another repository keeps what was seen for the new one' );
// What was seen for another repository counts for nothing here.
$remember->invoke( null, $stable + array( 'repository' => $repository, 'requested' => 403 ) );
Releases::forget_stable_of( $other );
$expect( Releases::UNKNOWN, Releases::stable_state(), 'a memory about another repository counts for nothing' );
set_transient( Releases::TRANSIENT, $stable + array( 'repository' => $repository ), 3600 );
$expect( Releases::UNKNOWN, Releases::stable_state(), 'an answer that arrives late for another repository counts for nothing' );
// What was seen for the repository that is set now counts from its first page on.
$remember->invoke( null, $stable + array( 'repository' => $other, 'requested' => 404 ) );
$expect( Releases::STABLE, Releases::stable_state(), 'a memory about the repository that is set now counts, also while nothing is cached' );
update_option( Settings::OPTION, $saved_settings );

// Two requests that overlap. The first is inside its call to GitHub when the
// administrator chooses another repository; a page of the new repository is
// asked and answered before the first gets its answer. WordPress serves a
// request the settings it started with, so the first request still reads the
// old repository when its answer arrives. That is imitated here: the new
// settings are written to the database behind the back of the cache of this
// request, as another process writes them, and only the request that is
// nested in the first one is given them.
$write_settings = static function ( array $settings ) use ( $wpdb ): void {
	$values = array( 'option_value' => maybe_serialize( $settings ) );
	$where  = array( 'option_name' => Settings::OPTION );
	if ( null === $wpdb->get_var( $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s", Settings::OPTION ) ) ) {
		$wpdb->insert( $wpdb->options, $values + $where + array( 'autoload' => 'yes' ) );
	} else {
		$wpdb->update( $wpdb->options, $values, $where );
	}
};
$view = static function ( array $settings ): void {
	$all = wp_load_alloptions();
	$all[ Settings::OPTION ] = maybe_serialize( $settings );
	wp_cache_set( 'alloptions', $all, 'options' );
	wp_cache_set( Settings::OPTION, $settings, 'options' );
};
$settings_before = get_option( Settings::OPTION, array() );
$settings_before = is_array( $settings_before ) ? $settings_before : array();
$old_settings    = array_merge( Settings::DEFAULTS, $settings_before, array( 'github_repository' => $repository ) );
$new_settings    = array_merge( Settings::DEFAULTS, $settings_before, array( 'github_repository' => $other ) );
$stable_body     = $body( array( $one( 'v0.0.1-other', false ) ) );
foreach ( array( 'a stable release', 'no release at all' ) as $late ) {
	Releases::forget();
	Releases::forget_stable();
	$write_settings( $old_settings );
	$view( $old_settings );
	$late_body = 'a stable release' === $late ? $body( array( $one( 'v1.0.0', false ) ) ) : '[]';
	$depth     = 0;
	$kept      = null;
	$overlap   = static function ( $preempt, $arguments, $url ) use ( &$depth, &$kept, $reply, $late_body, $stable_body, $fetch, $write_settings, $view, $old_settings, $new_settings, $key_other ) {
		if ( 0 !== strpos( $url, 'https://api.github.com/repos/' ) ) {
			return $preempt;
		}
		if ( 0 === $depth ) {
			$depth = 1;
			// Meanwhile, in other requests: the administrator chooses another
			// repository, and a page of that one is asked and answered.
			$write_settings( $new_settings );
			Settings::forget_releases( $old_settings, $new_settings );
			$view( $new_settings );
			$fetch->invoke( null );
			$kept = get_option( $key_other );
			// Back in the first request, which still knows the old settings only.
			$depth = 0;
			$view( $old_settings );
		}
		return $reply( 0 === $depth ? $late_body : $stable_body );
	};
	add_filter( 'pre_http_request', $overlap, 10, 3 );
	$state = $fetch->invoke( null );
	remove_filter( 'pre_http_request', $overlap, 10 );
	$expect( $repository, $state['repository'], "a late answer ($late): is about the repository its request started with" );
	$expect( $kept, $row( $key_other ), "a late answer ($late): leaves the memory of the new repository as its own request wrote it" );
	$expect( 'v0.0.1-other', is_array( $kept ) ? ( $kept['tag'] ?? '' ) : '', "a late answer ($late): which names the stable release of the new repository" );
	$expect( 'a stable release' === $late ? 'v1.0.0' : false, is_array( $row( $key ) ) ? ( $row( $key )['tag'] ?? '' ) : $row( $key ), "a late answer ($late): goes to the row of its own repository" );
	// A page of the new repository, asked after the late answer arrived.
	$view( $new_settings );
	$expect( null, Releases::cached(), "a late answer ($late): is not used for the repository that is set now" );
	$expect( Releases::STABLE, Releases::stable_state(), "a late answer ($late): the caution stays away from the pages of the new repository" );
	$view( $old_settings );
}
// The settings of the lab again, in the database and in the cache.
$write_settings( $settings_before );
wp_cache_delete( 'alloptions', 'options' );
wp_cache_delete( Settings::OPTION, 'options' );
wp_cache_delete( 'notoptions', 'options' );
Releases::forget();
Releases::forget_stable();
$expect( Releases::UNKNOWN, Releases::stable_state(), 'the lab starts its pages with nothing known' );

fwrite( STDOUT, "unit: $checked checks\n" );

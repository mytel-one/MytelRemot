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
$remember = new \ReflectionMethod( Releases::class, 'remember' );
if ( PHP_VERSION_ID < 80500 ) {
	$read->setAccessible( true );      // Needed before PHP 8.1; deprecated from 8.5.
	$remember->setAccessible( true );
}
$one = static function ( string $tag, bool $prerelease ): array {
	return array( 'tag_name' => $tag, 'name' => 'Lab fixture, not a real release', 'html_url' => 'https://github.com/mytel-one/MytelRemot/releases/tag/' . $tag, 'prerelease' => $prerelease, 'assets' => array() );
};
$answer = $read->invoke( null, 200, array(), (string) wp_json_encode( array( $one( 'v1.0.0-rc.1', true ) ) ) );
$expect( 'ok', $answer['state'], 'a pre-release is listed' );
$expect( false, $answer['stable'], 'a pre-release alone is not a stable release' );
$pre = $answer;
$answer = $read->invoke( null, 200, array(), (string) wp_json_encode( array( $one( 'v2.0.0-rc.1', true ), $one( 'v1.0.0', false ) ) ) );
$expect( 'v2.0.0-rc.1', $answer['release']['tag'], 'the first release of the list is the one shown' );
$expect( true, $answer['stable'], 'a stable release further down the list counts' );
$expect( 'v1.0.0', $answer['stable_tag'], 'the tag of the first stable release is kept' );
$stable = $answer;
$answer = $read->invoke( null, 200, array(), (string) wp_json_encode( array( array( 'tag_name' => 'v3.0.0', 'draft' => true, 'html_url' => 'https://github.com/mytel-one/MytelRemot/releases/tag/v3.0.0' ) ) ) );
$expect( 'empty', $answer['state'], 'a draft is no release' );
$expect( 'empty', $read->invoke( null, 200, array(), '[]' )['state'], 'an empty list means: there is no release' );
$expect( 'unavailable', $read->invoke( null, 200, array(), '<html>not JSON</html>' )['state'], 'a body that is not the API means: unavailable' );
$expect( 'not_found', $read->invoke( null, 404, array(), '' )['state'], '404 means: not found' );
$expect( 'rate_limited', $read->invoke( null, 403, array( 'x-ratelimit-remaining' => '0' ), '' )['state'], 'a spent quota is recognised' );
$expect( 'unavailable', $read->invoke( null, 500, array(), '' )['state'], 'another status means: unavailable' );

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

// What was seen once is remembered beyond the cache, until GitHub says that there is no release at all.
$remember->invoke( null, $stable + array( 'repository' => Releases::repository() ) );
$expect( 'v1.0.0', get_option( Releases::STABLE_OPTION )['tag'], 'a stable answer is remembered' );
Releases::forget();
$expect( Releases::STABLE, Releases::stable_state(), 'a cold cache after a stable answer changes nothing' );
$store( $pre );
$expect( Releases::STABLE, Releases::stable_state(), 'pre-releases in the answer, a stable release seen before: stable' );
$remember->invoke( null, $pre + array( 'repository' => Releases::repository() ) );
$expect( 'v1.0.0', get_option( Releases::STABLE_OPTION )['tag'], 'an answer without a stable release leaves the memory alone' );
$remember->invoke( null, array( 'state' => 'unavailable', 'checked' => 5, 'status' => 0, 'release' => null, 'repository' => Releases::repository() ) );
$expect( 'v1.0.0', get_option( Releases::STABLE_OPTION )['tag'], 'a failed answer leaves the memory alone' );
$remember->invoke( null, array( 'state' => 'empty', 'checked' => 6, 'status' => 200, 'release' => null, 'repository' => Releases::repository() ) );
$expect( false, get_option( Releases::STABLE_OPTION, false ), 'an answer that there is no release at all makes it forgotten' );

// The memory is about one repository, and so is what the settings forget.
$remember->invoke( null, $stable + array( 'repository' => Releases::repository() ) );
$store( $stable );
Settings::forget_releases( array( 'github_repository' => 'mytel-one/MytelRemot' ), array( 'github_repository' => 'mytel-one/MytelRemot' ) );
$expect( false, get_transient( Releases::TRANSIENT ), 'saved settings make the cached answer outdated' );
$expect( 'v1.0.0', get_option( Releases::STABLE_OPTION )['tag'], 'the same repository: the memory stays' );
$store( $stable );
Settings::forget_releases( array( 'github_repository' => 'mytel-one/MytelRemot' ), array( 'github_repository' => 'mytel-one/another-repository' ) );
$expect( false, get_option( Releases::STABLE_OPTION, false ), 'another repository: the memory goes' );
$remember->invoke( null, $stable + array( 'repository' => Releases::repository() ) );
$saved_settings = get_option( Settings::OPTION, array() );
update_option( Settings::OPTION, array_merge( is_array( $saved_settings ) ? $saved_settings : array(), array( 'github_repository' => 'mytel-one/another-repository' ) ) );
$expect( false, get_transient( Releases::TRANSIENT ), 'saving another repository forgets the cached answer' );
$expect( false, get_option( Releases::STABLE_OPTION, false ), 'saving another repository forgets the memory' );
// An answer that arrives late, for the repository that was left behind.
$remember->invoke( null, $stable + array( 'repository' => 'mytel-one/MytelRemot' ) );
$expect( Releases::UNKNOWN, Releases::stable_state(), 'a memory about another repository counts for nothing' );
set_transient( Releases::TRANSIENT, $stable + array( 'repository' => 'mytel-one/MytelRemot' ), 3600 );
$expect( Releases::UNKNOWN, Releases::stable_state(), 'an answer that arrives late for another repository counts for nothing' );
update_option( Settings::OPTION, $saved_settings );
Releases::forget();
Releases::forget_stable();
$expect( Releases::UNKNOWN, Releases::stable_state(), 'the lab starts its pages with nothing known' );

fwrite( STDOUT, "unit: $checked checks\n" );

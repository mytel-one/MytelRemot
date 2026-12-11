<?php
namespace MyTelRemotePages;

defined( 'ABSPATH' ) || exit;

/**
 * Dates and sizes in the form each page language reads them: Persian writes
 * the Jalali calendar with Persian digits, English the Gregorian one.
 * Technical values (file names, tags, ports) are never touched; callers keep
 * them in Latin digits inside a left-to-right island.
 */
final class Format {
	/**
	 * The Jalali years at which a new cycle of leap years starts (the table
	 * of the Borkowski algorithm, from the year -61 to 3177).
	 */
	private const BREAKS = array( -61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 3178 );

	private const JALALI_MONTHS = array( 'فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند' );

	private const GREGORIAN_MONTHS = array( 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December' );

	/**
	 * Latin digit => Persian digit. strtr() is given an array on purpose: with
	 * two plain strings it replaces single bytes, which cuts the two-byte
	 * Persian digits in half.
	 */
	private const DIGITS = array(
		'0' => '۰',
		'1' => '۱',
		'2' => '۲',
		'3' => '۳',
		'4' => '۴',
		'5' => '۵',
		'6' => '۶',
		'7' => '۷',
		'8' => '۸',
		'9' => '۹',
	);

	/** The separators of a number in Persian: the decimal separator ٫ and the thousands separator ٬. */
	private const SEPARATORS = array(
		'.' => '٫',
		',' => '٬',
	);

	/** Latin digits to Persian digits; everything else is left as it is. */
	public static function persian_digits( string $text ): string {
		return strtr( $text, self::DIGITS );
	}

	/** A number with the digits and separators of the page language; English is left as it is. */
	public static function number( string $number, string $language ): string {
		if ( 'fa' !== $language ) {
			return $number;
		}
		return self::persian_digits( strtr( $number, self::SEPARATORS ) );
	}

	/** A day in words: "۱۹ آذر ۱۴۰۵" in Persian, "10 December 2026" in English. */
	public static function date( int $timestamp, string $language ): string {
		$gregorian = array_map( 'intval', explode( '-', gmdate( 'Y-m-d', $timestamp ) ) );
		if ( 'fa' === $language ) {
			list( $year, $month, $day ) = self::to_jalali( $gregorian[0], $gregorian[1], $gregorian[2] );
			return self::persian_digits( (string) $day ) . ' ' . self::JALALI_MONTHS[ $month - 1 ] . ' ' . self::persian_digits( (string) $year );
		}
		return $gregorian[2] . ' ' . self::GREGORIAN_MONTHS[ $gregorian[1] - 1 ] . ' ' . $gregorian[0];
	}

	/** The year of a day in words: "۱۴۰۵" in Persian (the Jalali year), "2026" in English. */
	public static function year( int $timestamp, string $language ): string {
		$gregorian = array_map( 'intval', explode( '-', gmdate( 'Y-m-d', $timestamp ) ) );
		if ( 'fa' === $language ) {
			return self::persian_digits( (string) self::to_jalali( $gregorian[0], $gregorian[1], $gregorian[2] )[0] );
		}
		return (string) $gregorian[0];
	}

	/**
	 * A file size in words: "922 KB", "24.3 MB", "1 GB", or "۲۴٫۳ مگابایت" in
	 * Persian. Kilobytes are whole numbers; from a megabyte on there is one
	 * decimal while the value is below 100.
	 */
	public static function size( int $bytes, string $language ): string {
		$units = array(
			esc_html__( 'bytes', 'mytel-remote-pages' ),
			esc_html__( 'KB', 'mytel-remote-pages' ),
			esc_html__( 'MB', 'mytel-remote-pages' ),
			esc_html__( 'GB', 'mytel-remote-pages' ),
		);

		$scaled = max( 0, $bytes );
		$power  = 0;
		while ( $scaled >= 1024 && $power < 3 ) {
			$scaled /= 1024;
			++$power;
		}
		$decimals = ( $power >= 2 && $scaled < 100 && 0.0 !== fmod( $scaled, 1 ) ) ? 1 : 0;

		return self::number( number_format( $scaled, $decimals, '.', '' ), $language ) . ' ' . $units[ $power ];
	}

	/**
	 * Gregorian to Jalali: array( year, month, day ).
	 *
	 * The algorithm published by Kazimierz M. Borkowski in "The Persian
	 * calendar for 3000 years" (1996), the one jalaali-js implements. It is
	 * written here step by step like there, with PHP's intdiv() and % , which
	 * truncate exactly like its div() and mod(). Valid for Jalali years
	 * 1178 to 3177 (Gregorian 1799 to 3798).
	 *
	 * @return array{0: int, 1: int, 2: int}
	 */
	public static function to_jalali( int $year, int $month, int $day ): array {
		$day_number  = self::day_number( $year, $month, $day );
		$jalali_year = $year - 621;
		$calendar    = self::jalali_calendar( $jalali_year );

		$passed = $day_number - self::day_number( $year, 3, $calendar['march'] );
		if ( $passed >= 0 ) {
			if ( $passed <= 185 ) {
				// The first six months have 31 days.
				return array( $jalali_year, 1 + intdiv( $passed, 31 ), ( $passed % 31 ) + 1 );
			}
			$passed -= 186;
		} else {
			// Before Nowruz: the date belongs to the previous Jalali year. It has
			// a 30th day of Esfand when the calendar says "one year since the
			// last leap year" for the year that is about to start.
			--$jalali_year;
			$passed += 179;
			if ( 1 === $calendar['leap'] ) {
				++$passed;
			}
		}

		// The last six months have 30 days (Esfand has 29 in a common year).
		return array( $jalali_year, 7 + intdiv( $passed, 30 ), ( $passed % 30 ) + 1 );
	}

	/**
	 * Where a Jalali year starts, and how many years passed since the last leap
	 * year (0 means the year itself is leap).
	 *
	 * @return array{leap: int, gy: int, march: int} The Gregorian year and the day of March on which Farvardin 1 falls.
	 */
	private static function jalali_calendar( int $jalali_year ): array {
		$breaks = self::BREAKS;
		$leaps  = -14;
		$start  = $breaks[0];
		$jump   = 0;

		$count = count( $breaks );
		for ( $i = 1; $i < $count; $i++ ) {
			$next = $breaks[ $i ];
			$jump = $next - $start;
			if ( $jalali_year < $next ) {
				break;
			}
			$leaps += intdiv( $jump, 33 ) * 8 + intdiv( $jump % 33, 4 );
			$start = $next;
		}

		// Leap years from 621 to the start of this Jalali year, then the same count for the Gregorian calendar.
		$years  = $jalali_year - $start;
		$leaps += intdiv( $years, 33 ) * 8 + intdiv( ( $years % 33 ) + 3, 4 );
		if ( 4 === $jump % 33 && 4 === $jump - $years ) {
			++$leaps;
		}

		$gregorian = $jalali_year + 621;
		$leaps_g   = intdiv( $gregorian, 4 ) - intdiv( ( intdiv( $gregorian, 100 ) + 1 ) * 3, 4 ) - 150;

		// Years since the last leap year, counting from the start of a cycle of leap years.
		if ( $jump - $years < 6 ) {
			$years = $years - $jump + intdiv( $jump + 4, 33 ) * 33;
		}
		$leap = ( ( $years + 1 ) % 33 - 1 ) % 4;
		if ( -1 === $leap ) {
			$leap = 4;
		}

		return array(
			'leap'  => $leap,
			'gy'    => $gregorian,
			'march' => 20 + $leaps - $leaps_g,
		);
	}

	/** A serial number for a Gregorian date, as in the jalaali arithmetic. */
	private static function day_number( int $year, int $month, int $day ): int {
		$number = intdiv( ( $year + intdiv( $month - 8, 6 ) + 100100 ) * 1461, 4 )
			+ intdiv( 153 * ( ( $month + 9 ) % 12 ) + 2, 5 )
			+ $day - 34840408;
		return $number - intdiv( intdiv( $year + 100100 + intdiv( $month - 8, 6 ), 100 ) * 3, 4 ) + 752;
	}
}

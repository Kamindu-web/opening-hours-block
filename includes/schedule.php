<?php
/**
 * Schedule logic. Pure functions with no WordPress dependency, so they can be
 * tested without loading WordPress.
 *
 * @package OpeningHoursBlock
 */

namespace OpeningHoursBlock;

use DateTimeImmutable;
use DateTimeZone;

/** Day keys in display order. The index + 1 is the ISO-8601 weekday number. */
const DAYS = array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' );

/** How many days a rendered page stays correct without being re-rendered. */
const VALID_DAYS = 8;

/**
 * Whether a value is a 24-hour "HH:MM" time.
 *
 * @param mixed $value Value to check.
 */
function is_time( $value ): bool {
	return is_string( $value ) && 1 === preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d\z/', $value );
}

/**
 * Reduce untrusted block attributes to valid ranges for all seven days.
 *
 * @param mixed $raw Raw attribute value.
 * @return array<string, array<int, array{open: string, close: string}>>
 */
function sanitize_hours( $raw ): array {
	$raw   = is_array( $raw ) ? $raw : array();
	$clean = array();

	foreach ( DAYS as $day ) {
		$clean[ $day ] = array();
		$ranges        = isset( $raw[ $day ] ) && is_array( $raw[ $day ] ) ? $raw[ $day ] : array();

		foreach ( $ranges as $range ) {
			if ( is_array( $range ) && is_time( $range['open'] ?? null ) && is_time( $range['close'] ?? null ) ) {
				$clean[ $day ][] = array(
					'open'  => $range['open'],
					'close' => $range['close'],
				);
			}
		}

		usort(
			$clean[ $day ],
			static function ( $a, $b ) {
				return strcmp( $a['open'], $b['open'] );
			}
		);
	}

	return $clean;
}

/**
 * Timestamp of a wall-clock time on a given date.
 *
 * @param DateTimeImmutable $date Date in the business time zone.
 * @param string            $time Time as "HH:MM".
 */
function at_time( DateTimeImmutable $date, string $time ): int {
	list( $hour, $minute ) = array_map( 'intval', explode( ':', $time ) );
	return $date->setTime( $hour, $minute )->getTimestamp();
}

/**
 * Turn weekly hours into merged, absolute [start, end] timestamps.
 *
 * A closing time at or before the opening time falls on the next day, so
 * 18:00-02:00 crosses midnight and 00:00-00:00 means open 24 hours.
 *
 * @param array             $hours Sanitized hours.
 * @param DateTimeImmutable $now   Current time.
 * @param DateTimeZone      $tz    Business time zone.
 * @param int               $days  Number of days to look ahead.
 * @return array<int, array{0: int, 1: int}>
 */
function build_intervals( array $hours, DateTimeImmutable $now, DateTimeZone $tz, int $days ): array {
	// Start yesterday, in case last night's range is still running.
	$date      = $now->setTimezone( $tz )->setTime( 0, 0 )->modify( '-1 day' );
	$intervals = array();

	for ( $i = -1; $i <= $days; $i++ ) {
		$day = DAYS[ (int) $date->format( 'N' ) - 1 ];

		foreach ( $hours[ $day ] as $range ) {
			$end_date    = $range['close'] <= $range['open'] ? $date->modify( '+1 day' ) : $date;
			$intervals[] = array(
				at_time( $date, $range['open'] ),
				at_time( $end_date, $range['close'] ),
			);
		}

		$date = $date->modify( '+1 day' );
	}

	sort( $intervals );

	$merged = array();
	foreach ( $intervals as $interval ) {
		$last = count( $merged ) - 1;
		if ( $last >= 0 && $interval[0] <= $merged[ $last ][1] ) {
			$merged[ $last ][1] = max( $merged[ $last ][1], $interval[1] );
		} else {
			$merged[] = $interval;
		}
	}

	return $merged;
}

/**
 * Split the time from now on into alternating open and closed segments.
 *
 * A null `until` means the status never changes.
 *
 * @param array             $hours Sanitized hours.
 * @param DateTimeImmutable $now   Current time.
 * @param DateTimeZone      $tz    Business time zone.
 * @return array<int, array{from: int, until: int|null, open: bool}>
 */
function build_segments( array $hours, DateTimeImmutable $now, DateTimeZone $tz ): array {
	// Look an extra week ahead, so every segment we return has a known end.
	$look_ahead = VALID_DAYS + 8;
	$start      = $now->getTimestamp();
	$valid_to   = $now->modify( '+' . VALID_DAYS . ' days' )->getTimestamp();
	$horizon    = $now->modify( '+' . ( $look_ahead - 1 ) . ' days' )->getTimestamp();
	$segments   = array();
	$cursor     = $start;

	foreach ( build_intervals( $hours, $now, $tz, $look_ahead ) as list( $open, $close ) ) {
		if ( $close <= $start ) {
			continue;
		}

		if ( $open > $cursor ) {
			$segments[] = array(
				'from'  => $cursor,
				'until' => $open,
				'open'  => false,
			);
		}

		// Weekly hours repeat, so one range covering the whole look-ahead never ends.
		$never_ends = $open <= $start && $close >= $horizon;
		$segments[] = array(
			'from'  => max( $open, $start ),
			'until' => $never_ends ? null : $close,
			'open'  => true,
		);
		$cursor     = $close;
	}

	if ( ! $segments ) {
		$segments[] = array(
			'from'  => $start,
			'until' => null,
			'open'  => false,
		);
	}

	return array_values(
		array_filter(
			$segments,
			static function ( $segment ) use ( $valid_to ) {
				return $segment['from'] < $valid_to;
			}
		)
	);
}

/**
 * Start and end of each calendar day, so the browser can highlight "today"
 * in the business's time zone rather than the visitor's.
 *
 * @param DateTimeImmutable $now Current time.
 * @param DateTimeZone      $tz  Business time zone.
 * @return array<int, array{from: int, until: int, day: string}>
 */
function build_days( DateTimeImmutable $now, DateTimeZone $tz ): array {
	$date = $now->setTimezone( $tz )->setTime( 0, 0 );
	$days = array();

	for ( $i = 0; $i <= VALID_DAYS; $i++ ) {
		$next   = $date->modify( '+1 day' );
		$days[] = array(
			'from'  => $date->getTimestamp(),
			'until' => $next->getTimestamp(),
			'day'   => DAYS[ (int) $date->format( 'N' ) - 1 ],
		);
		$date   = $next;
	}

	return $days;
}

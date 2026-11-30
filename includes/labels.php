<?php
/**
 * Translated, locale-aware text.
 *
 * @package OpeningHoursBlock
 */

namespace OpeningHoursBlock;

use DateTimeZone;

defined( 'ABSPATH' ) || exit;

/**
 * Text for one open or closed segment.
 *
 * @param array        $segment Segment from build_segments().
 * @param DateTimeZone $tz      Business time zone.
 * @param string       $format  Site time format.
 */
function status_label( array $segment, DateTimeZone $tz, string $format ): string {
	$from  = $segment['from'];
	$until = $segment['until'];
	$open  = $segment['open'];

	if ( null === $until ) {
		return $open ? __( 'Open 24 hours', 'opening-hours-block' ) : __( 'Closed', 'opening-hours-block' );
	}

	$time     = wp_date( $format, $until, $tz );
	$same_day = wp_date( 'Y-m-d', $from, $tz ) === wp_date( 'Y-m-d', $until, $tz );

	// Closing just after midnight is clear without a weekday.
	if ( $same_day || ( $open && $until - $from < DAY_IN_SECONDS ) ) {
		return $open
			/* translators: %s: closing time. */
			? sprintf( __( 'Open now · closes at %s', 'opening-hours-block' ), $time )
			/* translators: %s: opening time. */
			: sprintf( __( 'Closed · opens at %s', 'opening-hours-block' ), $time );
	}

	$day = wp_date( 'l', $until, $tz );

	return $open
		/* translators: 1: weekday, 2: closing time. */
		? sprintf( __( 'Open now · closes %1$s at %2$s', 'opening-hours-block' ), $day, $time )
		/* translators: 1: weekday, 2: opening time. */
		: sprintf( __( 'Closed · opens %1$s at %2$s', 'opening-hours-block' ), $day, $time );
}

/**
 * Text for one range in the weekly list.
 *
 * @param array  $range  Range with "HH:MM" open and close times.
 * @param string $format Site time format.
 */
function range_label( array $range, string $format ): string {
	if ( $range['open'] === $range['close'] ) {
		return __( 'Open 24 hours', 'opening-hours-block' );
	}

	// Format against UTC: these are wall-clock times with no date.
	$utc         = new DateTimeZone( 'UTC' );
	$format_time = static function ( $time ) use ( $format, $utc ) {
		return wp_date( $format, strtotime( "2000-01-01 {$time} UTC" ), $utc );
	};

	return $format_time( $range['open'] ) . ' – ' . $format_time( $range['close'] );
}

<?php
/**
 * Plain PHP tests for the schedule logic. Run with: npm run test:php
 *
 * @package OpeningHoursBlock
 */

namespace OpeningHoursBlock;

use DateTimeImmutable;
use DateTimeZone;

require __DIR__ . '/../includes/schedule.php';

$failures = 0;
$total    = 0;

function check( string $name, $expected, $actual ): void {
	global $failures, $total;
	++$total;
	if ( $expected !== $actual ) {
		++$failures;
		echo "FAIL {$name}\n  expected: " . json_encode( $expected ) . "\n  actual:   " . json_encode( $actual ) . "\n";
	} else {
		echo "ok   {$name}\n";
	}
}

/** Segments as readable strings in the business time zone. */
function segments( array $hours, string $now, string $zone ): array {
	$tz  = new DateTimeZone( $zone );
	$fmt = static function ( $ts ) use ( $tz ) {
		return null === $ts ? 'never' : ( new DateTimeImmutable( "@{$ts}" ) )->setTimezone( $tz )->format( 'D H:i' );
	};
	return array_map(
		static function ( $s ) use ( $fmt ) {
			return ( $s['open'] ? 'open ' : 'closed ' ) . $fmt( $s['from'] ) . ' > ' . $fmt( $s['until'] );
		},
		build_segments( sanitize_hours( $hours ), new DateTimeImmutable( $now, $tz ), $tz )
	);
}

$nine_five = array( array( 'open' => '09:00', 'close' => '17:00' ) );
$weekdays  = array_fill_keys( array( 'mon', 'tue', 'wed', 'thu', 'fri' ), $nine_five );
$all_day   = array( array( 'open' => '00:00', 'close' => '00:00' ) );

// 2026-11-30 is a Monday.
$s = segments( $weekdays, '2026-11-30 10:00', 'Asia/Colombo' );
check( 'open during hours', 'open Mon 10:00 > Mon 17:00', $s[0] );
check( 'then closed overnight', 'closed Mon 17:00 > Tue 09:00', $s[1] );

$s = segments( $weekdays, '2026-11-30 08:00', 'Asia/Colombo' );
check( 'closed before opening', 'closed Mon 08:00 > Mon 09:00', $s[0] );
$s = segments( $weekdays, '2026-11-30 09:00', 'Asia/Colombo' );
check( 'open exactly at opening time', 'open Mon 09:00 > Mon 17:00', $s[0] );
$s = segments( $weekdays, '2026-11-30 17:00', 'Asia/Colombo' );
check( 'closed exactly at closing time', 'closed Mon 17:00 > Tue 09:00', $s[0] );

$s = segments( $weekdays, '2026-12-04 18:00', 'Asia/Colombo' );
check( 'closed over the weekend', 'closed Fri 18:00 > Mon 09:00', $s[0] );

$bar = array( 'fri' => array( array( 'open' => '18:00', 'close' => '02:00' ) ) );
$s   = segments( $bar, '2026-12-05 01:00', 'Europe/Brussels' );
check( 'last night still running after midnight', 'open Sat 01:00 > Sat 02:00', $s[0] );
check( 'next opening is a week away', 'closed Sat 02:00 > Fri 18:00', $s[1] );

$split = array(
	'mon' => array(
		array( 'open' => '13:00', 'close' => '18:00' ),
		array( 'open' => '08:00', 'close' => '12:00' ),
	),
);
$s     = segments( $split, '2026-11-30 12:30', 'Asia/Colombo' );
check( 'lunch break, ranges given out of order', 'closed Mon 12:30 > Mon 13:00', $s[0] );

$overlap = array(
	'mon' => array(
		array( 'open' => '09:00', 'close' => '13:00' ),
		array( 'open' => '12:00', 'close' => '17:00' ),
	),
);
$s       = segments( $overlap, '2026-11-30 10:00', 'Asia/Colombo' );
check( 'overlapping ranges merge', 'open Mon 10:00 > Mon 17:00', $s[0] );

check( 'always open', array( 'open Mon 10:00 > never' ), segments( array_fill_keys( DAYS, $all_day ), '2026-11-30 10:00', 'Asia/Colombo' ) );
check( 'always closed', array( 'closed Mon 10:00 > never' ), segments( array(), '2026-11-30 10:00', 'Asia/Colombo' ) );

$s = segments( array( 'mon' => $nine_five ), '2026-11-30 18:00', 'Asia/Colombo' );
check( 'one day a week', 'closed Mon 18:00 > Mon 09:00', $s[0] );

// Daylight saving: New York moves forward on Sunday 2026-03-08 at 02:00.
$tz        = new DateTimeZone( 'America/New_York' );
$intervals = build_intervals(
	sanitize_hours( array( 'sat' => array( array( 'open' => '22:00', 'close' => '04:00' ) ) ) ),
	new DateTimeImmutable( '2026-03-07 23:00', $tz ),
	$tz,
	1
);
check( 'overnight range is one hour shorter when clocks go forward', 5 * 3600, $intervals[0][1] - $intervals[0][0] );

// Every rendered moment must be covered, with no gaps or overlaps.
$tz   = new DateTimeZone( 'America/New_York' );
$now  = new DateTimeImmutable( '2026-10-30 10:00', $tz );
$list = build_segments( sanitize_hours( $weekdays ), $now, $tz );
$ok   = $list[0]['from'] === $now->getTimestamp();
for ( $i = 1; $i < count( $list ); $i++ ) {
	$ok = $ok && $list[ $i ]['from'] === $list[ $i - 1 ]['until'] && $list[ $i ]['open'] !== $list[ $i - 1 ]['open'];
}
$ok = $ok && end( $list )['until'] >= $now->modify( '+' . VALID_DAYS . ' days' )->getTimestamp();
check( 'segments are contiguous across a clock change', true, $ok );

$days = build_days( new DateTimeImmutable( '2026-11-30 20:00', new DateTimeZone( 'UTC' ) ), new DateTimeZone( 'Asia/Colombo' ) );
check( 'today follows the business time zone', 'tue', $days[0]['day'] );

$empty = array_fill_keys( DAYS, array() );
check( 'garbage attributes are dropped', $empty, sanitize_hours( 'nope' ) );
check(
	'invalid times are dropped',
	$empty,
	sanitize_hours(
		array(
			'mon' => array(
				array( 'open' => '25:00', 'close' => '17:00' ),
				array( 'open' => "09:00\n", 'close' => '17:00' ),
				array( 'open' => '<b>', 'close' => array() ),
				'x',
			),
			'xyz' => $nine_five,
		)
	)
);

echo "\n" . ( $total - $failures ) . "/{$total} passed\n";
exit( $failures ? 1 : 0 );

<?php
/**
 * Front-end markup.
 *
 * All time zone work happens here. The browser only compares the clock with
 * absolute timestamps, so the status stays right on a cached page.
 *
 * @package OpeningHoursBlock
 *
 * @var array $attributes Block attributes.
 */

namespace OpeningHoursBlock;

defined( 'ABSPATH' ) || exit;

global $wp_locale;

$kd_hours    = sanitize_hours( $attributes['hours'] ?? array() );
$kd_tz       = wp_timezone();
$kd_now      = new \DateTimeImmutable( 'now', $kd_tz );
$kd_days     = build_days( $kd_now, $kd_tz );
$kd_format   = (string) get_option( 'time_format', 'H:i' );
$kd_segments = build_segments( $kd_hours, $kd_now, $kd_tz );

foreach ( $kd_segments as $kd_index => $kd_segment ) {
	$kd_segments[ $kd_index ]['label'] = status_label( $kd_segment, $kd_tz, $kd_format );
}

$kd_current                       = array_fill_keys( DAYS, null );
$kd_current[ $kd_days[0]['day'] ] = 'date';

$kd_context = array(
	'segments'   => $kd_segments,
	'days'       => $kd_days,
	'validUntil' => $kd_now->modify( '+' . VALID_DAYS . ' days' )->getTimestamp(),
	'label'      => $kd_segments[0]['label'],
	'isOpen'     => $kd_segments[0]['open'],
	'current'    => $kd_current,
);
?>
<div
	<?php echo get_block_wrapper_attributes( array( 'class' => 'kd-hours' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>
	data-wp-interactive="kamindu/opening-hours"
	<?php echo wp_interactivity_data_wp_context( $kd_context ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped by core. ?>
	data-wp-init="callbacks.start"
>
	<?php if ( ! empty( $attributes['showStatus'] ) ) : ?>
		<p
			class="kd-hours__status"
			data-wp-text="context.label"
			data-wp-class--is-open="context.isOpen"
			data-wp-bind--hidden="!context.label"
		></p>
	<?php endif; ?>
	<dl class="kd-hours__list">
		<?php foreach ( DAYS as $kd_index => $kd_day ) : ?>
			<div class="kd-hours__row" data-wp-bind--aria-current="context.current.<?php echo esc_attr( $kd_day ); ?>">
				<dt><?php echo esc_html( $wp_locale->get_weekday( ( $kd_index + 1 ) % 7 ) ); ?></dt>
				<dd>
					<?php if ( ! $kd_hours[ $kd_day ] ) : ?>
						<?php esc_html_e( 'Closed', 'opening-hours-block' ); ?>
					<?php endif; ?>
					<?php foreach ( $kd_hours[ $kd_day ] as $kd_range ) : ?>
						<span class="kd-hours__time"><?php echo esc_html( range_label( $kd_range, $kd_format ) ); ?></span>
					<?php endforeach; ?>
				</dd>
			</div>
		<?php endforeach; ?>
	</dl>
</div>

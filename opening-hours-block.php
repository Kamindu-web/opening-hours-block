<?php
/**
 * Plugin Name:       Opening Hours Block
 * Description:       Weekly opening hours with a live open/closed status that stays correct on cached pages.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Author:            Kamindu Dushmantha
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       opening-hours-block
 *
 * @package OpeningHoursBlock
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/schedule.php';
require_once __DIR__ . '/includes/labels.php';

add_action(
	'init',
	static function () {
		register_block_type( __DIR__ . '/build' );
	}
);

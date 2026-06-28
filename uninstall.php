<?php
/**
 * Uninstall WooTale Order Tracking.
 *
 * @package WooTaleOrderTracking
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'wootale_order_tracking_settings' );


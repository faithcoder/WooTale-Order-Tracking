<?php
/**
 * Plugin Name: WooTale Order Tracking
 * Plugin URI: https://faithcoder.com/
 * Description: Enhances the WooCommerce order tracking shortcode with a modern progress tracker and custom fulfillment statuses.
 * Version: 1.0.1
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Author: WooTale by Arif
 * Author URI: https://faithcoder.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wootale-order-tracking
 * Domain Path: /languages
 *
 * @package WooTaleOrderTracking
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WOOTALE_ORDER_TRACKING_FILE' ) ) {
	define( 'WOOTALE_ORDER_TRACKING_FILE', __FILE__ );
}

if ( ! defined( 'WOOTALE_ORDER_TRACKING_PATH' ) ) {
	define( 'WOOTALE_ORDER_TRACKING_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'WOOTALE_ORDER_TRACKING_URL' ) ) {
	define( 'WOOTALE_ORDER_TRACKING_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'WOOTALE_ORDER_TRACKING_OPTION' ) ) {
	define( 'WOOTALE_ORDER_TRACKING_OPTION', 'wootale_order_tracking_settings' );
}

require_once WOOTALE_ORDER_TRACKING_PATH . 'includes/class-wootale-order-tracking.php';

WooTale_Order_Tracking::instance();


<?php
/**
 * Plugin Name: WooTale Order Tracking
 * Plugin URI: https://faithcoder.com/
 * Description: Enhances the WooCommerce order tracking shortcode with a modern progress tracker and custom fulfillment statuses.
 * Version: 1.0.0
 * Author: WooTale by Arif
 * Author URI: https://faithcoder.com/
 * Text Domain: wootale-order-tracking
 * Domain Path: /languages
 *
 * @package WooTaleOrderTracking
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'WooTale_Order_Tracking' ) ) {
	/**
	 * Main plugin class.
	 */
	final class WooTale_Order_Tracking {
		/**
		 * Plugin version.
		 *
		 * @var string
		 */
		const VERSION = '1.0.0';

		/**
		 * Singleton instance.
		 *
		 * @var WooTale_Order_Tracking|null
		 */
		private static $instance = null;

		/**
		 * Bootstrap the plugin.
		 *
		 * @return WooTale_Order_Tracking
		 */
		public static function instance() {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Constructor.
		 */
		private function __construct() {
			$this->define_constants();

			add_action( 'init', array( $this, 'register_order_statuses' ) );
			add_action( 'init', array( $this, 'maybe_download_invoice' ) );
			add_filter( 'wc_order_statuses', array( $this, 'inject_order_statuses' ) );
			add_action( 'init', array( $this, 'load_textdomain' ) );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
			add_filter( 'woocommerce_locate_template', array( $this, 'locate_template' ), 20, 3 );
			add_action( 'woocommerce_order_status_changed', array( $this, 'capture_status_timestamp' ), 10, 4 );
		}

		/**
		 * Define plugin constants.
		 *
		 * @return void
		 */
		private function define_constants() {
			if ( ! defined( 'WOOTALE_ORDER_TRACKING_FILE' ) ) {
				define( 'WOOTALE_ORDER_TRACKING_FILE', __FILE__ );
			}

			if ( ! defined( 'WOOTALE_ORDER_TRACKING_PATH' ) ) {
				define( 'WOOTALE_ORDER_TRACKING_PATH', plugin_dir_path( __FILE__ ) );
			}

			if ( ! defined( 'WOOTALE_ORDER_TRACKING_URL' ) ) {
				define( 'WOOTALE_ORDER_TRACKING_URL', plugin_dir_url( __FILE__ ) );
			}
		}

		/**
		 * Load plugin translations.
		 *
		 * @return void
		 */
		public function load_textdomain() {
			load_plugin_textdomain( 'wootale-order-tracking', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
		}

		/**
		 * Determine whether WooCommerce is active.
		 *
		 * @return bool
		 */
		public static function is_woocommerce_active() {
			return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_order' );
		}

		/**
		 * Register custom WooCommerce order statuses.
		 *
		 * @return void
		 */
		public function register_order_statuses() {
			if ( ! self::is_woocommerce_active() ) {
				return;
			}

			$statuses = array(
				'wc-packed'           => esc_html__( 'Packed', 'wootale-order-tracking' ),
				'wc-shipped'          => esc_html__( 'Shipped', 'wootale-order-tracking' ),
				'wc-out-for-delivery' => esc_html__( 'Out for Delivery', 'wootale-order-tracking' ),
			);

			foreach ( $statuses as $status_key => $label ) {
				register_post_status(
					$status_key,
					array(
						'label'                     => $label,
						'public'                    => true,
						'exclude_from_search'       => false,
						'show_in_admin_all_list'    => true,
						'show_in_admin_status_list' => true,
						'label_count'               => _n_noop(
							$label . ' <span class="count">(%s)</span>',
							$label . ' <span class="count">(%s)</span>',
							'wootale-order-tracking'
						),
					)
				);
			}
		}

		/**
		 * Insert custom order statuses after processing.
		 *
		 * @param array<string, string> $order_statuses WooCommerce order statuses.
		 * @return array<string, string>
		 */
		public function inject_order_statuses( $order_statuses ) {
			if ( ! self::is_woocommerce_active() ) {
				return $order_statuses;
			}

			$custom_statuses = array(
				'wc-packed'           => esc_html__( 'Packed', 'wootale-order-tracking' ),
				'wc-shipped'          => esc_html__( 'Shipped', 'wootale-order-tracking' ),
				'wc-out-for-delivery' => esc_html__( 'Out for Delivery', 'wootale-order-tracking' ),
			);

			$updated_statuses = array();
			$inserted         = false;

			foreach ( $order_statuses as $status_key => $label ) {
				$updated_statuses[ $status_key ] = $label;

				if ( 'wc-processing' === $status_key ) {
					foreach ( $custom_statuses as $custom_key => $custom_label ) {
						$updated_statuses[ $custom_key ] = $custom_label;
					}

					$inserted = true;
				}
			}

			if ( ! $inserted ) {
				foreach ( $custom_statuses as $custom_key => $custom_label ) {
					$updated_statuses[ $custom_key ] = $custom_label;
				}
			}

			return $updated_statuses;
		}

		/**
		 * Load assets only on the order tracking page.
		 *
		 * @return void
		 */
		public function enqueue_assets() {
			if ( ! self::is_woocommerce_active() || ! $this->should_load_assets() ) {
				return;
			}

			wp_enqueue_style(
				'wootale-order-tracking',
				WOOTALE_ORDER_TRACKING_URL . 'assets/css/wootale-order-tracking.css',
				array(),
				self::VERSION
			);

			wp_enqueue_script(
				'wootale-order-tracking',
				WOOTALE_ORDER_TRACKING_URL . 'assets/js/wootale-order-tracking.js',
				array(),
				self::VERSION,
				true
			);
		}

		/**
		 * Check whether the current request needs the tracking assets.
		 *
		 * @return bool
		 */
		private function should_load_assets() {
			global $post;

			if ( is_admin() ) {
				return false;
			}

			if ( isset( $_REQUEST['orderid'] ) || isset( $_REQUEST['order_email'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return true;
			}

			if ( $post instanceof WP_Post && has_shortcode( $post->post_content, 'woocommerce_order_tracking' ) ) {
				return true;
			}

			return false;
		}

		/**
		 * Override WooCommerce tracking template.
		 *
		 * @param string $template      Template path.
		 * @param string $template_name Template name.
		 * @param string $template_path Template path inside WooCommerce.
		 * @return string
		 */
		public function locate_template( $template, $template_name, $template_path ) {
			if ( ! self::is_woocommerce_active() ) {
				return $template;
			}

			if ( 'order/tracking.php' !== $template_name ) {
				return $template;
			}

			$custom_template = WOOTALE_ORDER_TRACKING_PATH . 'templates/tracking.php';

			if ( file_exists( $custom_template ) ) {
				return $custom_template;
			}

			return $template;
		}

		/**
		 * Get tracker step definitions.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return array<string, string>
		 */
		public static function get_tracking_steps( $order ) {
			$steps = array(
				'pending'          => esc_html__( 'Order Placed', 'wootale-order-tracking' ),
				'processing'       => esc_html__( 'Processing', 'wootale-order-tracking' ),
				'packed'           => esc_html__( 'Packed', 'wootale-order-tracking' ),
				'shipped'          => esc_html__( 'Shipped', 'wootale-order-tracking' ),
				'out-for-delivery' => esc_html__( 'Out for Delivery', 'wootale-order-tracking' ),
				'completed'        => esc_html__( 'Delivered', 'wootale-order-tracking' ),
			);

			return apply_filters( 'wootale_order_tracking_steps', $steps, $order );
		}

		/**
		 * Get the normalized step key for an order status.
		 *
		 * @param string $status Raw WooCommerce order status.
		 * @return string
		 */
		public static function normalize_status_to_step( $status ) {
			$map = array(
				'pending'          => 'pending',
				'on-hold'          => 'pending',
				'processing'       => 'processing',
				'packed'           => 'packed',
				'shipped'          => 'shipped',
				'out-for-delivery' => 'out-for-delivery',
				'completed'        => 'completed',
				'cancelled'        => 'processing',
				'failed'           => 'processing',
				'refunded'         => 'completed',
			);

			$normalized_status = isset( $map[ $status ] ) ? $map[ $status ] : 'pending';

			return apply_filters( 'wootale_order_tracking_status_map', $normalized_status, $status );
		}

		/**
		 * Get the current order step index.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return int
		 */
		public static function get_current_step_index( $order ) {
			$steps      = self::get_tracking_steps( $order );
			$status_key = self::normalize_status_to_step( $order->get_status() );
			$step_keys  = array_keys( $steps );
			$step_index = array_search( $status_key, $step_keys, true );

			return false === $step_index ? 0 : (int) $step_index;
		}

		/**
		 * Get an alert message for exceptional statuses.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return string
		 */
		public static function get_status_alert_message( $order ) {
			$status = $order->get_status();

			$messages = array(
				'cancelled' => esc_html__( 'This order has been cancelled. Please contact support if you need more details.', 'wootale-order-tracking' ),
				'failed'    => esc_html__( 'This order has failed. Payment may not have completed successfully.', 'wootale-order-tracking' ),
				'refunded'  => esc_html__( 'This order has been refunded. Please review your payment records or contact support.', 'wootale-order-tracking' ),
			);

			$message = isset( $messages[ $status ] ) ? $messages[ $status ] : '';

			return apply_filters( 'wootale_order_tracking_alert_message', $message, $order );
		}

		/**
		 * Get a CSS modifier for exceptional statuses.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return string
		 */
		public static function get_status_state_class( $order ) {
			$status = $order->get_status();

			if ( in_array( $status, array( 'cancelled', 'failed', 'refunded' ), true ) ) {
				return 'is-warning';
			}

			return '';
		}

		/**
		 * Persist timestamps for each tracked status.
		 *
		 * @param int      $order_id    Order ID.
		 * @param string   $old_status  Previous status.
		 * @param string   $new_status  New status.
		 * @param WC_Order $order       WooCommerce order object.
		 * @return void
		 */
		public function capture_status_timestamp( $order_id, $old_status, $new_status, $order ) {
			if ( ! $order instanceof WC_Order ) {
				return;
			}

			$timestamps = self::get_status_timestamps( $order );

			if ( empty( $timestamps['pending'] ) && $order->get_date_created() ) {
				$timestamps['pending'] = $order->get_date_created()->getTimestamp();
			}

			if ( empty( $timestamps[ $new_status ] ) ) {
				$timestamps[ $new_status ] = time();
			}

			update_post_meta( $order_id, '_wootale_status_timestamps', $timestamps );
		}

		/**
		 * Get stored status timestamps.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return array<string, int>
		 */
		public static function get_status_timestamps( $order ) {
			$timestamps = get_post_meta( $order->get_id(), '_wootale_status_timestamps', true );
			$timestamps = is_array( $timestamps ) ? $timestamps : array();

			if ( empty( $timestamps['pending'] ) && $order->get_date_created() ) {
				$timestamps['pending'] = $order->get_date_created()->getTimestamp();
			}

			$current_status = $order->get_status();

			if ( empty( $timestamps[ $current_status ] ) && $order->get_date_modified() ) {
				$timestamps[ $current_status ] = $order->get_date_modified()->getTimestamp();
			}

			return $timestamps;
		}

		/**
		 * Get timestamp labels for each step.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return array<string, string>
		 */
		public static function get_step_timestamps( $order ) {
			$steps      = self::get_tracking_steps( $order );
			$timestamps = self::get_status_timestamps( $order );
			$labels     = array();

			foreach ( array_keys( $steps ) as $step_key ) {
				if ( isset( $timestamps[ $step_key ] ) ) {
					$labels[ $step_key ] = wp_date( get_option( 'date_format' ) . ', ' . get_option( 'time_format' ), (int) $timestamps[ $step_key ] );
				} else {
					$labels[ $step_key ] = esc_html__( '—', 'wootale-order-tracking' );
				}
			}

			return apply_filters( 'wootale_order_tracking_step_timestamps', $labels, $order, $timestamps );
		}

		/**
		 * Get status summary text.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return string
		 */
		public static function get_status_subtitle( $order ) {
			$subtitles = array(
				'pending'          => esc_html__( 'Awaiting confirmation', 'wootale-order-tracking' ),
				'on-hold'          => esc_html__( 'Awaiting confirmation', 'wootale-order-tracking' ),
				'processing'       => esc_html__( 'We are preparing your order', 'wootale-order-tracking' ),
				'packed'           => esc_html__( 'Packed and ready to move', 'wootale-order-tracking' ),
				'shipped'          => esc_html__( 'Arriving soon', 'wootale-order-tracking' ),
				'out-for-delivery' => esc_html__( 'Courier is on the way', 'wootale-order-tracking' ),
				'completed'        => esc_html__( 'Delivered successfully', 'wootale-order-tracking' ),
				'cancelled'        => esc_html__( 'This order was cancelled', 'wootale-order-tracking' ),
				'failed'           => esc_html__( 'Payment needs attention', 'wootale-order-tracking' ),
				'refunded'         => esc_html__( 'Payment has been refunded', 'wootale-order-tracking' ),
			);

			$status   = $order->get_status();
			$subtitle = isset( $subtitles[ $status ] ) ? $subtitles[ $status ] : '';

			return apply_filters( 'wootale_order_tracking_status_subtitle', $subtitle, $order );
		}

		/**
		 * Get a human-readable tracking identifier.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return string
		 */
		public static function get_tracking_id( $order ) {
			$meta_keys = array(
				'_wootale_tracking_id',
				'_tracking_number',
				'_wc_shipment_tracking_items',
			);

			$tracking_id = '';

			foreach ( $meta_keys as $meta_key ) {
				$value = $order->get_meta( $meta_key, true );

				if ( is_string( $value ) && '' !== trim( $value ) ) {
					$tracking_id = trim( $value );
					break;
				}
			}

			if ( empty( $tracking_id ) ) {
				$tracking_id = 'TRK' . preg_replace( '/\D+/', '', (string) $order->get_order_number() );
			}

			return (string) apply_filters( 'wootale_order_tracking_tracking_id', $tracking_id, $order );
		}

		/**
		 * Get icon markup.
		 *
		 * @param string $name Icon name.
		 * @return string
		 */
		public static function get_icon_svg( $name ) {
			$icons = array(
				'bag'      => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 9V7a5 5 0 0 1 10 0v2"/><path d="M5 9h14l-1 11a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 9Z"/><path d="M9 13v2"/><path d="M15 13v2"/></svg>',
				'calendar' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 2v4"/><path d="M16 2v4"/><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/></svg>',
				'tag'      => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m20 10-8.6 8.6a2 2 0 0 1-2.8 0L3 13V4h9l8 6Z"/><circle cx="8.5" cy="8.5" r="1.5"/></svg>',
				'card'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18"/><path d="M7 15h3"/></svg>',
				'mail'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m4 7 8 6 8-6"/></svg>',
				'phone'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.9v2a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 3.2 2 2 0 0 1 4.1 1h2a2 2 0 0 1 2 1.7l.4 3a2 2 0 0 1-.6 1.8L6.6 8.8a16 16 0 0 0 8.6 8.6l1.3-1.3a2 2 0 0 1 1.8-.6l3 .4A2 2 0 0 1 22 16.9Z"/></svg>',
				'download' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v11"/><path d="m8 10 4 4 4-4"/><path d="M4 20h16"/></svg>',
				'pin'      => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s6-5.4 6-11a6 6 0 1 0-12 0c0 5.6 6 11 6 11Z"/><circle cx="12" cy="10" r="2.5"/></svg>',
				'info'     => '<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 10v6"/><path d="M12 7h.01"/></svg>',
				'check'    => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4.2 4.2L19 6.5"/></svg>',
			);

			return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
		}

		/**
		 * Get invoice download URL.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return string
		 */
		public static function get_invoice_download_url( $order ) {
			$args = array(
				'wootale_download_invoice' => 1,
				'order_id'                 => $order->get_id(),
				'order_key'                => $order->get_order_key(),
				'order_email'              => $order->get_billing_email(),
				'_wpnonce'                 => wp_create_nonce( 'wootale_download_invoice_' . $order->get_id() ),
			);

			return add_query_arg( $args, home_url( '/' ) );
		}

		/**
		 * Handle invoice download requests.
		 *
		 * @return void
		 */
		public function maybe_download_invoice() {
			if ( ! self::is_woocommerce_active() ) {
				return;
			}

			if ( empty( $_GET['wootale_download_invoice'] ) || empty( $_GET['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				return;
			}

			$order_id = absint( wp_unslash( $_GET['order_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$nonce    = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( ! wp_verify_nonce( $nonce, 'wootale_download_invoice_' . $order_id ) ) {
				wp_die( esc_html__( 'Invalid invoice request.', 'wootale-order-tracking' ) );
			}

			$order = wc_get_order( $order_id );

			if ( ! $order instanceof WC_Order ) {
				wp_die( esc_html__( 'Order not found.', 'wootale-order-tracking' ) );
			}

			$order_key   = isset( $_GET['order_key'] ) ? sanitize_text_field( wp_unslash( $_GET['order_key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$order_email = isset( $_GET['order_email'] ) ? sanitize_email( wp_unslash( $_GET['order_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

			if ( $order->get_order_key() !== $order_key || strtolower( $order->get_billing_email() ) !== strtolower( $order_email ) ) {
				wp_die( esc_html__( 'You are not allowed to download this invoice.', 'wootale-order-tracking' ) );
			}

			nocache_headers();
			header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
			header( 'Content-Disposition: attachment; filename="invoice-order-' . $order->get_order_number() . '.html"' );

			echo self::get_invoice_html( $order ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			exit;
		}

		/**
		 * Render downloadable invoice HTML.
		 *
		 * @param WC_Order $order WooCommerce order object.
		 * @return string
		 */
		public static function get_invoice_html( $order ) {
			ob_start();
			?>
			<!doctype html>
			<html <?php language_attributes(); ?>>
			<head>
				<meta charset="<?php bloginfo( 'charset' ); ?>">
				<meta name="viewport" content="width=device-width, initial-scale=1">
				<title><?php echo esc_html( sprintf( 'Invoice - Order #%s', $order->get_order_number() ) ); ?></title>
				<style>
					body{font-family:Arial,sans-serif;color:#14213d;margin:40px;background:#f7f9fc}
					.invoice{max-width:860px;margin:0 auto;background:#fff;border:1px solid #dbe4f0;border-radius:20px;padding:32px}
					.invoice-header,.invoice-total-row{display:flex;justify-content:space-between;gap:20px}
					.invoice-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin:24px 0}
					.invoice-card{background:#f9fbff;border:1px solid #e4ebf5;border-radius:14px;padding:16px}
					.invoice-items{width:100%;border-collapse:collapse;margin-top:24px}
					.invoice-items th,.invoice-items td{padding:14px 0;border-bottom:1px solid #e8eef6;text-align:left}
					.invoice-items th:last-child,.invoice-items td:last-child{text-align:right}
					.invoice-total{margin-top:24px;padding:18px;border-radius:16px;background:#f3f7ff;border:1px solid #dfe8fb}
					@media (max-width:640px){body{margin:16px}.invoice{padding:20px}.invoice-header,.invoice-total-row{flex-direction:column}.invoice-grid{grid-template-columns:1fr}}
				</style>
			</head>
			<body>
				<div class="invoice">
					<div class="invoice-header">
						<div>
							<h1><?php echo esc_html( get_bloginfo( 'name' ) ); ?></h1>
							<p><?php esc_html_e( 'Order Invoice', 'wootale-order-tracking' ); ?></p>
						</div>
						<div>
							<strong><?php echo esc_html( sprintf( 'Order #%s', $order->get_order_number() ) ); ?></strong><br>
							<span><?php echo esc_html( wc_format_datetime( $order->get_date_created() ) ); ?></span>
						</div>
					</div>
					<div class="invoice-grid">
						<div class="invoice-card">
							<strong><?php esc_html_e( 'Billing', 'wootale-order-tracking' ); ?></strong>
							<p><?php echo wp_kses_post( $order->get_formatted_billing_address() ?: esc_html__( 'N/A', 'wootale-order-tracking' ) ); ?></p>
						</div>
						<div class="invoice-card">
							<strong><?php esc_html_e( 'Shipping', 'wootale-order-tracking' ); ?></strong>
							<p><?php echo wp_kses_post( $order->get_formatted_shipping_address() ?: esc_html__( 'N/A', 'wootale-order-tracking' ) ); ?></p>
						</div>
					</div>
					<table class="invoice-items">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Item', 'wootale-order-tracking' ); ?></th>
								<th><?php esc_html_e( 'Qty', 'wootale-order-tracking' ); ?></th>
								<th><?php esc_html_e( 'Total', 'wootale-order-tracking' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $order->get_items() as $item ) : ?>
								<tr>
									<td><?php echo esc_html( $item->get_name() ); ?></td>
									<td><?php echo esc_html( (string) $item->get_quantity() ); ?></td>
									<td><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<div class="invoice-total">
						<div class="invoice-total-row"><span><?php esc_html_e( 'Subtotal', 'wootale-order-tracking' ); ?></span><strong><?php echo wp_kses_post( $order->get_subtotal_to_display() ); ?></strong></div>
						<div class="invoice-total-row"><span><?php esc_html_e( 'Shipping', 'wootale-order-tracking' ); ?></span><strong><?php echo wp_kses_post( wc_price( (float) $order->get_shipping_total(), array( 'currency' => $order->get_currency() ) ) ); ?></strong></div>
						<div class="invoice-total-row"><span><?php esc_html_e( 'Total', 'wootale-order-tracking' ); ?></span><strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong></div>
					</div>
				</div>
			</body>
			</html>
			<?php
			return (string) ob_get_clean();
		}
	}

	WooTale_Order_Tracking::instance();
}

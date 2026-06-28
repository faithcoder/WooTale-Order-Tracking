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
			add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
			add_action( 'admin_init', array( $this, 'register_settings' ) );
			add_action( 'current_screen', array( $this, 'suppress_external_admin_notices' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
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

			if ( ! defined( 'WOOTALE_ORDER_TRACKING_OPTION' ) ) {
				define( 'WOOTALE_ORDER_TRACKING_OPTION', 'wootale_order_tracking_settings' );
			}
		}

		/**
		 * Register the plugin admin menu.
		 *
		 * @return void
		 */
		public function register_admin_menu() {
			add_menu_page(
				esc_html__( 'WooTale Order Tracking', 'wootale-order-tracking' ),
				esc_html__( 'WooTale Order Tracking', 'wootale-order-tracking' ),
				'manage_options',
				'wootale-order-tracking',
				array( $this, 'render_admin_page' ),
				'dashicons-location-alt',
				56
			);
		}

		/**
		 * Register the plugin settings.
		 *
		 * @return void
		 */
		public function register_settings() {
			register_setting(
				'wootale_order_tracking_group',
				WOOTALE_ORDER_TRACKING_OPTION,
				array(
					'type'              => 'array',
					'sanitize_callback' => array( $this, 'sanitize_settings' ),
					'default'           => self::get_default_settings(),
				)
			);
		}

		/**
		 * Keep unrelated plugin notices from breaking the builder dashboard layout.
		 *
		 * @param WP_Screen|null $screen Current admin screen.
		 * @return void
		 */
		public function suppress_external_admin_notices( $screen ) {
			if ( ! $screen instanceof WP_Screen || 'toplevel_page_wootale-order-tracking' !== $screen->id ) {
				return;
			}

			remove_all_actions( 'admin_notices' );
			remove_all_actions( 'all_admin_notices' );
		}

		/**
		 * Enqueue admin builder assets.
		 *
		 * @param string $hook_suffix Current admin page hook.
		 * @return void
		 */
		public function enqueue_admin_assets( $hook_suffix ) {
			if ( 'toplevel_page_wootale-order-tracking' !== $hook_suffix ) {
				return;
			}

			wp_enqueue_media();

			wp_enqueue_style(
				'wootale-order-tracking-admin',
				WOOTALE_ORDER_TRACKING_URL . 'assets/css/wootale-order-tracking-admin.css',
				array(),
				self::VERSION
			);

			wp_enqueue_script(
				'wootale-order-tracking-admin',
				WOOTALE_ORDER_TRACKING_URL . 'assets/js/wootale-order-tracking-admin.js',
				array(),
				self::VERSION,
				true
			);

			wp_localize_script(
				'wootale-order-tracking-admin',
				'wootaleOrderTrackingAdmin',
				array(
					'settings' => self::get_settings(),
				)
			);
		}

		/**
		 * Get default plugin settings.
		 *
		 * @return array<string, mixed>
		 */
		public static function get_default_settings() {
			return array(
				'general'          => array(
					'enable_enhanced_ui' => true,
					'show_status_pill' => true,
					'show_invoice_button' => true,
					'show_order_summary' => true,
					'show_shipping_address' => true,
					'show_contact_email' => true,
					'show_contact_phone' => true,
					'show_order_notes'  => true,
					'show_support_message' => true,
					'show_support_button' => true,
				),
				'steps'            => array(
					'pending'          => array( 'enabled' => true, 'label' => 'Order Placed', 'statuses' => 'pending,on-hold' ),
					'processing'       => array( 'enabled' => true, 'label' => 'Processing', 'statuses' => 'processing' ),
					'packed'           => array( 'enabled' => true, 'label' => 'Packed', 'statuses' => 'packed' ),
					'shipped'          => array( 'enabled' => true, 'label' => 'Shipped', 'statuses' => 'shipped' ),
					'out-for-delivery' => array( 'enabled' => true, 'label' => 'Out for Delivery', 'statuses' => 'out-for-delivery' ),
					'completed'        => array( 'enabled' => true, 'label' => 'Delivered', 'statuses' => 'completed' ),
				),
				'design'           => array(
					'layout_style'  => 'modern-card',
					'primary_color' => '#2f6df6',
					'success_color' => '#16b364',
					'border_radius' => '18',
					'card_shadow'   => 'medium',
					'font_size'     => 'medium',
				),
				'info_cards'       => array(
					'show_order_date'    => true,
					'show_current_status'=> true,
					'show_payment_method'=> true,
					'show_billing_email' => true,
					'icon_style'         => 'outline',
					'cards'              => array(
						array( 'enabled' => true, 'type' => 'order_date', 'label' => 'Order Date', 'image_url' => '' ),
						array( 'enabled' => true, 'type' => 'current_status', 'label' => 'Current Status', 'image_url' => '' ),
						array( 'enabled' => true, 'type' => 'payment_method', 'label' => 'Payment Method', 'image_url' => '' ),
						array( 'enabled' => true, 'type' => 'billing_email', 'label' => 'Billing Email', 'image_url' => '' ),
					),
				),
				'support'          => array(
					'support_text'      => 'Tracking updates will appear here as your order moves through each stage.',
					'support_link_text' => 'Contact Support',
					'support_url'       => '',
				),
			);
		}

		/**
		 * Get merged plugin settings.
		 *
		 * @return array<string, mixed>
		 */
		public static function get_settings() {
			$saved = get_option( WOOTALE_ORDER_TRACKING_OPTION, array() );
			$saved = is_array( $saved ) ? $saved : array();

			return self::array_merge_recursive_distinct( self::get_default_settings(), $saved );
		}

		/**
		 * Sanitize plugin settings.
		 *
		 * @param array<string, mixed> $input Raw option input.
		 * @return array<string, mixed>
		 */
		public function sanitize_settings( $input ) {
			$defaults = self::get_default_settings();
			$input    = is_array( $input ) ? $input : array();
			$output   = $defaults;

			$checkbox_paths = array(
				array( 'general', 'enable_enhanced_ui' ),
				array( 'general', 'show_status_pill' ),
				array( 'general', 'show_invoice_button' ),
				array( 'general', 'show_order_summary' ),
				array( 'general', 'show_shipping_address' ),
				array( 'general', 'show_contact_email' ),
				array( 'general', 'show_contact_phone' ),
				array( 'general', 'show_order_notes' ),
				array( 'general', 'show_support_message' ),
				array( 'general', 'show_support_button' ),
				array( 'info_cards', 'show_order_date' ),
				array( 'info_cards', 'show_current_status' ),
				array( 'info_cards', 'show_payment_method' ),
				array( 'info_cards', 'show_billing_email' ),
			);

			foreach ( $checkbox_paths as $path ) {
				$output[ $path[0] ][ $path[1] ] = ! empty( $input[ $path[0] ][ $path[1] ] );
			}

			foreach ( array_keys( $defaults['steps'] ) as $step_key ) {
				$output['steps'][ $step_key ]['enabled']  = ! empty( $input['steps'][ $step_key ]['enabled'] );
				$output['steps'][ $step_key ]['label']    = isset( $input['steps'][ $step_key ]['label'] ) ? sanitize_text_field( $input['steps'][ $step_key ]['label'] ) : $defaults['steps'][ $step_key ]['label'];
				$output['steps'][ $step_key ]['statuses'] = isset( $input['steps'][ $step_key ]['statuses'] ) ? sanitize_text_field( $input['steps'][ $step_key ]['statuses'] ) : $defaults['steps'][ $step_key ]['statuses'];
			}

			$output['design']['layout_style']  = isset( $input['design']['layout_style'] ) ? sanitize_key( $input['design']['layout_style'] ) : $defaults['design']['layout_style'];
			$output['design']['primary_color'] = isset( $input['design']['primary_color'] ) ? sanitize_hex_color( $input['design']['primary_color'] ) : $defaults['design']['primary_color'];
			$output['design']['success_color'] = isset( $input['design']['success_color'] ) ? sanitize_hex_color( $input['design']['success_color'] ) : $defaults['design']['success_color'];
			$output['design']['border_radius'] = isset( $input['design']['border_radius'] ) ? sanitize_text_field( $input['design']['border_radius'] ) : $defaults['design']['border_radius'];
			$output['design']['card_shadow']   = isset( $input['design']['card_shadow'] ) ? sanitize_key( $input['design']['card_shadow'] ) : $defaults['design']['card_shadow'];
			$output['design']['font_size']     = isset( $input['design']['font_size'] ) ? sanitize_key( $input['design']['font_size'] ) : $defaults['design']['font_size'];

			$output['info_cards']['icon_style'] = isset( $input['info_cards']['icon_style'] ) ? sanitize_key( $input['info_cards']['icon_style'] ) : $defaults['info_cards']['icon_style'];
			$output['info_cards']['cards']      = array();

			$allowed_card_types = array_keys( self::get_info_card_type_options() );
			$input_cards        = isset( $input['info_cards']['cards'] ) && is_array( $input['info_cards']['cards'] ) ? $input['info_cards']['cards'] : $defaults['info_cards']['cards'];

			foreach ( array_values( $input_cards ) as $card_index => $card ) {
				if ( $card_index >= 8 || ! is_array( $card ) ) {
					continue;
				}

				$default_card = isset( $defaults['info_cards']['cards'][ $card_index ] ) ? $defaults['info_cards']['cards'][ $card_index ] : $defaults['info_cards']['cards'][0];
				$type         = isset( $card['type'] ) ? sanitize_key( $card['type'] ) : $default_card['type'];

				if ( ! in_array( $type, $allowed_card_types, true ) ) {
					$type = 'order_date';
				}

				$output['info_cards']['cards'][] = array(
					'enabled'   => ! empty( $card['enabled'] ),
					'type'      => $type,
					'label'     => isset( $card['label'] ) ? sanitize_text_field( $card['label'] ) : self::get_info_card_type_options()[ $type ],
					'image_url' => isset( $card['image_url'] ) ? esc_url_raw( $card['image_url'] ) : '',
				);
			}

			$output['support']['support_text']      = isset( $input['support']['support_text'] ) ? sanitize_textarea_field( $input['support']['support_text'] ) : $defaults['support']['support_text'];
			$output['support']['support_link_text'] = isset( $input['support']['support_link_text'] ) ? sanitize_text_field( $input['support']['support_link_text'] ) : $defaults['support']['support_link_text'];
			$output['support']['support_url']       = isset( $input['support']['support_url'] ) ? esc_url_raw( $input['support']['support_url'] ) : $defaults['support']['support_url'];

			return $output;
		}

		/**
		 * Merge arrays recursively without duplicating numeric keys.
		 *
		 * @param array<string, mixed> $defaults Defaults.
		 * @param array<string, mixed> $settings Settings.
		 * @return array<string, mixed>
		 */
		private static function array_merge_recursive_distinct( $defaults, $settings ) {
			$merged = $defaults;

			foreach ( $settings as $key => $value ) {
				if ( is_array( $value ) && isset( $merged[ $key ] ) && is_array( $merged[ $key ] ) ) {
					$merged[ $key ] = self::array_merge_recursive_distinct( $merged[ $key ], $value );
				} else {
					$merged[ $key ] = $value;
				}
			}

			return $merged;
		}

		/**
		 * Render the builder-style admin page.
		 *
		 * @return void
		 */
		public function render_admin_page() {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$settings = self::get_settings();
			?>
			<div class="wrap wootale-builder">
				<form method="post" action="options.php" class="wootale-builder__form">
					<?php settings_fields( 'wootale_order_tracking_group' ); ?>

					<div class="wootale-builder__header">
						<div>
							<h1><?php esc_html_e( 'WooTale Order Tracking', 'wootale-order-tracking' ); ?></h1>
							<p><?php esc_html_e( 'Design and control your order tracking experience with a live builder-style settings page.', 'wootale-order-tracking' ); ?></p>
						</div>
						<div class="wootale-builder__header-actions">
							<button type="button" class="button button-secondary wootale-builder__preview-btn"><?php esc_html_e( 'Preview', 'wootale-order-tracking' ); ?></button>
							<?php submit_button( esc_html__( 'Save Changes', 'wootale-order-tracking' ), 'primary', 'submit', false ); ?>
						</div>
					</div>

					<div class="wootale-builder__layout">
						<div class="wootale-builder__controls">
							<div class="wootale-builder__tabs" role="tablist" aria-label="<?php esc_attr_e( 'WooTale builder sections', 'wootale-order-tracking' ); ?>">
								<button type="button" class="wootale-builder__tab is-active" data-tab-target="general" role="tab" aria-selected="true"><?php esc_html_e( 'General', 'wootale-order-tracking' ); ?></button>
								<button type="button" class="wootale-builder__tab" data-tab-target="steps" role="tab" aria-selected="false"><?php esc_html_e( 'Progress Steps', 'wootale-order-tracking' ); ?></button>
								<button type="button" class="wootale-builder__tab" data-tab-target="design" role="tab" aria-selected="false"><?php esc_html_e( 'Design Style', 'wootale-order-tracking' ); ?></button>
								<button type="button" class="wootale-builder__tab" data-tab-target="info-cards" role="tab" aria-selected="false"><?php esc_html_e( 'Order Info Cards', 'wootale-order-tracking' ); ?></button>
								<button type="button" class="wootale-builder__tab" data-tab-target="support" role="tab" aria-selected="false"><?php esc_html_e( 'Support CTA', 'wootale-order-tracking' ); ?></button>
							</div>

							<div class="wootale-builder__tab-panels">
								<div class="wootale-builder__tab-panel is-active" data-tab-panel="general" role="tabpanel">
									<?php $this->render_settings_section_general( $settings ); ?>
								</div>
								<div class="wootale-builder__tab-panel" data-tab-panel="steps" role="tabpanel" hidden>
									<?php $this->render_settings_section_steps( $settings ); ?>
								</div>
								<div class="wootale-builder__tab-panel" data-tab-panel="design" role="tabpanel" hidden>
									<?php $this->render_settings_section_design( $settings ); ?>
								</div>
								<div class="wootale-builder__tab-panel" data-tab-panel="info-cards" role="tabpanel" hidden>
									<?php $this->render_settings_section_info_cards( $settings ); ?>
								</div>
								<div class="wootale-builder__tab-panel" data-tab-panel="support" role="tabpanel" hidden>
									<?php $this->render_settings_section_support( $settings ); ?>
								</div>
							</div>
						</div>
						<div class="wootale-builder__preview" id="wootale-live-preview">
							<div class="wootale-builder__preview-head">
								<h2><?php esc_html_e( 'Preview Screen', 'wootale-order-tracking' ); ?></h2>
							</div>
							<?php $this->render_admin_preview( $settings ); ?>
						</div>
					</div>
				</form>
			</div>
			<?php
		}

		/**
		 * Render a reusable card shell.
		 *
		 * @param string $title Section title.
		 * @param string $description Section description.
		 * @param string $content HTML content.
		 * @return void
		 */
		private function render_builder_card( $title, $description, $content ) {
			?>
			<section class="wootale-builder__card">
				<div class="wootale-builder__card-head">
					<h2><?php echo esc_html( $title ); ?></h2>
					<p><?php echo esc_html( $description ); ?></p>
				</div>
				<div class="wootale-builder__card-body">
					<?php echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</section>
			<?php
		}

		/**
		 * Render general settings.
		 *
		 * @param array<string, mixed> $settings Settings array.
		 * @return void
		 */
		private function render_settings_section_general( $settings ) {
			ob_start();
			$this->render_checkbox_field( 'general][enable_enhanced_ui', esc_html__( 'Enable enhanced tracking UI', 'wootale-order-tracking' ), ! empty( $settings['general']['enable_enhanced_ui'] ) );
			$this->render_checkbox_field( 'general][show_status_pill', esc_html__( 'Show status pill button', 'wootale-order-tracking' ), ! empty( $settings['general']['show_status_pill'] ) );
			$this->render_checkbox_field( 'general][show_invoice_button', esc_html__( 'Show download invoice button', 'wootale-order-tracking' ), ! empty( $settings['general']['show_invoice_button'] ) );
			$this->render_checkbox_field( 'general][show_order_summary', esc_html__( 'Show order summary', 'wootale-order-tracking' ), ! empty( $settings['general']['show_order_summary'] ) );
			$this->render_checkbox_field( 'general][show_shipping_address', esc_html__( 'Show shipping address', 'wootale-order-tracking' ), ! empty( $settings['general']['show_shipping_address'] ) );
			$this->render_checkbox_field( 'general][show_contact_email', esc_html__( 'Show contact email under shipping address', 'wootale-order-tracking' ), ! empty( $settings['general']['show_contact_email'] ) );
			$this->render_checkbox_field( 'general][show_contact_phone', esc_html__( 'Show contact phone under shipping address', 'wootale-order-tracking' ), ! empty( $settings['general']['show_contact_phone'] ) );
			$this->render_checkbox_field( 'general][show_order_notes', esc_html__( 'Show order notes', 'wootale-order-tracking' ), ! empty( $settings['general']['show_order_notes'] ) );
			$this->render_checkbox_field( 'general][show_support_message', esc_html__( 'Show support message', 'wootale-order-tracking' ), ! empty( $settings['general']['show_support_message'] ) );
			$this->render_checkbox_field( 'general][show_support_button', esc_html__( 'Show support CTA button', 'wootale-order-tracking' ), ! empty( $settings['general']['show_support_button'] ) );
			$this->render_builder_card( 'General', 'Enable or hide the main tracking interface elements.', (string) ob_get_clean() );
		}

		/**
		 * Render progress step settings.
		 *
		 * @param array<string, mixed> $settings Settings array.
		 * @return void
		 */
		private function render_settings_section_steps( $settings ) {
			ob_start();
			foreach ( $settings['steps'] as $step_key => $step_settings ) {
				?>
				<div class="wootale-builder__step-group">
					<div class="wootale-builder__step-row">
						<?php $this->render_checkbox_field( 'steps][' . $step_key . '][enabled', $step_settings['label'], ! empty( $step_settings['enabled'] ) ); ?>
					</div>
					<?php $this->render_text_field( 'steps][' . $step_key . '][label', esc_html__( 'Step Label', 'wootale-order-tracking' ), $step_settings['label'] ); ?>
					<?php $this->render_text_field( 'steps][' . $step_key . '][statuses', esc_html__( 'Mapped WooCommerce Statuses', 'wootale-order-tracking' ), $step_settings['statuses'], 'pending,on-hold' ); ?>
				</div>
				<?php
			}
			$step_cards = (string) ob_get_clean();
			ob_start();
			?>
			<div class="wootale-builder__step-grid">
				<?php echo $step_cards; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</div>
			<?php
			$this->render_builder_card( 'Progress Steps', 'Enable steps, rename labels, and map statuses for the tracker.', (string) ob_get_clean() );
		}

		/**
		 * Render design settings.
		 *
		 * @param array<string, mixed> $settings Settings array.
		 * @return void
		 */
		private function render_settings_section_design( $settings ) {
			ob_start();
			$this->render_select_field(
				'design][layout_style',
				esc_html__( 'Layout Style', 'wootale-order-tracking' ),
				$settings['design']['layout_style'],
				array(
					'modern-card' => 'Modern Card',
					'minimal'     => 'Minimal',
					'compact'     => 'Compact',
				)
			);
			$this->render_color_field( 'design][primary_color', esc_html__( 'Primary Color', 'wootale-order-tracking' ), $settings['design']['primary_color'] );
			$this->render_color_field( 'design][success_color', esc_html__( 'Success Color', 'wootale-order-tracking' ), $settings['design']['success_color'] );
			$this->render_range_field( 'design][border_radius', esc_html__( 'Border Radius', 'wootale-order-tracking' ), $settings['design']['border_radius'], 0, 32 );
			$this->render_select_field(
				'design][card_shadow',
				esc_html__( 'Card Shadow', 'wootale-order-tracking' ),
				$settings['design']['card_shadow'],
				array(
					'none'   => 'None',
					'soft'   => 'Soft',
					'medium' => 'Medium',
					'strong' => 'Strong',
				)
			);
			$this->render_select_field(
				'design][font_size',
				esc_html__( 'Font Size', 'wootale-order-tracking' ),
				$settings['design']['font_size'],
				array(
					'small'  => 'Small',
					'medium' => 'Medium',
					'large'  => 'Large',
				)
			);
			$this->render_builder_card( 'Design Style', 'Tune the overall visual language of the tracking page.', (string) ob_get_clean() );
		}

		/**
		 * Render info card settings.
		 *
		 * @param array<string, mixed> $settings Settings array.
		 * @return void
		 */
		private function render_settings_section_info_cards( $settings ) {
			ob_start();
			$this->render_select_field(
				'info_cards][icon_style',
				esc_html__( 'Icon Style', 'wootale-order-tracking' ),
				$settings['info_cards']['icon_style'],
				array(
					'solid'   => 'Solid',
					'outline' => 'Outline',
					'none'    => 'None',
				)
			);
			?>
			<div class="wootale-builder__info-card-grid">
				<?php foreach ( $settings['info_cards']['cards'] as $card_index => $card ) : ?>
					<div class="wootale-builder__info-card-control">
						<?php $this->render_checkbox_field( 'info_cards][cards][' . $card_index . '][enabled', esc_html__( 'Enable card', 'wootale-order-tracking' ), ! empty( $card['enabled'] ) ); ?>
						<?php $this->render_select_field( 'info_cards][cards][' . $card_index . '][type', esc_html__( 'Card Content', 'wootale-order-tracking' ), $card['type'], self::get_info_card_type_options() ); ?>
						<?php $this->render_text_field( 'info_cards][cards][' . $card_index . '][label', esc_html__( 'Card Label', 'wootale-order-tracking' ), $card['label'] ); ?>
						<label class="wootale-builder__field">
							<span><?php esc_html_e( 'Icon/Image URL', 'wootale-order-tracking' ); ?></span>
							<div class="wootale-builder__media-field">
								<input type="url" name="<?php echo esc_attr( WOOTALE_ORDER_TRACKING_OPTION . '[info_cards][cards][' . $card_index . '][image_url]' ); ?>" value="<?php echo esc_url( $card['image_url'] ); ?>" placeholder="<?php esc_attr_e( 'https://example.com/icon.svg', 'wootale-order-tracking' ); ?>">
								<button type="button" class="button wootale-builder__media-button"><?php esc_html_e( 'Upload', 'wootale-order-tracking' ); ?></button>
							</div>
						</label>
					</div>
				<?php endforeach; ?>
			</div>
			<?php
			$this->render_builder_card( 'Order Info Cards', 'Control which order detail cards appear and how icons are shown.', (string) ob_get_clean() );
		}

		/**
		 * Render support settings.
		 *
		 * @param array<string, mixed> $settings Settings array.
		 * @return void
		 */
		private function render_settings_section_support( $settings ) {
			ob_start();
			$this->render_textarea_field( 'support][support_text', esc_html__( 'Support Text', 'wootale-order-tracking' ), $settings['support']['support_text'] );
			$this->render_text_field( 'support][support_link_text', esc_html__( 'Support Link Text', 'wootale-order-tracking' ), $settings['support']['support_link_text'] );
			$this->render_text_field( 'support][support_url', esc_html__( 'Support URL', 'wootale-order-tracking' ), $settings['support']['support_url'], 'https://example.com/contact' );
			$this->render_builder_card( 'Support CTA', 'Configure the support/help message shown under the tracker.', (string) ob_get_clean() );
		}

		/**
		 * Render a checkbox field.
		 *
		 * @param string $name Field name suffix.
		 * @param string $label Field label.
		 * @param bool   $checked Whether checked.
		 * @return void
		 */
		private function render_checkbox_field( $name, $label, $checked ) {
			?>
			<label class="wootale-builder__toggle">
				<input type="checkbox" name="<?php echo esc_attr( WOOTALE_ORDER_TRACKING_OPTION . '[' . $name . ']' ); ?>" value="1" <?php checked( $checked ); ?>>
				<span><?php echo esc_html( $label ); ?></span>
			</label>
			<?php
		}

		/**
		 * Render a text field.
		 *
		 * @param string $name Field name suffix.
		 * @param string $label Label.
		 * @param string $value Value.
		 * @param string $placeholder Placeholder.
		 * @return void
		 */
		private function render_text_field( $name, $label, $value, $placeholder = '' ) {
			?>
			<label class="wootale-builder__field">
				<span><?php echo esc_html( $label ); ?></span>
				<input type="text" name="<?php echo esc_attr( WOOTALE_ORDER_TRACKING_OPTION . '[' . $name . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="<?php echo esc_attr( $placeholder ); ?>">
			</label>
			<?php
		}

		/**
		 * Render a textarea field.
		 *
		 * @param string $name Field name suffix.
		 * @param string $label Label.
		 * @param string $value Value.
		 * @return void
		 */
		private function render_textarea_field( $name, $label, $value ) {
			?>
			<label class="wootale-builder__field">
				<span><?php echo esc_html( $label ); ?></span>
				<textarea name="<?php echo esc_attr( WOOTALE_ORDER_TRACKING_OPTION . '[' . $name . ']' ); ?>" rows="3"><?php echo esc_textarea( $value ); ?></textarea>
			</label>
			<?php
		}

		/**
		 * Render a select field.
		 *
		 * @param string               $name Field name suffix.
		 * @param string               $label Label.
		 * @param string               $value Current value.
		 * @param array<string,string> $options Options.
		 * @return void
		 */
		private function render_select_field( $name, $label, $value, $options ) {
			?>
			<label class="wootale-builder__field">
				<span><?php echo esc_html( $label ); ?></span>
				<select name="<?php echo esc_attr( WOOTALE_ORDER_TRACKING_OPTION . '[' . $name . ']' ); ?>">
					<?php foreach ( $options as $option_value => $option_label ) : ?>
						<option value="<?php echo esc_attr( $option_value ); ?>" <?php selected( $value, $option_value ); ?>><?php echo esc_html( $option_label ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<?php
		}

		/**
		 * Render a color field.
		 *
		 * @param string $name Field name suffix.
		 * @param string $label Label.
		 * @param string $value Value.
		 * @return void
		 */
		private function render_color_field( $name, $label, $value ) {
			?>
			<label class="wootale-builder__field wootale-builder__field--inline">
				<span><?php echo esc_html( $label ); ?></span>
				<input type="color" name="<?php echo esc_attr( WOOTALE_ORDER_TRACKING_OPTION . '[' . $name . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>">
			</label>
			<?php
		}

		/**
		 * Render a range field.
		 *
		 * @param string $name Field name suffix.
		 * @param string $label Label.
		 * @param string $value Value.
		 * @param int    $min Minimum.
		 * @param int    $max Maximum.
		 * @return void
		 */
		private function render_range_field( $name, $label, $value, $min, $max ) {
			?>
			<label class="wootale-builder__field">
				<span><?php echo esc_html( $label ); ?></span>
				<div class="wootale-builder__range">
					<input type="range" name="<?php echo esc_attr( WOOTALE_ORDER_TRACKING_OPTION . '[' . $name . ']' ); ?>" min="<?php echo esc_attr( (string) $min ); ?>" max="<?php echo esc_attr( (string) $max ); ?>" value="<?php echo esc_attr( $value ); ?>">
					<output><?php echo esc_html( $value ); ?>px</output>
				</div>
			</label>
			<?php
		}

		/**
		 * Get available info card content types.
		 *
		 * @return array<string, string>
		 */
		private static function get_info_card_type_options() {
			return array(
				'order_date'     => esc_html__( 'Order Date', 'wootale-order-tracking' ),
				'current_status' => esc_html__( 'Current Status', 'wootale-order-tracking' ),
				'payment_method' => esc_html__( 'Payment Method', 'wootale-order-tracking' ),
				'billing_email'  => esc_html__( 'Billing Email', 'wootale-order-tracking' ),
			);
		}

		/**
		 * Render the admin live preview.
		 *
		 * @param array<string, mixed> $settings Settings array.
		 * @return void
		 */
		private function render_admin_preview( $settings ) {
			$preview_steps = array();

			foreach ( $settings['steps'] as $step_key => $step ) {
				if ( ! empty( $step['enabled'] ) ) {
					$preview_steps[ $step_key ] = $step['label'];
				}
			}

			if ( empty( $preview_steps ) ) {
				$preview_steps = array(
					'pending'    => 'Order Placed',
					'processing' => 'Processing',
					'packed'     => 'Packed',
					'shipped'    => 'Shipped',
				);
			}

			$preview_card_values = array(
				'order_date'     => array( 'label' => esc_html__( 'Order Date', 'wootale-order-tracking' ), 'value' => esc_html__( 'June 26, 2026', 'wootale-order-tracking' ) ),
				'current_status' => array( 'label' => esc_html__( 'Current Status', 'wootale-order-tracking' ), 'value' => $preview_steps['processing'] ?? 'Processing' ),
				'payment_method' => array( 'label' => esc_html__( 'Payment Method', 'wootale-order-tracking' ), 'value' => esc_html__( 'Cash on delivery', 'wootale-order-tracking' ) ),
				'billing_email'  => array( 'label' => esc_html__( 'Billing Email', 'wootale-order-tracking' ), 'value' => 'customer@example.com' ),
			);

			$enabled_preview_cards = array_filter(
				$settings['info_cards']['cards'],
				static function ( $card ) {
					return ! empty( $card['enabled'] );
				}
			);
			$preview_card_count = max( 1, min( 4, count( $enabled_preview_cards ) ) );
			?>
			<div class="wootale-builder-preview" data-layout-style="<?php echo esc_attr( $settings['design']['layout_style'] ); ?>" data-font-size="<?php echo esc_attr( $settings['design']['font_size'] ); ?>" data-card-shadow="<?php echo esc_attr( $settings['design']['card_shadow'] ); ?>" data-icon-style="<?php echo esc_attr( $settings['info_cards']['icon_style'] ); ?>" style="--preview-primary: <?php echo esc_attr( $settings['design']['primary_color'] ); ?>; --preview-success: <?php echo esc_attr( $settings['design']['success_color'] ); ?>; --preview-radius: <?php echo esc_attr( $settings['design']['border_radius'] ); ?>px;">
				<div class="wootale-builder-preview__header">
					<div>
						<h3><?php esc_html_e( 'Order #103', 'wootale-order-tracking' ); ?></h3>
						<p><?php esc_html_e( 'Modern tracker preview', 'wootale-order-tracking' ); ?></p>
					</div>
					<div class="wootale-builder-preview__actions">
						<span class="wootale-builder-preview__pill is-success" data-preview-block="status-pill"><?php echo esc_html( $preview_steps['processing'] ?? 'Processing' ); ?></span>
						<span class="wootale-builder-preview__pill" data-preview-block="invoice-button"><?php esc_html_e( 'Download Invoice', 'wootale-order-tracking' ); ?></span>
					</div>
				</div>
				<div class="wootale-builder-preview__cards" data-preview-block="info-cards" style="--preview-info-columns: <?php echo esc_attr( (string) $preview_card_count ); ?>;">
					<?php foreach ( $settings['info_cards']['cards'] as $card_index => $card ) : ?>
						<?php
						$card_type  = isset( $preview_card_values[ $card['type'] ] ) ? $card['type'] : 'order_date';
						$card_label = ! empty( $card['label'] ) ? $card['label'] : $preview_card_values[ $card_type ]['label'];
						?>
						<div class="wootale-builder-preview__mini-card" data-preview-card-index="<?php echo esc_attr( (string) $card_index ); ?>" data-preview-card-type="<?php echo esc_attr( $card_type ); ?>"<?php echo empty( $card['enabled'] ) ? ' hidden' : ''; ?>>
							<?php if ( ! empty( $card['image_url'] ) ) : ?>
								<img class="wootale-builder-preview__mini-card-image" src="<?php echo esc_url( $card['image_url'] ); ?>" alt="">
							<?php endif; ?>
							<strong><?php echo esc_html( $card_label ); ?></strong>
							<span><?php echo esc_html( $preview_card_values[ $card_type ]['value'] ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
				<div class="wootale-builder-preview__progress">
					<?php $preview_index = 0; ?>
					<?php foreach ( $preview_steps as $step_label ) : ?>
						<div class="wootale-builder-preview__step <?php echo 1 === $preview_index ? 'is-current' : ( $preview_index < 1 ? 'is-complete' : '' ); ?>">
							<span class="wootale-builder-preview__step-dot"></span>
							<span><?php echo esc_html( $step_label ); ?></span>
						</div>
						<?php ++$preview_index; ?>
					<?php endforeach; ?>
				</div>
				<div class="wootale-builder-preview__content">
					<div class="wootale-builder-preview__panel" data-preview-block="order-summary">
						<h4><?php esc_html_e( 'Order Summary', 'wootale-order-tracking' ); ?></h4>
						<p><?php esc_html_e( '1 item', 'wootale-order-tracking' ); ?></p>
						<strong>10.00</strong>
					</div>
					<div class="wootale-builder-preview__panel" data-preview-block="shipping-address">
						<h4><?php esc_html_e( 'Shipping Address', 'wootale-order-tracking' ); ?></h4>
						<p><?php esc_html_e( '378 Rocky New Extension', 'wootale-order-tracking' ); ?></p>
						<p><?php esc_html_e( 'Bandarban', 'wootale-order-tracking' ); ?></p>
						<div class="wootale-builder-preview__contact" data-preview-block="contact-details">
							<span data-preview-contact="email"><?php esc_html_e( 'Email: customer@example.com', 'wootale-order-tracking' ); ?></span>
							<span data-preview-contact="phone"><?php esc_html_e( 'Phone Number: +880 1712 345678', 'wootale-order-tracking' ); ?></span>
						</div>
					</div>
				</div>
				<div class="wootale-builder-preview__panel" data-preview-block="order-notes">
					<h4><?php esc_html_e( 'Order Notes', 'wootale-order-tracking' ); ?></h4>
					<p><?php esc_html_e( 'Leave at the front desk if no one answers the door.', 'wootale-order-tracking' ); ?></p>
				</div>
				<div class="wootale-builder-preview__support-cta" data-preview-block="support-message">
					<div class="wootale-builder-preview__support-icon" aria-hidden="true"><?php echo self::get_icon_svg( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<div class="wootale-builder-preview__support-copy">
						<h4><?php esc_html_e( 'Need help?', 'wootale-order-tracking' ); ?></h4>
						<span class="wootale-builder-preview__support-text"><?php echo esc_html( $settings['support']['support_text'] ); ?></span>
					</div>
					<span class="wootale-builder-preview__support-link" data-preview-block="support-button"><?php echo esc_html( $settings['support']['support_link_text'] ); ?></span>
				</div>
			</div>
			<?php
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
			$settings = self::get_settings();

			if ( ! self::is_woocommerce_active() || ! $this->should_load_assets() || empty( $settings['general']['enable_enhanced_ui'] ) ) {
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

			$settings = self::get_settings();

			if ( empty( $settings['general']['enable_enhanced_ui'] ) ) {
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
			$settings = self::get_settings();
			$steps    = array();

			foreach ( $settings['steps'] as $step_key => $step_settings ) {
				if ( ! empty( $step_settings['enabled'] ) ) {
					$steps[ $step_key ] = $step_settings['label'];
				}
			}

			if ( empty( $steps ) ) {
				$steps = array(
					'pending'          => esc_html__( 'Order Placed', 'wootale-order-tracking' ),
					'processing'       => esc_html__( 'Processing', 'wootale-order-tracking' ),
					'packed'           => esc_html__( 'Packed', 'wootale-order-tracking' ),
					'shipped'          => esc_html__( 'Shipped', 'wootale-order-tracking' ),
					'out-for-delivery' => esc_html__( 'Out for Delivery', 'wootale-order-tracking' ),
					'completed'        => esc_html__( 'Delivered', 'wootale-order-tracking' ),
				);
			}

			return apply_filters( 'wootale_order_tracking_steps', $steps, $order );
		}

		/**
		 * Get the normalized step key for an order status.
		 *
		 * @param string $status Raw WooCommerce order status.
		 * @return string
		 */
		public static function normalize_status_to_step( $status ) {
			$settings = self::get_settings();
			$map      = array();

			foreach ( $settings['steps'] as $step_key => $step_settings ) {
				$statuses = array_filter( array_map( 'trim', explode( ',', $step_settings['statuses'] ) ) );

				foreach ( $statuses as $mapped_status ) {
					$map[ $mapped_status ] = $step_key;
				}
			}

			if ( empty( $map ) ) {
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
			}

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

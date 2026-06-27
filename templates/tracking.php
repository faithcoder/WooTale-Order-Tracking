<?php
/**
 * Order tracking template override.
 *
 * @package WooTaleOrderTracking
 */

defined( 'ABSPATH' ) || exit;

if ( ! isset( $order ) || ! $order instanceof WC_Order ) {
	return;
}

$status             = $order->get_status();
$status_name        = wc_get_order_status_name( $status );
$status_subtitle    = WooTale_Order_Tracking::get_status_subtitle( $order );
$steps              = WooTale_Order_Tracking::get_tracking_steps( $order );
$step_timestamps    = WooTale_Order_Tracking::get_step_timestamps( $order );
$current_index      = WooTale_Order_Tracking::get_current_step_index( $order );
$alert_message      = WooTale_Order_Tracking::get_status_alert_message( $order );
$state_class        = WooTale_Order_Tracking::get_status_state_class( $order );
$payment_method     = $order->get_payment_method_title();
$billing_email      = $order->get_billing_email();
$billing_phone      = $order->get_billing_phone();
$shipping_address   = $order->get_formatted_shipping_address();
$items              = $order->get_items();
$items_count        = $order->get_item_count();
$plugin_settings    = WooTale_Order_Tracking::get_settings();
$tracking_id        = WooTale_Order_Tracking::get_tracking_id( $order );
$download_url       = WooTale_Order_Tracking::get_invoice_download_url( $order );
$customer_note      = $order->get_customer_note();
$created_date       = $order->get_date_created();
$created_label      = $created_date ? wc_format_datetime( $created_date ) : '';
$created_date_short = $created_date ? wp_date( get_option( 'date_format' ), $created_date->getTimestamp() ) : '';
$created_time_short = $created_date ? wp_date( get_option( 'time_format' ), $created_date->getTimestamp() ) : '';
$header_classes     = array( 'wootale-order-tracking' );
$layout_style       = ! empty( $plugin_settings['design']['layout_style'] ) ? sanitize_html_class( $plugin_settings['design']['layout_style'] ) : 'modern-card';
$font_size          = ! empty( $plugin_settings['design']['font_size'] ) ? sanitize_html_class( $plugin_settings['design']['font_size'] ) : 'medium';
$icon_style         = ! empty( $plugin_settings['info_cards']['icon_style'] ) ? sanitize_html_class( $plugin_settings['info_cards']['icon_style'] ) : 'outline';
$primary_color      = ! empty( $plugin_settings['design']['primary_color'] ) ? $plugin_settings['design']['primary_color'] : '#2f6df6';
$success_color      = ! empty( $plugin_settings['design']['success_color'] ) ? $plugin_settings['design']['success_color'] : '#16b364';
$border_radius      = isset( $plugin_settings['design']['border_radius'] ) ? absint( $plugin_settings['design']['border_radius'] ) : 18;
$card_shadow        = ! empty( $plugin_settings['design']['card_shadow'] ) ? sanitize_html_class( $plugin_settings['design']['card_shadow'] ) : 'medium';
$support_url        = ! empty( $plugin_settings['support']['support_url'] ) ? $plugin_settings['support']['support_url'] : '';
$support_link_text  = ! empty( $plugin_settings['support']['support_link_text'] ) ? $plugin_settings['support']['support_link_text'] : '';
$show_contact_email = ! empty( $plugin_settings['general']['show_contact_email'] );
$show_contact_phone = ! empty( $plugin_settings['general']['show_contact_phone'] );
$shipping_lines     = array_filter(
	array_map(
		'trim',
		explode( '<br/>', str_replace( array( '<br />', '<br>' ), '<br/>', (string) $shipping_address ) )
	)
);

if ( ! empty( $state_class ) ) {
	$header_classes[] = $state_class;
}
?>
<section class="<?php echo esc_attr( implode( ' ', $header_classes ) ); ?> is-layout-<?php echo esc_attr( $layout_style ); ?> is-font-<?php echo esc_attr( $font_size ); ?> is-shadow-<?php echo esc_attr( $card_shadow ); ?>" data-current-status="<?php echo esc_attr( $status ); ?>" data-icon-style="<?php echo esc_attr( $icon_style ); ?>" style="--wootale-blue: <?php echo esc_attr( $primary_color ); ?>; --wootale-green: <?php echo esc_attr( $success_color ); ?>; --wootale-radius: <?php echo esc_attr( (string) $border_radius ); ?>px;">
	<div class="wootale-order-tracking__shell">
		<div class="wootale-order-tracking__body">
			<div class="wootale-order-tracking__hero">
				<div>
					<h1 class="wootale-order-tracking__title">
						<?php
						printf(
							/* translators: %s: order number */
							esc_html__( 'Order #%s', 'wootale-order-tracking' ),
							esc_html( $order->get_order_number() )
						);
						?>
					</h1>
					<?php if ( $created_label ) : ?>
						<p class="wootale-order-tracking__placed-on">
							<?php
							printf(
								/* translators: %s: order creation date */
								esc_html__( 'Placed on %s', 'wootale-order-tracking' ),
								esc_html( $created_label )
							);
							?>
						</p>
					<?php endif; ?>
				</div>

				<div class="wootale-order-tracking__hero-actions">
					<div class="wootale-order-tracking__status-pill">
						<span class="wootale-order-tracking__status-pill-icon" aria-hidden="true"><?php echo WooTale_Order_Tracking::get_icon_svg( 'check' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span><?php echo esc_html( $status_name ); ?></span>
					</div>
					<a class="wootale-order-tracking__button" href="<?php echo esc_url( $download_url ); ?>">
						<span aria-hidden="true"><?php echo WooTale_Order_Tracking::get_icon_svg( 'download' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<span><?php esc_html_e( 'Download Invoice', 'wootale-order-tracking' ); ?></span>
					</a>
				</div>
			</div>

			<?php if ( ! empty( $plugin_settings['info_cards']['show_order_date'] ) || ! empty( $plugin_settings['info_cards']['show_current_status'] ) || ! empty( $plugin_settings['info_cards']['show_payment_method'] ) || ! empty( $plugin_settings['info_cards']['show_billing_email'] ) ) : ?>
			<div class="wootale-order-tracking__info-grid">
				<?php if ( ! empty( $plugin_settings['info_cards']['show_order_date'] ) ) : ?>
					<div class="wootale-order-tracking__info-card">
						<span class="wootale-order-tracking__icon-badge is-blue" aria-hidden="true"><?php echo WooTale_Order_Tracking::get_icon_svg( 'calendar' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<div class="wootale-order-tracking__info-copy">
							<span class="wootale-order-tracking__info-label"><?php esc_html_e( 'Order Date', 'wootale-order-tracking' ); ?></span>
							<strong><?php echo esc_html( $created_date_short ? $created_date_short : __( 'N/A', 'wootale-order-tracking' ) ); ?></strong>
							<?php if ( $created_time_short ) : ?>
								<span><?php echo esc_html( $created_time_short ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $plugin_settings['info_cards']['show_current_status'] ) ) : ?>
					<div class="wootale-order-tracking__info-card">
						<span class="wootale-order-tracking__icon-badge is-violet" aria-hidden="true"><?php echo WooTale_Order_Tracking::get_icon_svg( 'tag' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<div class="wootale-order-tracking__info-copy">
							<span class="wootale-order-tracking__info-label"><?php esc_html_e( 'Current Status', 'wootale-order-tracking' ); ?></span>
							<strong><?php echo esc_html( $status_name ); ?></strong>
							<?php if ( $status_subtitle ) : ?>
								<span class="wootale-order-tracking__info-accent"><?php echo esc_html( $status_subtitle ); ?></span>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $plugin_settings['info_cards']['show_payment_method'] ) ) : ?>
					<div class="wootale-order-tracking__info-card">
						<span class="wootale-order-tracking__icon-badge is-amber" aria-hidden="true"><?php echo WooTale_Order_Tracking::get_icon_svg( 'card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<div class="wootale-order-tracking__info-copy">
							<span class="wootale-order-tracking__info-label"><?php esc_html_e( 'Payment Method', 'wootale-order-tracking' ); ?></span>
							<strong><?php echo esc_html( $payment_method ? $payment_method : __( 'N/A', 'wootale-order-tracking' ) ); ?></strong>
						</div>
					</div>
				<?php endif; ?>
				<?php if ( ! empty( $plugin_settings['info_cards']['show_billing_email'] ) ) : ?>
					<div class="wootale-order-tracking__info-card">
						<span class="wootale-order-tracking__icon-badge is-sky" aria-hidden="true"><?php echo WooTale_Order_Tracking::get_icon_svg( 'mail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<div class="wootale-order-tracking__info-copy">
							<span class="wootale-order-tracking__info-label"><?php esc_html_e( 'Billing Email', 'wootale-order-tracking' ); ?></span>
							<strong><?php echo esc_html( $billing_email ? $billing_email : __( 'N/A', 'wootale-order-tracking' ) ); ?></strong>
						</div>
					</div>
				<?php endif; ?>
			</div>
			<?php endif; ?>

			<section class="wootale-order-tracking__panel">
				<div class="wootale-order-tracking__panel-head">
					<h3><?php esc_html_e( 'Order Progress', 'wootale-order-tracking' ); ?></h3>
					<p>
						<?php esc_html_e( 'Tracking ID:', 'wootale-order-tracking' ); ?>
						<strong><?php echo esc_html( $tracking_id ); ?></strong>
					</p>
				</div>

				<div class="wootale-order-tracking__tracker-wrap">
					<ol class="wootale-order-tracking__tracker" aria-label="<?php esc_attr_e( 'Order progress', 'wootale-order-tracking' ); ?>">
						<?php
						$step_position = 0;
						foreach ( $steps as $step_key => $step_label ) :
							$item_classes = array( 'wootale-order-tracking__step' );

							if ( $step_position < $current_index ) {
								$item_classes[] = 'is-complete';
							} elseif ( $step_position === $current_index ) {
								$item_classes[] = 'is-current';
							} else {
								$item_classes[] = 'is-upcoming';
							}
							?>
							<li class="<?php echo esc_attr( implode( ' ', $item_classes ) ); ?>">
								<span class="wootale-order-tracking__step-marker" aria-hidden="true">
									<span class="wootale-order-tracking__step-check"></span>
								</span>
								<span class="wootale-order-tracking__step-content">
									<span class="wootale-order-tracking__step-label"><?php echo esc_html( $step_label ); ?></span>
									<span class="wootale-order-tracking__step-time"><?php echo esc_html( $step_timestamps[ $step_key ] ); ?></span>
								</span>
							</li>
							<?php
							++$step_position;
						endforeach;
						?>
					</ol>
				</div>
			</section>

			<div class="wootale-order-tracking__details-grid">
				<?php if ( ! empty( $plugin_settings['general']['show_order_summary'] ) ) : ?>
				<section class="wootale-order-tracking__panel">
					<div class="wootale-order-tracking__panel-head">
						<h3><?php esc_html_e( 'Order Items', 'wootale-order-tracking' ); ?></h3>
						<span class="wootale-order-tracking__count-pill">
							<?php
							printf(
								/* translators: %d: item count */
								esc_html( _n( '%d Item', '%d Items', $items_count, 'wootale-order-tracking' ) ),
								(int) $items_count
							);
							?>
						</span>
					</div>

					<div class="wootale-order-tracking__items-list">
						<?php foreach ( $items as $item ) : ?>
							<?php
							$product       = $item->get_product();
							$product_name  = $item->get_name();
							$product_image = $product ? $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'wootale-order-tracking__product-image' ) ) : wc_placeholder_img( 'woocommerce_thumbnail' );
							$item_meta     = wc_display_item_meta( $item, array( 'echo' => false, 'separator' => '' ) );
							?>
							<article class="wootale-order-tracking__line-item">
								<div class="wootale-order-tracking__line-item-main">
									<div class="wootale-order-tracking__product-thumb"><?php echo wp_kses_post( $product_image ); ?></div>
									<div class="wootale-order-tracking__product-copy">
										<h4><?php echo esc_html( $product_name ); ?></h4>
										<?php if ( ! empty( $item_meta ) ) : ?>
											<div class="wootale-order-tracking__product-meta"><?php echo wp_kses_post( $item_meta ); ?></div>
										<?php endif; ?>
									</div>
								</div>
								<div class="wootale-order-tracking__line-item-side">
									<span class="wootale-order-tracking__item-qty">
										<?php
										printf(
											/* translators: %d: item quantity */
											esc_html__( 'Qty: %d', 'wootale-order-tracking' ),
											(int) $item->get_quantity()
										);
										?>
									</span>
									<strong class="wootale-order-tracking__line-total"><?php echo wp_kses_post( $order->get_formatted_line_subtotal( $item ) ); ?></strong>
								</div>
							</article>
						<?php endforeach; ?>
					</div>

					<div class="wootale-order-tracking__totals">
						<div class="wootale-order-tracking__total-row">
							<span><?php esc_html_e( 'Subtotal', 'wootale-order-tracking' ); ?></span>
							<strong><?php echo wp_kses_post( $order->get_subtotal_to_display() ); ?></strong>
						</div>
						<div class="wootale-order-tracking__total-row">
							<span><?php esc_html_e( 'Shipping', 'wootale-order-tracking' ); ?></span>
							<strong><?php echo wp_kses_post( wc_price( (float) $order->get_shipping_total(), array( 'currency' => $order->get_currency() ) ) ); ?></strong>
						</div>
						<div class="wootale-order-tracking__total-row is-grand">
							<span><?php esc_html_e( 'Total Amount', 'wootale-order-tracking' ); ?></span>
							<strong><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></strong>
						</div>
					</div>
				</section>
				<?php endif; ?>

				<?php if ( ! empty( $plugin_settings['general']['show_shipping_address'] ) ) : ?>
				<section class="wootale-order-tracking__panel">
					<div class="wootale-order-tracking__panel-head">
						<h3><?php esc_html_e( 'Shipping Address', 'wootale-order-tracking' ); ?></h3>
					</div>

					<div class="wootale-order-tracking__address-card">
						<span class="wootale-order-tracking__icon-badge is-blue-soft" aria-hidden="true"><?php echo WooTale_Order_Tracking::get_icon_svg( 'pin' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						<div class="wootale-order-tracking__address-copy">
							<?php if ( ! empty( $shipping_lines ) ) : ?>
								<?php foreach ( $shipping_lines as $shipping_line ) : ?>
									<p><?php echo esc_html( wp_strip_all_tags( $shipping_line ) ); ?></p>
								<?php endforeach; ?>
							<?php else : ?>
								<p><?php esc_html_e( 'N/A', 'wootale-order-tracking' ); ?></p>
								<p><?php esc_html_e( 'Shipping address is not available for this order.', 'wootale-order-tracking' ); ?></p>
							<?php endif; ?>
						</div>
					</div>

					<?php if ( ( $show_contact_email && ! empty( $billing_email ) ) || ( $show_contact_phone && ! empty( $billing_phone ) ) ) : ?>
						<div class="wootale-order-tracking__contact-block">
							<span class="wootale-order-tracking__icon-badge is-sky" aria-hidden="true"><?php echo WooTale_Order_Tracking::get_icon_svg( 'phone' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
							<div class="wootale-order-tracking__contact-copy">
								
								<?php if ( $show_contact_email && ! empty( $billing_email ) ) : ?>
									<p><strong><?php esc_html_e( 'Email:', 'wootale-order-tracking' ); ?></strong> <?php echo esc_html( $billing_email ); ?></p>
								<?php endif; ?>
								<?php if ( $show_contact_phone && ! empty( $billing_phone ) ) : ?>
									<p><strong><?php esc_html_e( 'Phone Number:', 'wootale-order-tracking' ); ?></strong> <?php echo esc_html( $billing_phone ); ?></p>
								<?php endif; ?>
							</div>
						</div>
					<?php endif; ?>
				</section>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $plugin_settings['general']['show_order_notes'] ) && ! empty( $customer_note ) ) : ?>
			<section class="wootale-order-tracking__panel wootale-order-tracking__note-panel">
				<div class="wootale-order-tracking__panel-head">
					<h3><?php esc_html_e( 'Order Notes', 'wootale-order-tracking' ); ?></h3>
				</div>
				<p class="wootale-order-tracking__note-copy"><?php echo esc_html( $customer_note ); ?></p>
			</section>
			<?php endif; ?>

			<?php if ( ! empty( $plugin_settings['general']['show_support_message'] ) ) : ?>
			<div class="wootale-order-tracking__support-cta">
				<span class="wootale-order-tracking__support-cta-icon" aria-hidden="true"><?php echo WooTale_Order_Tracking::get_icon_svg( 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
				<div class="wootale-order-tracking__support-cta-copy">
					<h3><?php esc_html_e( 'Need help?', 'wootale-order-tracking' ); ?></h3>
					<p><?php echo esc_html( $alert_message ? $alert_message : $plugin_settings['support']['support_text'] ); ?></p>
				</div>
				<?php if ( ! empty( $support_url ) && ! empty( $support_link_text ) && empty( $alert_message ) ) : ?>
					<a class="wootale-order-tracking__support-cta-link" href="<?php echo esc_url( $support_url ); ?>"><?php echo esc_html( $support_link_text ); ?></a>
				<?php elseif ( ! empty( $support_link_text ) && empty( $alert_message ) ) : ?>
					<span class="wootale-order-tracking__support-cta-link" role="presentation"><?php echo esc_html( $support_link_text ); ?></span>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
	</div>
</section>

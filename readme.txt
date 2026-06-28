=== WooTale Order Tracking ===
Contributors: arifcse
Tags: woocommerce, order tracking, shipment tracking, order status, ecommerce
Requires at least: 6.4
Tested up to: 6.4
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Requires Plugins: woocommerce

Upgrade the default WooCommerce order tracking shortcode with a modern tracking layout, custom fulfillment steps, configurable info cards, and downloadable order invoices.

== Description ==

WooTale Order Tracking enhances the standard WooCommerce order tracking experience without replacing the existing shortcode workflow.

The plugin overrides the WooCommerce `order/tracking.php` template when enabled and adds:

* A modern tracking interface for the `[woocommerce_order_tracking]` shortcode
* Custom WooCommerce statuses for Packed, Shipped, and Out for Delivery
* A configurable step tracker with timestamp history
* Order summary, shipping details, support CTA, and info cards
* A builder-style admin screen for labels, colors, layout, and visibility settings
* Downloadable PDF invoices from the tracking screen

WooCommerce must be installed and active.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`, or install it through the WordPress Plugins screen.
2. Activate WooCommerce.
3. Activate WooTale Order Tracking.
4. Go to `WooTale Order Tracking` in the WordPress admin menu.
5. Configure the tracker layout, steps, cards, and support settings.
6. Add the WooCommerce shortcode `[woocommerce_order_tracking]` to a page if you do not already have an order tracking page.

== Frequently Asked Questions ==

= Does this replace WooCommerce order tracking completely? =

No. It enhances the existing WooCommerce tracking shortcode and template output when the enhanced UI option is enabled.

= Does it require WooCommerce? =

Yes. The plugin depends on WooCommerce for order data, statuses, and the tracking shortcode.

= Can I disable parts of the tracking layout? =

Yes. You can toggle the status pill, invoice button, order summary, shipping address, order notes, support message, and individual info cards from the settings page.

= Can I customize the tracking steps? =

Yes. You can rename steps, enable or disable them, and map WooCommerce statuses to each step.

= How do customers access tracking? =

Customers use the standard WooCommerce tracking flow through the `[woocommerce_order_tracking]` shortcode page.

== Screenshots ==

1. Modern front-end order tracking layout
2. Builder-style settings screen
3. Configurable progress steps and info cards
4. Invoice download button on the tracking page

== Changelog ==

= 1.0.0 =

* Initial release
* Modern WooCommerce tracking interface
* Custom statuses for Packed, Shipped, and Out for Delivery
* Builder-style admin settings screen
* PDF invoice download support


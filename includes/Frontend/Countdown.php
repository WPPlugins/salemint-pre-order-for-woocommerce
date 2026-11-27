<?php
/**
 * Countdown timer shortcode for pre-order availability (spec 14).
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Countdown
 */
class Countdown {

	/**
	 * The shortcode tag.
	 *
	 * @since 1.0.0
	 */
	const SHORTCODE = 'salemint_preorder_countdown';

	/**
	 * Countdown constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_shortcode( self::SHORTCODE, array( $this, 'render' ) );
	}

	/**
	 * Render the countdown shortcode.
	 *
	 * Resolves the target product from the `product_id` attribute, or from
	 * the current product in context when placed on a product page without
	 * one. Only fixed-date pre-order products with the countdown enabled
	 * (spec 03/14) render anything; everything else renders an empty string,
	 * with an admin-only `WP_DEBUG` notice for the specific case of an
	 * invalid/nonexistent product ID (spec 14 §5).
	 *
	 * @param array $atts Shortcode attributes.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function render( $atts ) {
		$atts = shortcode_atts( array( 'product_id' => 0 ), (array) $atts, self::SHORTCODE );

		$product = $this->resolve_product( $atts['product_id'] );

		if ( ! $product instanceof \WC_Product ) {
			return $this->debug_notice();
		}

		if ( ! Helper::is_countdown_eligible( $product ) ) {
			return '';
		}

		$date = Helper::get_available_date( $product );

		wp_enqueue_script( 'salemint-preorder-countdown' );

		$html = $this->build_markup(
			$date->getTimestamp() * 1000,
			time() * 1000,
			Helper::get_availability_message( $product ),
			__( 'Available now', 'salemint-pre-order-for-woocommerce' )
		);

		/**
		 * Filters the rendered countdown markup - the extension point for
		 * page builders (e.g. Elementor) or themes that need custom markup
		 * around the countdown (spec 14, mirrors the availability message
		 * filter in Frontend\Availability).
		 *
		 * @param string      $html    Rendered countdown HTML.
		 * @param \WC_Product $product Product object.
		 *
		 * @since 1.0.0
		 */
		$html = apply_filters( 'salemint_preorder_countdown_html', $html, $product );

		// Escape the filtered markup on return: a third-party filter may have
		// replaced it, and WordPress outputs shortcode return values as-is.
		// wp_kses_post() keeps the countdown's div/span, data-* and aria-live
		// attributes and the inline display:none style.
		return wp_kses_post( $html );
	}

	/**
	 * Build the countdown container markup. A JS-driven timer takes over the
	 * live display client-side (initCountdown() in countdown.js); the
	 * `__fallback` span is what stays visible if JS never runs (spec 14 §6).
	 *
	 * @param int    $target_ms          Target availability timestamp in JS milliseconds.
	 * @param int    $server_ms          Server "now" timestamp in JS milliseconds, so the client anchors to server time instead of a potentially skewed local clock (spec 14 §5).
	 * @param string $fallback_text      Static "Available on <date>" text shown when JS is unavailable.
	 * @param string $available_now_text Text shown once the countdown reaches zero.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	protected function build_markup( $target_ms, $server_ms, $fallback_text, $available_now_text ) {
		return sprintf(
			'<div class="salemint-preorder-countdown" data-target="%1$d" data-server-time="%2$d" data-available-now-text="%3$s">'
				. '<span class="salemint-preorder-countdown__fallback">%4$s</span>'
				. '<span class="salemint-preorder-countdown__timer" style="display:none" aria-live="polite">'
					. '<span class="salemint-preorder-countdown__days">0</span>d '
					. '<span class="salemint-preorder-countdown__hours">00</span>h '
					. '<span class="salemint-preorder-countdown__minutes">00</span>m '
					. '<span class="salemint-preorder-countdown__seconds">00</span>s'
				. '</span>'
				. '</div>',
			$target_ms,
			$server_ms,
			esc_attr( $available_now_text ),
			esc_html( $fallback_text )
		);
	}

	/**
	 * Resolve the product a countdown shortcode instance targets: the
	 * `product_id` attribute when supplied, otherwise the current product
	 * in context (e.g. the product page's global $product).
	 *
	 * @param int|string $product_id Raw `product_id` shortcode attribute.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Product|null
	 */
	protected function resolve_product( $product_id ) {
		$product_id = absint( $product_id );

		if ( $product_id ) {
			$product = wc_get_product( $product_id );

			return $product instanceof \WC_Product ? $product : null;
		}

		global $product;

		return $product instanceof \WC_Product ? $product : null;
	}

	/**
	 * Build the admin-only debug notice shown in place of a broken
	 * countdown when no product could be resolved, so customers never see a
	 * PHP notice or empty broken markup (spec 14 §5).
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	protected function debug_notice() {
		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG || ! current_user_can( 'manage_woocommerce' ) ) {
			return '';
		}

		return '<p class="salemint-preorder-countdown-debug">' . esc_html__( 'SaleMint Pre-Order: countdown shortcode could not resolve a product. Only visible to store managers when WP_DEBUG is on.', 'salemint-pre-order-for-woocommerce' ) . '</p>';
	}
}

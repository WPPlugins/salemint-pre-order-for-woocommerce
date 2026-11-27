<?php
/**
 * Storefront availability/release-date message handler.
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Availability
 */
class Availability {

	/**
	 * Availability constructor.
	 *
	 * Hooked at priority 25 on `woocommerce_single_product_summary` so the
	 * message renders after the short description (20) and before the Add
	 * to Cart form (30).
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_availability_message' ), 25 );
	}

	/**
	 * Output the availability message for products in pre-order mode.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_availability_message() {
		global $product;

		if ( ! $product instanceof \WC_Product || ! Helper::is_pre_order_enabled( $product ) ) {
			return;
		}

		$message = Helper::get_availability_message( $product );
		$html    = '<p class="salemint-pre-order-availability">' . esc_html( $message ) . '</p>';

		/**
		 * Filters the availability message markup - the extension point for
		 * page builders (e.g. Elementor) or themes that need to render the
		 * message outside the normal `woocommerce_single_product_summary`
		 * hook flow (spec 08 §5, Elementor-built product pages).
		 *
		 * @param string      $html    Rendered message HTML.
		 * @param string      $message Plain-text availability message.
		 * @param \WC_Product $product Product object.
		 *
		 * @since 1.0.0
		 */
		echo wp_kses_post( apply_filters( 'salemint_preorder_availability_message_html', $html, $message, $product ) );
	}
}

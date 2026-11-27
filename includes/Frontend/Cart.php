<?php
/**
 * Mixed-cart strategy enforcement and notices (spec 10: configurable
 * mixed-cart order-splitting strategy).
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Cart
 */
class Cart {

	/**
	 * Cart constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add_to_cart' ), 10, 3 );
		add_action( 'woocommerce_before_cart_table', array( $this, 'render_cart_notice' ) );
	}

	/**
	 * Block adding an item to the cart when it would create a pre-order /
	 * in-stock mix and the configured strategy is "block" (spec 10 §4d).
	 * Strategy is re-evaluated at the moment of the action rather than
	 * cached, per spec 10 §6.
	 *
	 * @param bool       $passed     Whether the item may be added so far.
	 * @param int        $product_id Product ID being added.
	 * @param int        $quantity   Quantity being added.
	 * @param array|null $items    Normalized existing cart items to check against; defaults to the current WC cart. Exposed for testing.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function validate_add_to_cart( $passed, $product_id, $quantity, $items = null ) {
		if ( ! $passed || 'block' !== Helper::get_mixed_cart_strategy() ) {
			return $passed;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			return $passed;
		}

		$adding_pre_order = Helper::is_pre_order_enabled( $product );
		$items            = null === $items ? $this->get_normalized_cart_items() : $items;

		foreach ( $items as $item ) {
			if ( $adding_pre_order && ! $item['is_pre_order'] ) {
				wc_add_notice( __( 'This item is a pre-order and cannot be combined with in-stock items in the same order.', 'salemint-pre-order-for-woocommerce' ), 'error' );

				return false;
			}

			if ( ! $adding_pre_order && $item['is_pre_order'] ) {
				wc_add_notice( __( 'Your cart contains a pre-order item and cannot be combined with in-stock items in the same order.', 'salemint-pre-order-for-woocommerce' ), 'error' );

				return false;
			}
		}

		return $passed;
	}

	/**
	 * Render an informational notice on the cart page describing what will
	 * happen at checkout when the cart currently mixes item types and a
	 * non-block strategy is active (spec 10 §8).
	 *
	 * @param array|null $items Normalized cart items; defaults to the current WC cart. Exposed for testing.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_cart_notice( $items = null ) {
		$strategy = Helper::get_mixed_cart_strategy();

		if ( 'block' === $strategy ) {
			return;
		}

		$items = null === $items ? $this->get_normalized_cart_items() : $items;

		$has_standard  = false;
		$has_pre_order = false;

		foreach ( $items as $item ) {
			if ( ! empty( $item['is_pre_order'] ) ) {
				$has_pre_order = true;
			} else {
				$has_standard = true;
			}
		}

		if ( ! $has_standard || ! $has_pre_order ) {
			// Not actually mixed - nothing to explain.
			return;
		}

		$groups = Helper::split_cart_items( $items, $strategy );

		if ( 'consolidate' === $strategy ) {
			$message = sprintf(
				/* translators: %s: consolidated ship date message */
				__( 'This order will ship on %s.', 'salemint-pre-order-for-woocommerce' ),
				Helper::format_availability_message( $groups[0]['available_date'] )
			);
		} else {
			$message = sprintf(
				/* translators: %d: number of resulting shipments/orders */
				_n( 'This order will ship in %d part.', 'This order will ship in %d parts.', count( $groups ), 'salemint-pre-order-for-woocommerce' ),
				count( $groups )
			);
		}

		echo '<div class="woocommerce-info salemint-pre-order-mixed-cart-notice">' . esc_html( $message ) . '</div>';
	}

	/**
	 * Normalize the current WC cart's contents into the shape expected by
	 * Helper::split_cart_items().
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_normalized_cart_items() {
		if ( ! WC()->cart ) {
			return array();
		}

		$items = array();

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$product = isset( $cart_item['data'] ) ? $cart_item['data'] : false;

			$items[] = array(
				'key'            => $cart_item_key,
				'is_pre_order'   => $product ? Helper::is_pre_order_enabled( $product ) : false,
				'product_id'     => isset( $cart_item['product_id'] ) ? (int) $cart_item['product_id'] : 0,
				'available_date' => $product ? Helper::get_available_timestamp( $product ) : 0,
			);
		}

		return $items;
	}
}

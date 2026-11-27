<?php
/**
 * Restrict available payment gateways at checkout when the cart contains a
 * pre-order item (spec 11).
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Payment
 */
class Payment {

	/**
	 * Payment constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_available_payment_gateways', array( $this, 'filter_available_gateways' ) );
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_selected_gateway' ), 10, 2 );
	}

	/**
	 * Hooked callback for `woocommerce_available_payment_gateways` -
	 * resolves the live cart and delegates to filter_gateways_for_cart().
	 *
	 * @param \WC_Payment_Gateway[] $gateways Available gateways, keyed by ID.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Payment_Gateway[]
	 */
	public function filter_available_gateways( $gateways ) {
		return $this->filter_gateways_for_cart( $gateways, function_exists( 'WC' ) ? WC()->cart : null );
	}

	/**
	 * Narrow the available gateway list down to the admin's configured
	 * allow-list for the cart's pre-order payment mode. Left untouched when
	 * the cart has no pre-order item, or when no restriction is configured
	 * for that mode (empty allow-list = "all gateways allowed", per spec
	 * 11 §8/§10 default behavior).
	 *
	 * @param \WC_Payment_Gateway[] $gateways Available gateways, keyed by ID.
	 * @param \WC_Cart|null         $cart     Cart to inspect for a pre-order item.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Payment_Gateway[]
	 */
	public function filter_gateways_for_cart( $gateways, $cart ) {
		$mode = Helper::get_cart_pre_order_mode( $cart );

		if ( '' === $mode ) {
			return $gateways;
		}

		$allowed = Helper::get_allowed_gateways( $mode );

		if ( empty( $allowed ) ) {
			return $gateways;
		}

		foreach ( $gateways as $id => $gateway ) {
			if ( ! in_array( $id, $allowed, true ) ) {
				unset( $gateways[ $id ] );
			}
		}

		if ( empty( $gateways ) && function_exists( 'wc_add_notice' ) && function_exists( 'is_checkout' ) && is_checkout() ) {
			// Failure state (spec 11 §5): the allow-list excludes every
			// currently enabled gateway - block checkout with a clear
			// message instead of silently rendering an empty payment section.
			wc_add_notice(
				__( 'Sorry, no payment method is currently available for the pre-order item(s) in your cart. Please contact us for assistance.', 'salemint-pre-order-for-woocommerce' ),
				'error'
			);
		}

		return $gateways;
	}

	/**
	 * Hooked callback for `woocommerce_after_checkout_validation` -
	 * resolves the live cart and delegates to validate_gateway_for_cart().
	 *
	 * @param array     $data   Posted checkout data.
	 * @param \WP_Error $errors Validation errors collector.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function validate_selected_gateway( $data, $errors ) {
		$this->validate_gateway_for_cart( $data, $errors, function_exists( 'WC' ) ? WC()->cart : null );
	}

	/**
	 * Defense-in-depth re-check (spec 11 §5) of the submitted payment
	 * method against the allow-list, in case the admin changed the
	 * restriction after the customer had already selected a now-disallowed
	 * gateway mid-checkout.
	 *
	 * @param array         $data   Posted checkout data, expects `payment_method`.
	 * @param \WP_Error     $errors Validation errors collector, must support add().
	 * @param \WC_Cart|null $cart   Cart to inspect for a pre-order item.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function validate_gateway_for_cart( $data, $errors, $cart ) {
		$mode = Helper::get_cart_pre_order_mode( $cart );

		if ( '' === $mode ) {
			return;
		}

		$allowed = Helper::get_allowed_gateways( $mode );

		if ( empty( $allowed ) ) {
			return;
		}

		$chosen = isset( $data['payment_method'] ) ? $data['payment_method'] : '';

		if ( '' !== $chosen && ! in_array( $chosen, $allowed, true ) ) {
			$errors->add(
				'validation',
				__( 'The selected payment method is not available for the pre-order item(s) in your cart. Please choose another payment method.', 'salemint-pre-order-for-woocommerce' )
			);
		}
	}
}

<?php
/**
 * Admin order-item meta display for pre-order items (spec 05: upfront payment mode).
 *
 * @package SaleMint\PreOrder\Admin
 */

namespace SaleMint\PreOrder\Admin;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Order
 */
class Order {

	/**
	 * Order constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_order_item_display_meta_key', array( $this, 'display_meta_key' ), 10, 2 );
		add_filter( 'woocommerce_order_item_display_meta_value', array( $this, 'display_meta_value' ), 10, 2 );
	}

	/**
	 * Friendly labels for the plugin's order-item meta keys, keyed by the
	 * raw meta key stored on the item.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_meta_key_labels() {
		return array(
			'_salemint_pre_order'                => __( 'Pre-order', 'salemint-pre-order-for-woocommerce' ),
			'_salemint_pre_order_mode'           => __( 'Pre-order payment mode', 'salemint-pre-order-for-woocommerce' ),
			'_salemint_pre_order_available_date' => __( 'Pre-order availability', 'salemint-pre-order-for-woocommerce' ),
			'_salemint_pre_order_deposit_amount' => __( 'Deposit paid', 'salemint-pre-order-for-woocommerce' ),
			'_salemint_pre_order_balance_due'    => __( 'Balance due', 'salemint-pre-order-for-woocommerce' ),
		);
	}

	/**
	 * Swap the raw meta key for a human-readable label when WC renders
	 * order-item meta (admin order edit screen).
	 *
	 * @param string    $display_key Meta key WC would otherwise display.
	 * @param \stdClass $meta        Meta object being displayed ($meta->key holds the raw key).
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function display_meta_key( $display_key, $meta ) {
		$labels = $this->get_meta_key_labels();

		return isset( $labels[ $meta->key ] ) ? $labels[ $meta->key ] : $display_key;
	}

	/**
	 * Present a friendlier value for the pre-order meta keys.
	 *
	 * @param string    $display_value Value WC would otherwise display.
	 * @param \stdClass $meta          Meta object being displayed ($meta->key holds the raw key).
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function display_meta_value( $display_value, $meta ) {
		if ( '_salemint_pre_order' === $meta->key ) {
			return __( 'Yes', 'salemint-pre-order-for-woocommerce' );
		}

		if ( '_salemint_pre_order_mode' === $meta->key ) {
			if ( 'deposit' === $meta->value ) {
				return __( 'Deposit (balance collected later)', 'salemint-pre-order-for-woocommerce' );
			}

			if ( 'upfront' === $meta->value ) {
				return __( 'Charged upfront', 'salemint-pre-order-for-woocommerce' );
			}
		}

		if ( '_salemint_pre_order_available_date' === $meta->key ) {
			return Helper::format_availability_message( $meta->value );
		}

		if ( in_array( $meta->key, array( '_salemint_pre_order_deposit_amount', '_salemint_pre_order_balance_due' ), true ) ) {
			return wc_price( $meta->value );
		}

		return $display_value;
	}
}

<?php
/**
 * Plugin settings page, registered as a WooCommerce > Settings tab.
 *
 * @package SaleMint\PreOrder\Admin
 */

namespace SaleMint\PreOrder\Admin;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

if ( ! class_exists( '\WC_Settings_Page' ) ) {
	return;
}

/**
 * Class Settings
 */
class Settings extends \WC_Settings_Page {

	/**
	 * Settings constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		$this->id    = 'salemint_pre_order';
		$this->label = __( 'Pre-order', 'salemint-pre-order-for-woocommerce' );

		parent::__construct();
	}

	/**
	 * Get settings sections for this page.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_sections() {
		$sections = array(
			'pricing'       => __( 'Pricing', 'salemint-pre-order-for-woocommerce' ),
			'customization' => __( 'Customization', 'salemint-pre-order-for-woocommerce' ),
			'cart'          => __( 'Cart/Checkout', 'salemint-pre-order-for-woocommerce' ),
			'payment'       => __( 'Payment', 'salemint-pre-order-for-woocommerce' ),
			'cancellation'  => __( 'Cancellation', 'salemint-pre-order-for-woocommerce' ),
		);

		return apply_filters( 'woocommerce_get_sections_' . $this->id, $sections );
	}

	/**
	 * Get settings fields for a section.
	 *
	 * @param string $current_section Current section slug.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function get_settings( $current_section = '' ) {
		if ( 'customization' === $current_section ) {
			return apply_filters( 'woocommerce_get_settings_' . $this->id, $this->get_customization_settings(), $current_section );
		}

		if ( 'cart' === $current_section ) {
			return apply_filters( 'woocommerce_get_settings_' . $this->id, $this->get_cart_settings(), $current_section );
		}

		if ( 'payment' === $current_section ) {
			return apply_filters( 'woocommerce_get_settings_' . $this->id, $this->get_payment_settings(), $current_section );
		}

		if ( 'cancellation' === $current_section ) {
			return apply_filters( 'woocommerce_get_settings_' . $this->id, $this->get_cancellation_settings(), $current_section );
		}

		if ( 'pricing' !== $current_section && '' !== $current_section ) {
			return apply_filters( 'woocommerce_get_settings_' . $this->id, array(), $current_section );
		}

		$settings = array(
			array(
				'title' => __( 'Default Pre-order Pricing', 'salemint-pre-order-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'The default pricing behavior used by any pre-order product that does not set its own pricing override.', 'salemint-pre-order-for-woocommerce' ),
				'id'    => 'salemint_preorder_pricing_options',
			),
			array(
				'title'   => __( 'Pricing mode', 'salemint-pre-order-for-woocommerce' ),
				'id'      => 'salemint_preorder_default_pricing_mode',
				'type'    => 'select',
				'default' => 'default',
				'options' => Helper::get_pricing_modes(),
				'desc'    => __( 'How pre-order product prices should change by default.', 'salemint-pre-order-for-woocommerce' ),
			),
			array(
				'title'             => __( 'Fixed pre-order price', 'salemint-pre-order-for-woocommerce' ),
				'id'                => 'salemint_preorder_default_fixed_price',
				'type'              => 'text',
				'default'           => '',
				'desc'              => __( 'Used when the pricing mode above is "Fixed price".', 'salemint-pre-order-for-woocommerce' ),
				'custom_attributes' => array(
					'step' => 'any',
					'min'  => '0',
				),
			),
			array(
				'title'             => __( 'Discount / increase value', 'salemint-pre-order-for-woocommerce' ),
				'id'                => 'salemint_preorder_default_discount_value',
				'type'              => 'text',
				'default'           => '',
				'desc'              => __( 'Percentage or fixed amount, used when the pricing mode above is a discount or increase.', 'salemint-pre-order-for-woocommerce' ),
				'custom_attributes' => array(
					'step' => 'any',
					'min'  => '0',
				),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'salemint_preorder_pricing_options',
			),
		);

		return apply_filters( 'woocommerce_get_settings_' . $this->id, $settings, $current_section );
	}

	/**
	 * Get the global "Customization" section fields: default button label,
	 * default availability message template, and price display style
	 * (spec 08).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_customization_settings() {
		return array(
			array(
				'title' => __( 'Pre-order Customization', 'salemint-pre-order-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Default button label, availability message, and price display used by any pre-order product that does not set its own override.', 'salemint-pre-order-for-woocommerce' ),
				'id'    => 'salemint_preorder_customization_options',
			),
			array(
				'title'   => __( 'Button label', 'salemint-pre-order-for-woocommerce' ),
				'id'      => 'salemint_preorder_default_button_label',
				'type'    => 'text',
				'default' => __( 'Pre-order Now', 'salemint-pre-order-for-woocommerce' ),
				'desc'    => __( 'Replaces the "Add to cart" button text for pre-order products.', 'salemint-pre-order-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Availability message', 'salemint-pre-order-for-woocommerce' ),
				'id'      => 'salemint_preorder_default_message_template',
				'type'    => 'text',
				'default' => __( 'Available on {date}', 'salemint-pre-order-for-woocommerce' ),
				'desc'    => __( 'Use {date} as a placeholder for the computed availability date. If no date is configured, a generic fallback message is shown instead.', 'salemint-pre-order-for-woocommerce' ),
			),
			array(
				'title'   => __( 'Price style', 'salemint-pre-order-for-woocommerce' ),
				'id'      => 'salemint_preorder_price_style',
				'type'    => 'select',
				'default' => 'none',
				'options' => Helper::get_price_styles(),
				'desc'    => __( 'How the pre-order price is visually distinguished from the regular price.', 'salemint-pre-order-for-woocommerce' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'salemint_preorder_customization_options',
			),
		);
	}

	/**
	 * Settings fields for the "Cart/Checkout" section (spec 10: mixed-cart
	 * order-splitting strategy).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_cart_settings() {
		return array(
			array(
				'title' => __( 'Mixed Cart Strategy', 'salemint-pre-order-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Controls what happens when a customer\'s cart contains both pre-order and already-available items.', 'salemint-pre-order-for-woocommerce' ),
				'id'    => 'salemint_preorder_cart_options',
			),
			array(
				'title'   => __( 'Mixed cart strategy', 'salemint-pre-order-for-woocommerce' ),
				'id'      => 'salemint_preorder_mixed_cart_strategy',
				'type'    => 'select',
				'default' => 'block',
				'options' => Helper::get_mixed_cart_strategies(),
				'desc'    => __( 'How to handle a cart mixing pre-order and in-stock items.', 'salemint-pre-order-for-woocommerce' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'salemint_preorder_cart_options',
			),
		);
	}

	/**
	 * Get the "Payment" section fields: per-mode allowed-gateway restriction
	 * (spec 11), for the "upfront" payment mode.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_payment_settings() {
		return array(
			array(
				'title' => __( 'Pre-order Payment Restrictions', 'salemint-pre-order-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Restrict which enabled payment gateways customers can use to check out a pre-order item. Leave empty to allow all currently enabled gateways.', 'salemint-pre-order-for-woocommerce' ),
				'id'    => 'salemint_preorder_payment_options',
			),
			array(
				'title'   => __( 'Allowed gateways (Upfront)', 'salemint-pre-order-for-woocommerce' ),
				'id'      => 'salemint_preorder_allowed_gateways_upfront',
				'type'    => 'multiselect',
				'class'   => 'wc-enhanced-select',
				'css'     => 'width: 400px;',
				'default' => array(),
				'options' => Helper::get_available_gateway_options(),
				'desc'    => __( 'Payment methods customers may use when the cart contains an "Upfront" pre-order item. Choose none to allow all enabled gateways.', 'salemint-pre-order-for-woocommerce' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'salemint_preorder_payment_options',
			),
		);
	}

	/**
	 * Get the "Cancellation" section fields: the store-wide toggle for
	 * customer self-service pre-order cancellation (spec 12).
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function get_cancellation_settings() {
		return array(
			array(
				'title' => __( 'Customer Self-Service Cancellation', 'salemint-pre-order-for-woocommerce' ),
				'type'  => 'title',
				'desc'  => __( 'Let customers cancel their own still-pending pre-orders from My Account, before the release date arrives.', 'salemint-pre-order-for-woocommerce' ),
				'id'    => 'salemint_preorder_cancellation_options',
			),
			array(
				'title'   => __( 'Allow customer cancellation', 'salemint-pre-order-for-woocommerce' ),
				'id'      => 'salemint_preorder_allow_customer_cancellation',
				'type'    => 'checkbox',
				'default' => 'no',
				'desc'    => __( 'Show a "Cancel pre-order" option in My Account for pre-orders that have not yet been released. Paid orders are refunded through the payment gateway when it supports refunds, otherwise flagged for a manual refund.', 'salemint-pre-order-for-woocommerce' ),
			),
			array(
				'type' => 'sectionend',
				'id'   => 'salemint_preorder_cancellation_options',
			),
		);
	}
}

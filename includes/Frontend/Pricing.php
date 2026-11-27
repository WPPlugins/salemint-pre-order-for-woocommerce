<?php
/**
 * Pre-order pricing display/calculation handler.
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Pricing
 */
class Pricing {

	/**
	 * Pricing constructor.
	 *
	 * Hooked at the default priority (10) on `woocommerce_product_get_price`
	 * - the single source of truth WC reads from in the shop loop, product
	 * page, cart, and checkout - so it must run before any currency-switcher
	 * plugin's own price-conversion filter (those typically hook in at a
	 * higher priority) or discounts would get converted twice.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_get_price', array( $this, 'filter_price' ), 10, 2 );
		add_filter( 'woocommerce_product_variation_get_price', array( $this, 'filter_price' ), 10, 2 );

		add_filter( 'woocommerce_product_is_on_sale', array( $this, 'filter_is_on_sale' ), 10, 2 );
		add_filter( 'woocommerce_product_variation_is_on_sale', array( $this, 'filter_is_on_sale' ), 10, 2 );

		add_filter( 'woocommerce_get_price_html', array( $this, 'filter_price_html' ), 10, 2 );
		add_filter( 'woocommerce_variation_price_html', array( $this, 'filter_price_html' ), 10, 2 );

		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_style' ) );
	}

	/**
	 * Enqueue the frontend stylesheet when the "distinct color" price style
	 * is configured, so the color rule is only loaded on stores that use it.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_enqueue_style() {
		if ( 'color' === Helper::get_price_style() ) {
			wp_enqueue_style( 'salemint-preorder-frontend' );
		}
	}

	/**
	 * Apply the configured price display style (spec 08 §4/§11: "Pre-order
	 * price:" label or a distinct color) when the product's pre-order price
	 * actually differs from its normal price.
	 *
	 * @param string      $html    Price HTML WC would otherwise return.
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function filter_price_html( $html, $product ) {
		if ( ! Helper::is_pre_order_enabled( $product ) ) {
			return $html;
		}

		if ( null === Helper::get_pre_order_adjusted_price( $product ) ) {
			return $html;
		}

		$style = Helper::get_price_style();

		if ( 'label' === $style ) {
			return '<span class="salemint-pre-order-price-label">' . esc_html__( 'Pre-order price:', 'salemint-pre-order-for-woocommerce' ) . '</span> ' . $html;
		}

		if ( 'color' === $style ) {
			return '<span class="salemint-pre-order-price salemint-pre-order-price--highlight">' . $html . '</span>';
		}

		return $html;
	}

	/**
	 * Replace the product's price with its pre-order adjusted price.
	 *
	 * @param string      $price   Price WC would otherwise return.
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function filter_price( $price, $product ) {
		if ( ! Helper::is_pre_order_enabled( $product ) ) {
			return $price;
		}

		$adjusted = Helper::get_pre_order_adjusted_price( $product );

		return null === $adjusted ? $price : wc_format_decimal( $adjusted );
	}

	/**
	 * Mark the product on sale (so WC's own price HTML shows the struck-through
	 * regular price) only when the pre-order adjustment actually lowers the price.
	 *
	 * @param bool        $on_sale Whether WC considers the product on sale.
	 * @param \WC_Product $product Product or variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function filter_is_on_sale( $on_sale, $product ) {
		if ( ! Helper::is_pre_order_enabled( $product ) ) {
			return $on_sale;
		}

		$adjusted = Helper::get_pre_order_adjusted_price( $product );

		if ( null === $adjusted ) {
			return $on_sale;
		}

		return $adjusted < (float) $product->get_regular_price();
	}
}

<?php
/**
 * Keeps pre-order products purchasable regardless of stock.
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Stock
 *
 * Pre-order mode applies "regardless of current stock status" (spec 01).
 * Without this, WooCommerce hides the Add to Cart button and blocks add to
 * cart and checkout for an out-of-stock product, so the Pre-order button
 * never appears. While a product or variation is in pre-order mode it is
 * treated as in stock and backorderable. The stored `_stock_status` and
 * stock quantity are left untouched, so inventory reports stay accurate and
 * the product goes back to normal stock behavior once pre-order mode ends.
 *
 * WC's own stock and backorder text is hidden for out-of-stock and
 * backordered pre-order products. The pre-order availability message
 * replaces it, so pre-order messaging takes precedence over WC backorder
 * messaging.
 *
 * Frontend-only (storefront, AJAX, REST/Store API), so admin screens keep
 * showing the product's real stock status.
 */
class Stock {

	/**
	 * Stock constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_is_in_stock', array( $this, 'is_in_stock' ), 10, 2 );
		add_filter( 'woocommerce_product_backorders_allowed', array( $this, 'backorders_allowed' ), 10, 3 );
		add_filter( 'woocommerce_get_availability_text', array( $this, 'availability_text' ), 10, 2 );
	}

	/**
	 * Report pre-order products as in stock so WooCommerce renders the
	 * (Pre-order) Add to Cart button and accepts them into the cart.
	 *
	 * @param bool        $in_stock Whether WooCommerce considers the product in stock.
	 * @param \WC_Product $product  Product or variation.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function is_in_stock( $in_stock, $product ) {
		return $in_stock || Helper::is_pre_order_enabled( $product );
	}

	/**
	 * Allow pre-order products to be ordered beyond their stock quantity, so
	 * WooCommerce's cart and checkout stock checks don't reject them.
	 *
	 * @param bool        $allowed    Whether backorders are allowed.
	 * @param int         $product_id Product ID.
	 * @param \WC_Product $product    Product or variation.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	public function backorders_allowed( $allowed, $product_id, $product = null ) {
		return $allowed || Helper::is_pre_order_enabled( $product );
	}

	/**
	 * Hide WooCommerce's "Out of stock" / "Available on backorder" / "0 in
	 * stock" text for pre-order products that have no stock left. The
	 * pre-order availability message is shown instead.
	 *
	 * @param string      $text    Availability text.
	 * @param \WC_Product $product Product or variation.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function availability_text( $text, $product ) {
		if ( ! Helper::is_pre_order_enabled( $product ) ) {
			return $text;
		}

		$no_stock = 'instock' !== $product->get_stock_status()
			|| ( $product->managing_stock() && (float) $product->get_stock_quantity() <= 0 );

		return $no_stock ? '' : $text;
	}
}

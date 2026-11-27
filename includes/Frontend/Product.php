<?php
/**
 * Storefront Add to Cart / Pre-order button handler.
 * Class Product
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Product
 */
class Product {

	/**
	 * Product constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'add_to_cart_text' ), 10, 2 );
		add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'add_to_cart_text' ), 10, 2 );
		add_filter( 'woocommerce_available_variation', array( $this, 'available_variation' ), 10, 3 );

		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	/**
	 * Enqueue the variation pre-order button script on single product pages.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function enqueue_scripts() {
		global $product;
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! $product instanceof \WC_Product_Variable ) {
			return;
		}

		wp_enqueue_script( 'salemint-preorder-variation' );

		wp_localize_script(
			'salemint-preorder-variation',
			'salemintPreOrder',
			array( 'buttonText' => Helper::get_button_label( $product ) )
		);
	}

	/**
	 * Swap the Add to Cart button text for products in pre-order mode.
	 *
	 * @param string      $text    Default button text.
	 * @param \WC_Product $product Product object.
	 *
	 * @since 1.0.0
	 *
	 * @return string
	 */
	public function add_to_cart_text( $text, $product ) {
		if ( Helper::is_pre_order_enabled( $product ) ) {
			return Helper::get_button_label( $product );
		}

		return $text;
	}

	/**
	 * Add the pre-order flag, button label, and availability message to the
	 * variation data sent to the frontend, so the variation-change script
	 * can re-render the Add to Cart button and availability message without
	 * a full page reload when the customer selects a pre-order variation
	 * (spec 08 edge case: per-variation label/message).
	 *
	 * @param array                 $data      Variation data sent to the frontend.
	 * @param \WC_Product_Variable  $product   Parent variable product.
	 * @param \WC_Product_Variation $variation Variation object.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function available_variation( $data, $product, $variation ) {
		$is_pre_order = Helper::is_pre_order_enabled( $variation );

		$data['is_pre_order'] = $is_pre_order;

		if ( $is_pre_order ) {
			$data['salemint_button_text']          = Helper::get_button_label( $variation );
			$data['salemint_availability_message'] = Helper::get_availability_message( $variation );
		}

		return $data;
	}
}

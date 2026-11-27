<?php
/**
 * WP-Cron handler for automatically ending pre-order mode on a product's
 * fixed release date.
 *
 * @package SaleMint\PreOrder
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Class Cron
 */
class Cron {

	/**
	 * The scheduled event hook, fired with the product ID as its argument.
	 *
	 * @since 1.0.0
	 */
	const RELEASE_HOOK = 'salemint_preorder_release_product';

	/**
	 * Cron constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_action( self::RELEASE_HOOK, array( $this, 'handle_release' ) );
	}

	/**
	 * Schedule (or reschedule) the release event for a product's fixed
	 * availability date. Any previously scheduled event for the product is
	 * cleared first so a changed date never leaves a stale duplicate behind.
	 *
	 * @param int $product_id Product ID.
	 * @param int $timestamp  Unix timestamp the pre-order should end at.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function schedule( $product_id, $timestamp ) {
		self::unschedule( $product_id );

		if ( $timestamp && $timestamp > time() ) {
			wp_schedule_single_event( $timestamp, self::RELEASE_HOOK, array( $product_id ) );
		}
	}

	/**
	 * Clear any pending release event for a product.
	 *
	 * Used both when the admin switches away from fixed-date availability
	 * and when pre-order mode ends early (manual override), so the original
	 * scheduled trigger never fires again afterwards.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public static function unschedule( $product_id ) {
		wp_clear_scheduled_hook( self::RELEASE_HOOK, array( $product_id ) );
	}

	/**
	 * Cron callback: end pre-order mode for the product whose release date
	 * has arrived.
	 *
	 * @param int $product_id Product ID.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function handle_release( $product_id ) {
		$product = wc_get_product( $product_id );

		if ( ! $product ) {
			// Failure state: product was deleted before the cron fired - exit gracefully.
			return;
		}

		if ( ! Helper::is_pre_order_enabled( $product ) ) {
			// Already ended (e.g. manually) - nothing to do.
			return;
		}

		Helper::end_pre_order( $product, 'scheduled' );
	}
}

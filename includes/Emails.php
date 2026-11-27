<?php
/**
 * Email notifications: registers the plugin's WC_Email subclasses with
 * WooCommerce (spec 06 admin notification, spec 07 customer notifications)
 * and dispatches the customer notifications - "pre-order confirmed" on
 * checkout and "pre-order available" once a pre-ordered product is released.
 *
 * @package SaleMint\PreOrder
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Class Emails
 */
class Emails {

	/**
	 * Order statuses an order needs to be in to still be eligible for the
	 * "pre-order available" email - orders that were cancelled or refunded
	 * before release get skipped (spec 07 edge case matrix).
	 *
	 * @since 1.0.0
	 */
	const ACTIVE_ORDER_STATUSES = array( 'pending', 'processing', 'on-hold', 'completed' );

	/**
	 * Actions the plugin's WC_Email classes send on. Those classes only
	 * exist once WooCommerce's mailer has been loaded, which nothing
	 * guarantees on a WP-Cron release or a checkout request - see
	 * load_mailer().
	 *
	 * @since 1.0.1
	 */
	const EMAIL_TRIGGER_ACTIONS = array(
		'woocommerce_checkout_order_processed',
		'woocommerce_store_api_checkout_order_processed',
		'salemint_preorder_confirmed_notification',
		'salemint_preorder_available_notification',
		'salemint_preorder_customer_cancelled',
		'salemint_preorder_balance_due',
		'salemint_preorder_balance_payment_requested',
	);

	/**
	 * Emails constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_filter( 'woocommerce_email_classes', array( $this, 'register_email_classes' ) );
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'maybe_send_confirmed_notification' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'maybe_send_confirmed_notification' ) );
		add_action( 'salemint_preorder_ended', array( $this, 'notify_orders_of_release' ) );

		foreach ( self::EMAIL_TRIGGER_ACTIONS as $action ) {
			add_action( $action, array( $this, 'load_mailer' ), 1 );
		}
	}

	/**
	 * Load WooCommerce's mailer before an email trigger action reaches its
	 * listeners. The plugin's WC_Email classes hook their trigger() in
	 * their constructors, which only run when the mailer loads; without
	 * this, e.g. a release from WP-Cron would fire "balance due" with
	 * no email listening. Hooked at priority 1, so the listeners the
	 * mailer adds at priority 10 still run for the current action.
	 *
	 * @since 1.0.1
	 *
	 * @return void
	 */
	public function load_mailer() {
		if ( function_exists( 'WC' ) && is_callable( array( WC(), 'mailer' ) ) ) {
			WC()->mailer();
		}
	}

	/**
	 * Register the plugin's WC_Email subclasses with WooCommerce's mailer,
	 * so they show up under WooCommerce > Settings > Emails with their own
	 * enable/disable toggle and editable subject/heading/content.
	 *
	 * @param \WC_Email[] $email_classes Existing registered WC_Email instances, keyed by class name/ID.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Email[]
	 */
	public function register_email_classes( $email_classes ) {
		if ( ! class_exists( '\WC_Email' ) ) {
			return $email_classes;
		}

		$email_classes['SaleMint_Admin_New_Pre_Order']                = new Emails\Admin_New_Pre_Order();
		$email_classes['salemint_preorder_confirmed']                 = new Emails\Preorder_Confirmed_Email();
		$email_classes['salemint_preorder_available']                 = new Emails\Preorder_Available_Email();
		$email_classes['SaleMint_Admin_Customer_Cancelled_Pre_Order'] = new Emails\Admin_Customer_Cancelled_Pre_Order();
		$email_classes['SaleMint_Customer_Pre_Order_Cancelled']       = new Emails\Customer_Pre_Order_Cancelled();
		$email_classes['SaleMint_Deposit_Confirmed']                  = new Emails\Deposit_Confirmed();
		$email_classes['SaleMint_Balance_Payment_Due']                = new Emails\Balance_Payment_Due();

		return $email_classes;
	}

	/**
	 * Fire the "pre-order confirmed" notification once an order containing
	 * a pre-order item is placed. Dedup'd via order meta so a re-processed
	 * checkout (e.g. a payment gateway retry) never sends it twice.
	 *
	 * @param int|\WC_Order $order_id Order ID (classic checkout) or order object (block checkout).
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_send_confirmed_notification( $order_id ) {
		$order = $order_id ? wc_get_order( $order_id ) : false;

		if ( ! $order || 'yes' !== $order->get_meta( '_salemint_has_pre_order' ) ) {
			return;
		}

		$order_id = $order->get_id();

		if ( 'yes' === $order->get_meta( '_salemint_preorder_confirmed_email_sent' ) ) {
			return;
		}

		$order->update_meta_data( '_salemint_preorder_confirmed_email_sent', 'yes' );
		$order->save();

		/**
		 * Fires once per order to trigger the "pre-order confirmed" customer email.
		 *
		 * @param int       $order_id Order ID.
		 * @param \WC_Order $order    Order object.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_preorder_confirmed_notification', $order_id, $order );
	}

	/**
	 * When a product's pre-order mode ends (release), find every still-active
	 * order that pre-ordered it and hasn't already been notified, and fire the
	 * "pre-order available" notification for each.
	 *
	 * @param \WC_Product $product Product that was just released.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function notify_orders_of_release( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$product_id = $product->get_id();

		$orders = wc_get_orders(
			array(
				'limit'      => -1,
				'status'     => self::ACTIVE_ORDER_STATUSES,
				'return'     => 'objects',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_salemint_has_pre_order',
						'value' => 'yes',
					),
				),
			)
		);

		foreach ( $orders as $order ) {
			$this->maybe_notify_order_of_release( $order, $product_id );
		}
	}

	/**
	 * Notify a single order that a specific pre-ordered product it contains
	 * has been released, unless it doesn't actually contain that product or
	 * has already been notified about it.
	 *
	 * @param \WC_Order $order      Order to check/notify.
	 * @param int       $product_id Released product/variation ID.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function maybe_notify_order_of_release( $order, $product_id ) {
		$notified = $order->get_meta( '_salemint_preorder_available_email_sent' );
		$notified = is_array( $notified ) ? $notified : array();

		if ( in_array( (int) $product_id, array_map( 'intval', $notified ), true ) ) {
			return;
		}

		$has_item = false;

		foreach ( $order->get_items() as $item ) {
			if ( 'yes' !== $item->get_meta( '_salemint_pre_order' ) ) {
				continue;
			}

			$item_product = $item->get_product();

			if ( $item_product && (int) $item_product->get_id() === (int) $product_id ) {
				$has_item = true;
				break;
			}
		}

		if ( ! $has_item ) {
			return;
		}

		$notified[] = (int) $product_id;
		$order->update_meta_data( '_salemint_preorder_available_email_sent', $notified );
		$order->save();

		/**
		 * Fires once per order/product pair to trigger the "pre-order available" customer email.
		 *
		 * @param int       $order_id   Order ID.
		 * @param \WC_Order $order      Order object.
		 * @param int       $product_id Released product/variation ID.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_preorder_available_notification', $order->get_id(), $order, $product_id );
	}
}

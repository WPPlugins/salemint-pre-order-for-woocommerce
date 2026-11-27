<?php
/**
 * Balance-due lifecycle for deposit pre-orders (specs 13 and 15): issuing a
 * payable balance order once a product's release event makes an order's
 * remaining balance due, recording the balance as collected once that
 * order is paid, and the admin's "resend payment request" / manual "mark
 * balance as collected" order actions.
 *
 * Lives at the top level (not Admin\* or Frontend\*) because it must run on
 * every request type - a release event fires from WP-Cron, and a balance
 * payment can complete from a gateway webhook, neither of which is an admin
 * or a frontend request (see is_request() in the plugin bootstrap).
 *
 * Parent order `_salemint_pre_order_balance_status` values:
 * - `pending`   - deposit paid, awaiting release
 * - `due`       - balance order issued, awaiting payment
 * - `collected` - balance paid (online or marked collected by an admin)
 *
 * @package SaleMint\PreOrder
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Class Deposit
 */
class Deposit {

	/**
	 * Parent order statuses a balance is never requested for, and that
	 * cancel any still-unpaid balance order when the parent moves into them.
	 *
	 * @since 1.0.0
	 */
	const CLOSED_STATUSES = array( 'cancelled', 'refunded', 'failed', 'trash' );

	/**
	 * Deposit constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_action( 'salemint_preorder_ended', array( $this, 'notify_balance_due_orders' ) );
		add_action( 'woocommerce_order_status_changed', array( $this, 'handle_order_status_changed' ), 10, 4 );

		add_filter( 'woocommerce_order_actions', array( $this, 'add_order_actions' ) );
		add_action( 'woocommerce_order_action_salemint_collect_balance', array( $this, 'mark_balance_collected' ) );
		add_action( 'woocommerce_order_action_salemint_send_balance_request', array( $this, 'resend_balance_request' ) );
	}

	/**
	 * When a product's pre-order ends (release event or manual override),
	 * find every open order with a still-pending balance for that product
	 * and, once all of its pre-order items have released, make the balance
	 * due.
	 *
	 * @param \WC_Product $product Product that just exited pre-order mode.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function notify_balance_due_orders( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$orders = wc_get_orders(
			array(
				'limit'      => -1,
				'return'     => 'objects',
				'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					array(
						'key'   => '_salemint_pre_order_balance_status',
						'value' => 'pending',
					),
				),
			)
		);

		foreach ( $orders as $order ) {
			if ( ! $this->order_contains_product( $order, $product->get_id() ) ) {
				continue;
			}

			if ( $this->order_has_unreleased_items( $order ) ) {
				// Mixed cart: the single order-level balance only becomes due once every pre-order item has released (spec 15 §3).
				continue;
			}

			$this->mark_balance_due( $order );
		}
	}

	/**
	 * Whether an order contains a line item for the given product/variation
	 * ID.
	 *
	 * @param \WC_Order $order      Order to inspect.
	 * @param int       $product_id Product (or variation) ID to look for.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	protected function order_contains_product( $order, $product_id ) {
		if ( ! $order instanceof \WC_Order ) {
			return false;
		}

		foreach ( $order->get_items() as $item ) {
			if ( $item->get_product_id() === $product_id || $item->get_variation_id() === $product_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether an order still has a pre-order line item whose product is in
	 * pre-order mode.
	 *
	 * @param \WC_Order $order Order to inspect.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	protected function order_has_unreleased_items( $order ) {
		foreach ( Helper::get_order_pre_order_items( $order ) as $item ) {
			if ( Helper::is_pre_order_enabled( $item->get_product() ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Make a single order's balance due: issue its balance order, link it,
	 * and fire the extension point that sends the customer the pay link.
	 *
	 * @param \WC_Order $order Order whose balance is now due.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function mark_balance_due( $order ) {
		if ( ! $order instanceof \WC_Order || 'pending' !== $order->get_meta( '_salemint_pre_order_balance_status' ) ) {
			return;
		}

		if ( in_array( $order->get_status(), self::CLOSED_STATUSES, true ) ) {
			// Cancelled/refunded before release - nothing left to collect.
			return;
		}

		if ( ! $this->issue_balance_order( $order ) ) {
			return;
		}

		$order->update_meta_data( '_salemint_pre_order_balance_status', 'due' );
		$order->add_order_note( __( 'Pre-order balance is now due for collection.', 'salemint-pre-order-for-woocommerce' ) );
		$order->save();

		/**
		 * Fires once an order's pre-order deposit balance becomes due for
		 * collection and its balance order has been issued - the extension
		 * point for the customer "balance due" email and any other
		 * balance-collection handling (spec 13 §7).
		 *
		 * @param \WC_Order $order Order whose balance is now due.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_preorder_balance_due', $order );
	}

	/**
	 * Create a balance order for the parent and link it. On failure the
	 * parent is left as-is with an order note and a log entry, so the admin
	 * can retry via the "Resend balance payment request" action.
	 *
	 * Doesn't save the parent - callers do, once they've finished updating it.
	 *
	 * @param \WC_Order $order Parent order.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Order|false The new balance order, or false on failure.
	 */
	protected function issue_balance_order( $order ) {
		$balance_order = Balance_Order::create( $order );

		if ( is_wp_error( $balance_order ) ) {
			$order->add_order_note(
				sprintf(
					/* translators: %s: error message */
					__( 'Could not create the pre-order balance order: %s', 'salemint-pre-order-for-woocommerce' ),
					$balance_order->get_error_message()
				)
			);
			$order->save();

			wc_get_logger()->warning(
				sprintf(
					'SaleMint Pre-Order: balance order creation failed for order #%d: %s',
					$order->get_id(),
					$balance_order->get_error_message()
				),
				array( 'source' => 'salemint-pre-order' )
			);

			return false;
		}

		$order->update_meta_data( Balance_Order::ORDER_ID_META, $balance_order->get_id() );
		$order->add_order_note(
			sprintf(
				/* translators: %s: balance order number */
				__( 'Pre-order balance order #%s created.', 'salemint-pre-order-for-woocommerce' ),
				$balance_order->get_order_number()
			)
		);

		return $balance_order;
	}

	/**
	 * React to order status changes on either side of the parent/balance
	 * order link:
	 * - a balance order reaching a paid status collects the parent's balance
	 * - a parent being cancelled/refunded cancels its unpaid balance order,
	 *   so the pay link stops working
	 *
	 * @param int       $order_id   Order ID.
	 * @param string    $old_status Previous status (unprefixed).
	 * @param string    $new_status New status (unprefixed).
	 * @param \WC_Order $order      Order object.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function handle_order_status_changed( $order_id, $old_status, $new_status, $order = null ) {
		$order = $order instanceof \WC_Order ? $order : wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$parent = Balance_Order::get_parent( $order );

		if ( $parent ) {
			if ( in_array( $new_status, wc_get_is_paid_statuses(), true ) ) {
				$this->collect_from_balance_order( $parent, $order );
			}

			return;
		}

		if ( in_array( $new_status, self::CLOSED_STATUSES, true ) ) {
			$balance_order = Balance_Order::get( $order );

			if ( $balance_order && Balance_Order::is_unpaid( $balance_order ) ) {
				$balance_order->update_status(
					'cancelled',
					sprintf(
						/* translators: %s: parent order number */
						__( 'Cancelled because pre-order #%s was cancelled or refunded.', 'salemint-pre-order-for-woocommerce' ),
						$order->get_order_number()
					)
				);
			}
		}
	}

	/**
	 * Record the parent's balance as collected because its balance order
	 * was paid.
	 *
	 * @param \WC_Order $parent_order  Parent order.
	 * @param \WC_Order $balance_order The balance order that was paid.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function collect_from_balance_order( $parent_order, $balance_order ) {
		if ( 'collected' === $parent_order->get_meta( '_salemint_pre_order_balance_status' ) ) {
			return;
		}

		$this->record_balance_collected(
			$parent_order,
			sprintf(
				/* translators: %s: balance order number */
				__( 'Pre-order balance paid via order #%s.', 'salemint-pre-order-for-woocommerce' ),
				$balance_order->get_order_number()
			)
		);
	}

	/**
	 * Mark the parent's balance collected, note why, and fire the
	 * extension point (which restores the order from "Pre-Ordered" -
	 * see Order_Status).
	 *
	 * @param \WC_Order $order Parent order.
	 * @param string    $note  Order note to add.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function record_balance_collected( $order, $note ) {
		$order->update_meta_data( '_salemint_pre_order_balance_status', 'collected' );
		$order->add_order_note( $note );
		$order->save();

		/**
		 * Fires once an order's pre-order deposit balance has been
		 * collected - its balance order was paid, or an admin marked it
		 * collected.
		 *
		 * @param \WC_Order $order Order whose balance was just collected.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_preorder_balance_collected', $order );
	}

	/**
	 * Add the pre-order balance custom order actions to the admin order
	 * edit screen's Order actions dropdown:
	 * - "Mark pre-order balance as collected", while the balance is unpaid
	 * - "Resend pre-order balance payment request", once the balance is due
	 *
	 * @param array $actions Existing custom order actions.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function add_order_actions( $actions ) {
		global $theorder;

		if ( ! $theorder instanceof \WC_Order ) {
			return $actions;
		}

		$status = $theorder->get_meta( '_salemint_pre_order_balance_status' );

		if ( 'due' === $status ) {
			$actions['salemint_send_balance_request'] = __( 'Resend pre-order balance payment request', 'salemint-pre-order-for-woocommerce' );
		}

		if ( in_array( $status, array( 'pending', 'due' ), true ) ) {
			$actions['salemint_collect_balance'] = __( 'Mark pre-order balance as collected', 'salemint-pre-order-for-woocommerce' );
		}

		return $actions;
	}

	/**
	 * Handle the "Mark pre-order balance as collected" order action -
	 * records the balance as collected outside the pay link (spec 13 manual
	 * fallback). Any still-unpaid balance order is marked Completed, so its
	 * pay link stops working while the revenue is still recorded.
	 *
	 * @param \WC_Order $order Order the action was triggered on.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function mark_balance_collected( $order ) {
		if ( ! $order instanceof \WC_Order || 'collected' === $order->get_meta( '_salemint_pre_order_balance_status' ) ) {
			return;
		}

		// Recorded on the parent first, so completing the balance order
		// below doesn't collect it a second time via handle_order_status_changed().
		$this->record_balance_collected( $order, __( 'Pre-order balance marked as collected by admin.', 'salemint-pre-order-for-woocommerce' ) );

		$balance_order = Balance_Order::get( $order );

		if ( $balance_order && Balance_Order::is_unpaid( $balance_order ) ) {
			$balance_order->update_status(
				'completed',
				sprintf(
					/* translators: %s: parent order number */
					__( 'Balance collected outside this order (marked collected on pre-order #%s).', 'salemint-pre-order-for-woocommerce' ),
					$order->get_order_number()
				)
			);
		}
	}

	/**
	 * Handle the "Resend pre-order balance payment request" order action -
	 * re-emails the pay link, first issuing a new balance order if the
	 * previous one can no longer be paid (cancelled/refunded/deleted).
	 *
	 * @param \WC_Order $order Order the action was triggered on.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function resend_balance_request( $order ) {
		if ( ! $order instanceof \WC_Order || 'due' !== $order->get_meta( '_salemint_pre_order_balance_status' ) ) {
			return;
		}

		$balance_order = Balance_Order::get( $order );

		if ( ! $balance_order || in_array( $balance_order->get_status(), Balance_Order::DEAD_STATUSES, true ) ) {
			if ( ! $this->issue_balance_order( $order ) ) {
				return;
			}

			$order->save();
		}

		/**
		 * Fires when an admin re-sends the balance payment request for an
		 * order whose balance is due - re-sends the "balance due" email.
		 *
		 * @param \WC_Order $order Order whose balance is due.
		 *
		 * @since 1.0.0
		 */
		do_action( 'salemint_preorder_balance_payment_requested', $order );
	}
}

<?php
/**
 * Registers a dedicated "Pre-Ordered" WooCommerce order status and moves
 * orders in/out of it as pre-order items are paid for and later released.
 *
 * @package SaleMint\PreOrder
 */

namespace SaleMint\PreOrder;

defined( 'ABSPATH' ) || exit;

/**
 * Class Order_Status
 */
class Order_Status {

	/**
	 * The status key as used by WC_Order::get_status()/update_status()
	 * (unprefixed).
	 *
	 * @since 1.0.0
	 */
	const STATUS = 'pre-ordered';

	/**
	 * The status key as registered with WordPress/WooCommerce
	 * (post_status-prefixed).
	 *
	 * @since 1.0.0
	 */
	const STATUS_KEY = 'wc-pre-ordered';

	/**
	 * Order meta key used to remember the status an order would have had
	 * (processing/completed) absent the pre-order hold, so it can be
	 * restored once the pre-order item(s) release.
	 *
	 * @since 1.0.0
	 */
	const RETURN_STATUS_META = '_salemint_pre_order_return_status';

	/**
	 * WC order statuses that count as "paid" and are eligible to be held
	 * as Pre-Ordered.
	 *
	 * @since 1.0.0
	 */
	const PAID_STATUSES = array( 'processing', 'completed' );

	/**
	 * Order_Status constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		// This class is instantiated from an `init` callback, and WordPress
		// never runs a callback added to the priority already executing - so
		// register right away once `init` has started. Without the
		// registration WC saves orders as "pre-ordered" instead of
		// "wc-pre-ordered", and status queries can't find them.
		if ( did_action( 'init' ) ) {
			$this->register_post_status();
		} else {
			add_action( 'init', array( $this, 'register_post_status' ) );
		}
		add_filter( 'wc_order_statuses', array( $this, 'add_order_status' ) );
		add_action( 'woocommerce_payment_complete', array( $this, 'maybe_set_pre_ordered_status' ) );
		add_action( 'salemint_preorder_ended', array( $this, 'maybe_release_orders' ) );
		add_action( 'salemint_preorder_balance_collected', array( $this, 'maybe_release_order' ) );
	}

	/**
	 * Register the custom `wc-pre-ordered` post status alongside WC's own
	 * order statuses, so it works identically under legacy post-based
	 * orders and HPOS.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function register_post_status() {
		register_post_status(
			self::STATUS_KEY,
			array(
				'label'                     => _x( 'Pre-Ordered', 'Order status', 'salemint-pre-order-for-woocommerce' ),
				'public'                    => true,
				'exclude_from_search'       => false,
				'show_in_admin_all_list'    => true,
				'show_in_admin_status_list' => true,
				/* translators: %s: number of orders with the Pre-Ordered status. */
				'label_count'               => _n_noop(
					'Pre-Ordered <span class="count">(%s)</span>',
					'Pre-Ordered <span class="count">(%s)</span>',
					'salemint-pre-order-for-woocommerce'
				),
			)
		);
	}

	/**
	 * Add "Pre-Ordered" to the list WooCommerce uses for the order-status
	 * dropdown, Orders screen filters, and reports - inserted right after
	 * "Processing" so it reads naturally alongside the other paid states.
	 *
	 * @param array $order_statuses Existing status_key => label pairs.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	public function add_order_status( $order_statuses ) {
		$label = _x( 'Pre-Ordered', 'Order status', 'salemint-pre-order-for-woocommerce' );

		if ( isset( $order_statuses[ self::STATUS_KEY ] ) ) {
			return $order_statuses;
		}

		$new_statuses = array();

		foreach ( $order_statuses as $key => $existing_label ) {
			$new_statuses[ $key ] = $existing_label;

			if ( 'wc-processing' === $key ) {
				$new_statuses[ self::STATUS_KEY ] = $label;
			}
		}

		if ( ! isset( $new_statuses[ self::STATUS_KEY ] ) ) {
			$new_statuses[ self::STATUS_KEY ] = $label;
		}

		return $new_statuses;
	}

	/**
	 * On successful payment, hold orders containing pre-order item(s) in
	 * the "Pre-Ordered" status instead of WC's normal processing/completed
	 * status, remembering the original status so it can be restored later.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_set_pre_ordered_status( $order_id ) {
		$order = wc_get_order( $order_id );

		if ( ! $order || 'yes' !== $order->get_meta( '_salemint_has_pre_order' ) ) {
			return;
		}

		$status = $order->get_status();

		if ( ! in_array( $status, self::PAID_STATUSES, true ) ) {
			// Failure state: only a successful-payment status is ever held as Pre-Ordered.
			return;
		}

		if ( ! $this->order_has_pending_pre_order_items( $order ) ) {
			// Paid after every pre-order item already released (e.g. a
			// deferred payment collected at release): there's no release
			// event left to restore it, so don't hold it.
			return;
		}

		$order->update_meta_data( self::RETURN_STATUS_META, $status );
		$order->update_status(
			self::STATUS,
			__( 'Order held as Pre-Ordered: contains item(s) awaiting release.', 'salemint-pre-order-for-woocommerce' )
		);
	}

	/**
	 * Fired when a product's pre-order mode ends (scheduled release or
	 * manual admin override). Restores any held order back to its normal
	 * post-payment status once none of its pre-order line items are still
	 * pending release.
	 *
	 * @param \WC_Product $product Product that just exited pre-order mode.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_release_orders( $product ) {
		if ( ! $product instanceof \WC_Product ) {
			return;
		}

		$orders = wc_get_orders(
			array(
				'status' => self::STATUS,
				'limit'  => -1,
			)
		);

		if ( ! $orders ) {
			return;
		}

		foreach ( $orders as $order ) {
			if ( ! $order instanceof \WC_Order || ! $this->order_contains_product( $order, $product->get_id() ) ) {
				continue;
			}

			$this->maybe_release_order( $order );
		}
	}

	/**
	 * Restore a single held order back to its normal post-payment status,
	 * once none of its pre-order line items are still pending release and
	 * any deposit balance has been collected (spec 15 §4 - the order isn't
	 * fulfilled before it's fully paid). Also hooked to
	 * `salemint_preorder_balance_collected`, for orders whose balance is
	 * paid after release.
	 *
	 * @param \WC_Order $order Order to check.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_release_order( $order ) {
		if ( ! $order instanceof \WC_Order || self::STATUS !== $order->get_status() ) {
			// Failure state: order status was already changed elsewhere (e.g. cancelled/refunded) - never overwrite it.
			return;
		}

		if ( $this->order_has_pending_pre_order_items( $order ) ) {
			// Mixed cart: another pre-order line item in this order hasn't released yet - the more restrictive state wins.
			return;
		}

		$balance_status = $order->get_meta( '_salemint_pre_order_balance_status' );

		if ( '' !== $balance_status && 'collected' !== $balance_status ) {
			// Deposit pre-order: stays held until its balance order is paid.
			return;
		}

		$return_status = $order->get_meta( self::RETURN_STATUS_META );
		$return_status = $return_status ? $return_status : 'processing';

		$order->update_status(
			$return_status,
			__( 'Pre-order item(s) released and fully paid; order restored to its post-payment status.', 'salemint-pre-order-for-woocommerce' )
		);
	}

	/**
	 * Whether an order has a pre-order line item for the given product.
	 *
	 * @param \WC_Order $order      Order to inspect.
	 * @param int       $product_id Product ID to look for.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	protected function order_contains_product( $order, $product_id ) {
		foreach ( $order->get_items() as $item ) {
			if ( 'yes' !== $item->get_meta( '_salemint_pre_order' ) ) {
				continue;
			}

			$item_product = $item->get_product();

			if ( $item_product instanceof \WC_Product && $item_product->get_id() === $product_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether an order still has at least one pre-order line item whose
	 * product hasn't released yet.
	 *
	 * @param \WC_Order $order Order to inspect.
	 *
	 * @since 1.0.0
	 *
	 * @return bool
	 */
	protected function order_has_pending_pre_order_items( $order ) {
		foreach ( $order->get_items() as $item ) {
			if ( 'yes' !== $item->get_meta( '_salemint_pre_order' ) ) {
				continue;
			}

			if ( Helper::is_pre_order_enabled( $item->get_product() ) ) {
				return true;
			}
		}

		return false;
	}
}

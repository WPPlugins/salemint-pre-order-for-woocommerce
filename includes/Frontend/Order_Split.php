<?php
/**
 * Mixed-cart order-splitting at checkout (spec 10: configurable mixed-cart
 * order-splitting strategy).
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

defined( 'ABSPATH' ) || exit;

use SaleMint\PreOrder\Helper;

/**
 * Class Order_Split
 */
class Order_Split {

	/**
	 * Non-blocking strategies that can produce more than one order from a
	 * single checkout.
	 *
	 * @since 1.0.0
	 *
	 * @var string[]
	 */
	const SPLITTING_STRATEGIES = array( 'split_in_two', 'split_per_product' );

	/**
	 * Order_Split constructor.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function __construct() {
		add_action( 'woocommerce_checkout_order_processed', array( $this, 'maybe_split_order' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'maybe_split_order' ) );
	}

	/**
	 * Hook callback: apply the configured mixed-cart strategy to a
	 * just-created order.
	 *
	 * Classic checkout passes the order ID, block checkout (Store API) the
	 * order object - both are accepted.
	 *
	 * @param int|\WC_Order $order Order (or its ID) created by WC's checkout flow.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function maybe_split_order( $order ) {
		if ( ! $order instanceof \WC_Order ) {
			$order = $order ? wc_get_order( $order ) : false;
		}

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$this->split_order( $order );
	}

	/**
	 * Apply the configured mixed-cart strategy to $order.
	 *
	 * - "consolidate": no new orders, the order is tagged with the
	 *   consolidated ship date (spec 10 §4a).
	 * - "split_in_two" / "split_per_product": additional orders are
	 *   created and the mixed items moved onto them (spec 10 §4b-c). If
	 *   order creation fails partway through, everything already created is
	 *   rolled back and the original order restored, then the failure is
	 *   re-thrown (spec 10 §6).
	 * - anything else (including "block", which should already have
	 *   prevented the mix at add-to-cart time): no-op.
	 *
	 * @param \WC_Order $order Order to (maybe) split.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Order[] The resulting orders, always including $order first.
	 */
	public function split_order( \WC_Order $order ) {
		$strategy = Helper::get_mixed_cart_strategy();
		$items    = $this->normalize_order_items( $order );
		$groups   = Helper::split_cart_items( $items, $strategy );

		if ( 'consolidate' === $strategy ) {
			if ( ! empty( $groups[0]['available_date'] ) ) {
				$order->update_meta_data( '_salemint_pre_order_consolidated_date', $groups[0]['available_date'] );
				$order->save();
			}

			return array( $order );
		}

		if ( ! in_array( $strategy, self::SPLITTING_STRATEGIES, true ) || count( $groups ) < 2 ) {
			return array( $order );
		}

		return $this->create_split_orders( $order, $groups );
	}

	/**
	 * Normalize an order's line items into the shape Helper::split_cart_items()
	 * expects, reading the pre-order flags snapshotted onto each item at
	 * checkout by Frontend\Order::tag_line_item().
	 *
	 * @param \WC_Order $order Order to read items from.
	 *
	 * @since 1.0.0
	 *
	 * @return array
	 */
	protected function normalize_order_items( \WC_Order $order ) {
		$items = array();

		foreach ( $order->get_items() as $item_id => $item ) {
			$items[] = array(
				'key'            => $item_id,
				'is_pre_order'   => 'yes' === $item->get_meta( '_salemint_pre_order' ),
				'product_id'     => $item->get_product_id(),
				'available_date' => (int) $item->get_meta( '_salemint_pre_order_available_date' ),
			);
		}

		return $items;
	}

	/**
	 * Create the additional split orders for every group beyond the first
	 * (which stays on $order), linking every resulting order back to $order
	 * via a shared group reference meta key. Rolls back (deletes created
	 * orders, restores moved items) and re-throws on any failure, per spec
	 * 10 §6's highest-risk failure mode.
	 *
	 * @param \WC_Order $order  Original order; keeps the first group's items.
	 * @param array     $groups Groups from Helper::split_cart_items(), first group belongs to $order.
	 *
	 * @since 1.0.0
	 *
	 * @return \WC_Order[]
	 *
	 * @throws \RuntimeException When WooCommerce fails to create a split order.
	 * @throws \Exception        Any failure while splitting, re-thrown after the split is rolled back.
	 */
	protected function create_split_orders( \WC_Order $order, array $groups ) {
		array_shift( $groups );

		$group_id       = $order->get_id();
		$created_orders = array();

		try {
			foreach ( $groups as $group ) {
				$new_order = wc_create_order();

				if ( ! $new_order || is_wp_error( $new_order ) ) {
					throw new \RuntimeException( 'SaleMint Pre-Order: failed to create split order.' );
				}

				/**
				 * Filters the order item IDs moved from the original order to
				 * a split order. Defaults to the group's line items; add-ons
				 * can add related items (e.g. a fee line that belongs to a
				 * product).
				 *
				 * @param int[]     $item_ids Order item IDs to move.
				 * @param \WC_Order $order    Order being split.
				 * @param array     $group    Group from Helper::split_cart_items().
				 *
				 * @since 1.0.1
				 */
				$item_ids = (array) apply_filters( 'salemint_preorder_split_order_item_ids', $group['keys'], $order, $group );

				foreach ( $item_ids as $item_id ) {
					$item = $order->get_item( $item_id );

					if ( ! $item ) {
						continue;
					}

					$order->remove_item( $item_id );
					$new_order->add_item( $item );
				}

				$new_order->update_meta_data( '_salemint_pre_order_split_group_id', $group_id );

				if ( ! empty( $group['available_date'] ) ) {
					$new_order->update_meta_data( '_salemint_pre_order_available_date', $group['available_date'] );
				}

				$new_order->calculate_totals();
				$new_order->save();

				$created_orders[] = $new_order;
			}
		} catch ( \Exception $e ) {
			$this->rollback_split( $order, $created_orders );

			wc_get_logger()->warning(
				sprintf( 'SaleMint Pre-Order: mixed-cart order split failed for order #%d, rolled back: %s', $order->get_id(), $e->getMessage() ),
				array( 'source' => 'salemint-pre-order' )
			);

			throw $e;
		}

		$order->update_meta_data( '_salemint_pre_order_split_group_id', $group_id );
		$order->calculate_totals();
		$order->save();

		array_unshift( $created_orders, $order );

		return $created_orders;
	}

	/**
	 * Undo a partially-completed split: move every line and fee item on
	 * already-created orders back onto the original order, then delete
	 * those orders.
	 *
	 * @param \WC_Order   $order          Original order to restore items onto.
	 * @param \WC_Order[] $created_orders Split orders created before the failure.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function rollback_split( \WC_Order $order, array $created_orders ) {
		foreach ( $created_orders as $created_order ) {
			foreach ( $created_order->get_items( array( 'line_item', 'fee' ) ) as $item ) {
				$order->add_item( $item );
			}

			wc_delete_order( $created_order->get_id() );
		}

		$order->save();
	}
}

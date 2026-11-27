<?php
/**
 * Checkout order/line-item pre-order tagging (spec 05: upfront payment mode).
 *
 * @package SaleMint\PreOrder\Frontend
 */

namespace SaleMint\PreOrder\Frontend;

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
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'tag_line_item' ), 10, 3 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'tag_order' ) );
		// Block checkout (Store API) never fires the classic hook above - it
		// reuses create_order_line_items(), so line items are tagged either
		// way, but the order itself has to be tagged from its own hook.
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'tag_order' ) );
		add_action( 'woocommerce_thankyou', array( $this, 'render_thankyou_message' ), 5 );
	}

	/**
	 * Tag a checkout line item with pre-order metadata (mode + the
	 * availability date snapshotted at time of purchase) so the order can
	 * later be identified as a pre-order in the admin pre-orders table.
	 *
	 * @param \WC_Order_Item_Product $item          Order line item being created.
	 * @param string                 $cart_item_key Cart item key.
	 * @param array                  $values        Cart item values.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function tag_line_item( $item, $cart_item_key, $values ) {
		$product = $item->get_product();

		if ( ! Helper::is_pre_order_enabled( $product ) ) {
			return;
		}

		$date = Helper::get_available_date( $product );

		$item->add_meta_data( '_salemint_pre_order', 'yes' );
		$item->add_meta_data( '_salemint_pre_order_mode', Helper::get_payment_mode( $product ) );
		$item->add_meta_data( '_salemint_pre_order_available_date', $date ? $date->getTimestamp() : '' );

		// Deposit split (spec 13), snapshotted onto the cart item at add-to-cart
		// time by Frontend\Deposit - carried onto the order line item as-is so
		// it stays locked in at the price then in effect.
		if ( isset( $values['salemint_pre_order_deposit']['deposit_amount'] ) ) {
			$item->add_meta_data( '_salemint_pre_order_deposit_amount', $values['salemint_pre_order_deposit']['deposit_amount'] );
			$item->add_meta_data( '_salemint_pre_order_balance_due', $values['salemint_pre_order_deposit']['balance_amount'] );
		}
	}

	/**
	 * Flag the order itself as containing a pre-order item, once its line
	 * items (already tagged by tag_line_item()) are in place.
	 *
	 * @param \WC_Order $order Order being created.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function tag_order( $order ) {
		$deposit_paid = 0.0;
		$balance_due  = 0.0;
		$has_deposit  = false;

		foreach ( $order->get_items() as $item ) {
			if ( 'yes' !== $item->get_meta( '_salemint_pre_order' ) ) {
				continue;
			}

			$order->update_meta_data( '_salemint_has_pre_order', 'yes' );

			if ( '' === $item->get_meta( '_salemint_pre_order_deposit_amount' ) ) {
				continue;
			}

			$has_deposit   = true;
			$quantity      = max( 1, (int) $item->get_quantity() );
			$deposit_paid += (float) $item->get_meta( '_salemint_pre_order_deposit_amount' ) * $quantity;
			$balance_due  += (float) $item->get_meta( '_salemint_pre_order_balance_due' ) * $quantity;
		}

		if ( $has_deposit ) {
			// Aggregated across every deposit line item, so a mixed cart of
			// several deposit products tracks a single order-level balance.
			$order->update_meta_data( '_salemint_pre_order_deposit_paid', round( $deposit_paid, 2 ) );
			$order->update_meta_data( '_salemint_pre_order_balance_due', round( $balance_due, 2 ) );
			$order->update_meta_data( '_salemint_pre_order_balance_status', 'pending' );
		}
	}

	/**
	 * Add pre-order availability messaging to the thank-you page for orders
	 * containing at least one pre-order item.
	 *
	 * @param int $order_id Order ID.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	public function render_thankyou_message( $order_id ) {
		$order = $order_id ? wc_get_order( $order_id ) : false;

		if ( ! $order || 'yes' !== $order->get_meta( '_salemint_has_pre_order' ) ) {
			return;
		}

		foreach ( $order->get_items() as $item ) {
			if ( 'yes' !== $item->get_meta( '_salemint_pre_order' ) ) {
				continue;
			}

			printf(
				'<p class="salemint-pre-order-thankyou-message">%s</p>',
				esc_html(
					sprintf(
						/* translators: 1: product name, 2: availability message */
						__( '%1$s is a pre-order item. %2$s', 'salemint-pre-order-for-woocommerce' ),
						$item->get_name(),
						Helper::format_availability_message( $item->get_meta( '_salemint_pre_order_available_date' ) )
					)
				)
			);
		}

		$this->render_split_orders_message( $order );
	}

	/**
	 * When a checkout produced more than one order via a mixed-cart split
	 * strategy (spec 10 §8), list every resulting order number on the
	 * thank-you page for the order the customer actually landed on.
	 *
	 * @param \WC_Order $order Order rendered on the current thank-you page.
	 *
	 * @since 1.0.0
	 *
	 * @return void
	 */
	protected function render_split_orders_message( $order ) {
		$group_id = $order->get_meta( '_salemint_pre_order_split_group_id' );

		if ( ! $group_id || (int) $group_id !== $order->get_id() ) {
			return;
		}

		$group_orders = wc_get_orders(
			array(
				'limit'      => -1,
				'meta_key'   => '_salemint_pre_order_split_group_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value' => $group_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'return'     => 'objects',
			)
		);

		$siblings = array_filter(
			$group_orders,
			function ( $sibling ) use ( $order ) {
				return $sibling->get_id() !== $order->get_id();
			}
		);

		if ( ! $siblings ) {
			return;
		}

		$numbers = array_map(
			function ( $sibling ) {
				return $sibling->get_order_number();
			},
			array_merge( array( $order ), $siblings )
		);

		printf(
			'<p class="salemint-pre-order-split-orders-message">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: comma-separated list of order numbers */
					__( 'This purchase was split into multiple orders: %s.', 'salemint-pre-order-for-woocommerce' ),
					implode( ', ', $numbers )
				)
			)
		);
	}
}
